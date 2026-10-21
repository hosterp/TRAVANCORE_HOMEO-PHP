<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Pharmacy\FlutterApiService;
use App\Services\Pharmacy\PaymentBookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Flutter / mobile API — path names match Odoo pharmacy_mgmnt controllers.
 */
class FlutterApiController extends Controller
{
    public function __construct(
        private readonly FlutterApiService $api,
        private readonly PaymentBookService $paymentBook,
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
