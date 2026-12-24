<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\User;
use App\Services\Pharmacy\FlutterApiService;
use App\Services\Pharmacy\PaymentBookService;
use App\Services\Pharmacy\WkhtmlToPdf;
use App\Support\Auditing\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Flutter / mobile API — path names match Odoo pharmacy_mgmnt controllers.
 */
class FlutterApiController extends Controller
{
    public function __construct(
        private readonly FlutterApiService $api,
        private readonly PaymentBookService $paymentBook,
        private readonly WkhtmlToPdf $wkhtmlToPdf,
    ) {}

    public function test(): string
    {
        return 'HOMEO Laravel API is ALIVE on port '.(request()->getPort() ?: 'default').'!';
    }

    public function login(Request $request): JsonResponse
    {
        $login = (string) ($request->input('login') ?: $request->input('email') ?: '');
        $password = (string) $request->input('password', '');

        if ($login === '' || $password === '') {
            return response()->json(['status' => 'error', 'message' => 'Missing credentials'], 422);
        }

        $user = User::query()
            ->where(function ($query) use ($login) {
                $query->where('email', $login)->orWhere('name', $login);
            })
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            AuditLogger::auth('failed_login', null, $login, [
                'guard' => 'api',
                'source' => 'flutter',
            ]);

            return response()->json(['status' => 'error', 'message' => 'Login failed'], 401);
        }

        Auth::login($user);
        $token = $user->createToken('flutter')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'session_id' => $token,
            'uid' => $user->id,
            'name' => $user->name,
            'company' => config('app.name'),
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'token' => $token,
            ],
        ]);
    }

    public function getQrDetails(Request $request): JsonResponse
    {
        return $this->wrap(function () use ($request) {
            $qr = $request->input('qr_data') ?: $request->input('uid');
            if (! $qr) {
                return ['status' => 'error', 'message' => 'Missing qr_data or uid'];
            }

            return $this->api->fetchLineDetailsByUid((string) $qr);
        });
    }

    public function supplierInvoiceScan(Request $request): JsonResponse
    {
        return $this->wrap(function () use ($request) {
            $uid = $this->api->parseQrUid((string) ($request->input('uid') ?: $request->input('qr_data') ?: ''));
            if ($uid === '') {
                return ['status' => 'error', 'message' => 'Missing uid'];
            }

            return $this->api->fetchLineDetailsByUid($uid);
        });
    }

    public function packingSlipScan(Request $request): JsonResponse
    {
        return $this->wrap(function () use ($request) {
            $uid = $this->api->parseQrUid((string) ($request->input('uid') ?: $request->input('qr_data') ?: ''));
            if ($uid === '') {
                return ['status' => 'error', 'message' => 'Missing uid'];
            }
            $result = $this->api->fetchLineDetailsByUid($uid);
            if (($result['status'] ?? '') === 'success' && isset($result['data']) && is_array($result['data'])) {
                $result['data']['scan_target'] = 'packing_slip';
            }

            return $result;
        });
    }

    public function getCustomerInvoiceList(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getCustomerInvoiceList($request->all()));
    }

    public function getSupplierInvoiceList(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getSupplierInvoiceList($request->all()));
    }

    public function getStockList(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getStockList($request->all()));
    }

    /** @deprecated Prefer get_stock_list; kept for older Flutter builds. */
    public function getStock(Request $request): JsonResponse
    {
        return $this->getStockList($request);
    }

    public function getNetAmountYesterday(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getNetAmountYesterday($request->all()));
    }

    public function getPaymentHistory(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getPaymentHistory($request->all()));
    }

    public function getPaymentBook(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->paymentBook->getPaymentBook($request->all()));
    }

    public function getCustomerInvoices(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getCustomerInvoicePageList($request->all()));
    }

    public function getCustomerInvoice(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getCustomerInvoiceDetail(
            $request->input('invoice_id') ?? $request->input('id')
        ));
    }

    public function addToInvoice(Request $request): JsonResponse
    {
        return $this->wrap(fn () => $this->api->addToInvoice($request->all()));
    }

    public function addToPackingSlip(Request $request): JsonResponse
    {
        return $this->wrap(fn () => $this->api->addToPackingSlip($request->all()));
    }

    public function addToSupplierInvoice(Request $request): JsonResponse
    {
        return $this->wrap(fn () => $this->api->addToSupplierInvoice($request->all()));
    }

    public function getEmployeePerformance(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getEmployeePerformance($request->all()));
    }

    public function getEmployeePerformanceList(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getEmployeePerformanceList($request->all()));
    }

    public function getChequeClearance(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getChequeClearance($request->all()));
    }

    /** @deprecated Prefer get_cheque_clearance. */
    public function getCheques(Request $request): JsonResponse
    {
        $filters = $request->all();
        if ($request->boolean('today_clearance')) {
            $filters['clearance_date'] = now()->toDateString();
            $filters['state'] = $filters['state'] ?? 'paid';
        }

        return $this->ok(fn () => $this->api->getChequeClearance($filters));
    }

    public function getUnpaidDues(Request $request): JsonResponse
    {
        return $this->ok(function () use ($request) {
            $data = $this->api->getCustomerInvoicePageList(array_merge($request->all(), [
                'payment_state' => null,
                'state' => 'posted',
            ]));

            $invoices = collect($data['invoices'] ?? [])
                ->filter(fn ($row) => ! in_array($row['payment_state'] ?? '', ['paid', 'in_payment', 'reversed'], true)
                    && (float) ($row['balance'] ?? 0) > 0)
                ->values()
                ->all();

            return [
                'count' => count($invoices),
                'invoices' => $invoices,
            ];
        });
    }

    public function getCustomerPaymentList(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getCustomerPaymentList($request->all()));
    }

    public function getCustomerPaymentDetail(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getCustomerPaymentDetail(
            $request->input('payment_id') ?? $request->input('id')
        ));
    }

    /**
     * TAX INVOICE PDF — same Blade template as the website F10 print button.
     * Returns raw application/pdf, or JSON {"pdf_base64": ...} when base64=1.
     */
    public function getCustomerInvoicePdf(Request $request): Response|JsonResponse
    {
        if (! $this->hasValidBearerToken($request)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401);
        }

        $payload = $this->pdfPayload($request);

        $invoice = $this->invoiceForPdf($payload);
        if (! $invoice) {
            return response()->json(['status' => 'error', 'message' => 'Invoice not found.'], 404);
        }

        $html = view('pharmacy.customer-invoices.print', [
            'invoice' => $invoice,
            'pdfMode' => true,
        ])->render();

        try {
            $pdf = $this->wkhtmlToPdf->fromHtml($html, [
                'page_size' => 'A4',
                'orientation' => 'Portrait',
                // The Blade sheet is a fixed 186 × 193 mm box at 12 mm / 8 mm, so the paper
                // format itself must not add margins.
                'margin_top' => '0',
                'margin_bottom' => '0',
                'margin_left' => '0',
                'margin_right' => '0',
                'viewport_size' => '794x1123',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'PDF generation failed on the server: '.$e->getMessage(),
            ], 502);
        }

        $number = $invoice->invoice_number ?: $invoice->displayNumber();

        return $this->pdfResponse($payload, $pdf, 'invoice_'.$this->pdfFileStem($number));
    }

    /**
     * Payment Receipt PDF — same Blade template as the website Print button.
     */
    public function getCustomerPaymentPdf(Request $request): Response|JsonResponse
    {
        if (! $this->hasValidBearerToken($request)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401);
        }

        $payload = $this->pdfPayload($request);

        $payment = $this->paymentForPdf($payload);
        if (! $payment) {
            return response()->json(['status' => 'error', 'message' => 'Payment not found.'], 404);
        }

        $html = view('pharmacy.partner-payments.print', [
            'payment' => $payment,
            'pdfMode' => true,
        ])->render();

        try {
            $pdf = $this->wkhtmlToPdf->fromHtml($html);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'PDF generation failed on the server: '.$e->getMessage(),
            ], 502);
        }

        $name = $payment->name ?: 'PAY_'.$payment->id;

        return $this->pdfResponse($payload, $pdf, $this->pdfFileStem($name));
    }

    public function getCustomerOpenBills(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->getCustomerOpenBills($request->all()));
    }

    public function createCustomerPayment(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->createCustomerPayment($request->all()));
    }

    public function processCustomerPayment(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->processCustomerPayment(
            $request->input('payment_id') ?? $request->input('id')
        ));
    }

    public function actionCustomerPayment(Request $request): JsonResponse
    {
        return $this->ok(fn () => $this->api->actionCustomerPayment(
            $request->input('payment_id') ?? $request->input('id'),
            $request->input('action') ?? $request->input('action_name')
        ));
    }

    public function resetQuantity(): JsonResponse
    {
        return response()->json(['success' => true]);
    }

    public function autoPrintInvoice(int $moveId, Request $request): Response
    {
        $nextUrl = trim((string) $request->query('next', ''));
        $nextJs = str_replace(['\\', "'", '"'], ['\\\\', "\\'", '\\"'], $nextUrl);
        $reportUrl = route('customer-invoices.print', $moveId);

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8"/>
  <title>Print Invoice</title>
  <style>
    html, body { margin: 0; height: 100%; overflow: hidden; }
    iframe { border: 0; width: 100%; height: 100%; }
  </style>
</head>
<body>
  <iframe id="pharmacy_print_frame" src="{$reportUrl}"></iframe>
  <script>
    (function () {
      var frame = document.getElementById('pharmacy_print_frame');
      var printed = false;
      var nextUrl = "{$nextJs}";
      function redirectOpener() {
        if (!nextUrl) { return; }
        try {
          if (window.opener && !window.opener.closed) {
            window.opener.location.replace(nextUrl);
          }
        } catch (e) {}
      }
      function doPrint() {
        if (printed) { return; }
        printed = true;
        try {
          var win = frame.contentWindow;
          if (win) { win.focus(); win.print(); } else { window.print(); }
        } catch (e) {
          try { window.print(); } catch (e2) {}
        }
        window.setTimeout(redirectOpener, 500);
      }
      frame.addEventListener('load', function () { window.setTimeout(doPrint, 600); });
      window.setTimeout(doPrint, 4000);
      window.addEventListener('afterprint', redirectOpener);
    })();
  </script>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    /**
     * The Flutter API authenticates with the Sanctum bearer token issued by /api/flutter/login.
     * Tokens are resolved directly so these two routes are protected even though the rest of
     * the legacy flutter endpoints remain open (they predate token enforcement).
     */
    private function hasValidBearerToken(Request $request): bool
    {
        $token = $request->bearerToken();

        return is_string($token) && $token !== '' && PersonalAccessToken::findToken($token) !== null;
    }

    /**
     * Flatten a jsonrpc body: arguments live under "params", while the envelope "id" is the
     * RPC request id — never a record id. Params win; a missing params.id drops the envelope id
     * so "id": 1 in the envelope cannot print invoice 1.
     *
     * @return array<string, mixed>
     */
    private function pdfPayload(Request $request): array
    {
        $params = $request->input('params');

        if (! is_array($params)) {
            return $request->all();
        }

        $payload = array_merge($request->all(), $params);

        if (! array_key_exists('id', $params)) {
            unset($payload['id']);
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function invoiceForPdf(array $payload): ?CustomerInvoice
    {
        $id = $payload['invoice_id'] ?? $payload['id'] ?? null;
        $number = $payload['invoice_number'] ?? $payload['number2'] ?? null;

        $query = CustomerInvoice::query()->with([
            'customer',
            'doctor',
            'lines.medicine',
            'lines.potency',
            'lines.packing',
        ]);

        if (is_numeric($id)) {
            return $query->find((int) $id);
        }

        if (is_string($number) && trim($number) !== '') {
            return $query->where('invoice_number', trim($number))->first();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function paymentForPdf(array $payload): ?PartnerPayment
    {
        $id = $payload['payment_id']
            ?? $payload['partner_payment_id']
            ?? $payload['id']
            ?? null;

        if (! is_numeric($id)) {
            return null;
        }

        return PartnerPayment::query()
            ->with(['customer', 'lines.invoice', 'responsiblePerson'])
            ->find((int) $id);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function pdfResponse(array $payload, string $pdf, string $filename): Response|JsonResponse
    {
        $wantsBase64 = filter_var($payload['base64'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || ($payload['format'] ?? null) === 'base64';

        if ($wantsBase64) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'pdf_base64' => base64_encode($pdf),
                    'filename' => $filename,
                    'content_type' => 'application/pdf',
                ],
            ]);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * "PAY/00027" and "DR/4/2026-27" are not filename safe.
     */
    private function pdfFileStem(string $value): string
    {
        $stem = preg_replace('/[^A-Za-z0-9._-]+/', '_', $value) ?? '';
        $stem = trim($stem, '_');

        return ($stem !== '' ? $stem : 'document').'.pdf';
    }

    /**
     * @param  callable(): array<string, mixed>  $callback
     */
    private function ok(callable $callback): JsonResponse
    {
        try {
            return response()->json([
                'status' => 'success',
                'data' => $callback(),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first() ?: $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * For handlers that already return status/data payloads (scan / add_*).
     *
     * @param  callable(): array<string, mixed>  $callback
     */
    private function wrap(callable $callback): JsonResponse
    {
        try {
            $result = $callback();
            $status = ($result['status'] ?? 'success') === 'error' ? 422 : 200;

            return response()->json($result, $status);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first() ?: $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
