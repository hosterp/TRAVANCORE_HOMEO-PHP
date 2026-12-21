<?php

namespace App\Http\Controllers;

use App\Models\BankDetail;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyResponsible;
use App\Services\Pharmacy\ChequePaymentSyncService;
use App\Services\Pharmacy\CustomerPaymentHistoryService;
use App\Services\Pharmacy\PaymentAllocationService;
use App\Services\Pharmacy\WkhtmlToPdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PartnerPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentAllocationService $allocation,
        private readonly CustomerPaymentHistoryService $paymentHistory,
        private readonly ChequePaymentSyncService $chequeSync,
        private readonly WkhtmlToPdf $wkhtmlToPdf,
    ) {}

    public function index(Request $request): View
    {
        $query = PartnerPayment::query()
            ->with([
                'customer:id,name,place,is_credit_customer',
                'responsiblePerson:id,name',
                'lines:id,partner_payment_id,total,selected,balance_after,balance_due,amount_to_pay',
            ])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if ($request->filled('q')) {
            $term = '%'.trim((string) $request->string('q')).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('cheque_no', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('place', 'like', $term))
                    ->orWhereHas('responsiblePerson', fn ($r) => $r->where('name', 'like', $term));
            });
        }

        return view('pharmacy.partner-payments.index', [
            'payments' => $query->paginate(80)->withQueryString(),
            'filters' => $request->only(['q']),
            'q' => (string) $request->string('q'),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.partner-payments.create', [
            'customers' => $this->creditBillCustomers(),
            'responsibles' => PharmacyResponsible::orderBy('name')->get(),
            'banks' => BankDetail::orderBy('bank_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertStaffPassword($request);

        $data = $this->validated($request);
        $data['state'] = 'draft';
        $data['validated_by'] = auth()->user()?->name;
        $next = (int) PartnerPayment::query()->count() + 1;
        $data['name'] = $data['name'] ?? ('PAY/'.str_pad((string) $next, 5, '0', STR_PAD_LEFT));

        $payment = PartnerPayment::create($data);
        $selectedIds = $this->selectedInvoiceIds($request);

        $afterAction = (string) $request->input('after_action', 'pay_bill');
        if ($afterAction === 'confirm') {
            $this->allocation->confirm($payment->fresh(), $selectedIds);
            $this->chequeSync->syncFromPartnerPayment($payment->fresh());

            return redirect()
                ->route('partner-payments.show', $payment)
                ->with('status', 'Payment confirmed. Invoices and credit updated.');
        }

        $this->allocation->markPaid($payment->fresh(), $selectedIds);
        $this->chequeSync->syncFromPartnerPayment($payment->fresh());

        return redirect()
            ->route('partner-payments.show', $payment)
            ->with('status', 'Payment marked as paid and bills allocated.');
    }

    public function show(PartnerPayment $partnerPayment): View
    {
        $partnerPayment->load([
            'customer',
            'responsiblePerson',
            'bankDetail',
            'lines.invoice.responsiblePerson',
        ]);

        $orderedIds = PartnerPayment::query()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->pluck('id')
            ->all();
        $index = array_search($partnerPayment->id, $orderedIds, true);
        $prevId = ($index !== false && $index > 0) ? $orderedIds[$index - 1] : null;
        $nextId = ($index !== false && $index < count($orderedIds) - 1) ? $orderedIds[$index + 1] : null;

        $history = $this->paymentHistory->forCustomer($partnerPayment->customer);

        return view('pharmacy.partner-payments.show', [
            'payment' => $partnerPayment,
            'nav' => [
                'prev' => $prevId,
                'next' => $nextId,
                'position' => $index === false ? null : $index + 1,
                'total' => count($orderedIds),
            ],
            'paymentHistoryCustomer' => $history['customer'],
            'paymentReceipts' => $history['receipts'],
            'paymentLineHistory' => $history['lineHistory'],
            'paymentHistoryTotal' => $history['totalAmount'],
            'paymentHistoryBalance' => $history['balanceAmount'],
        ]);
    }

    public function edit(PartnerPayment $partnerPayment): View
    {
        abort_unless($partnerPayment->isDraft(), 403, 'Only draft payments can be edited.');

        $partnerPayment->load(['lines.invoice', 'responsiblePerson']);

        return view('pharmacy.partner-payments.edit', [
            'payment' => $partnerPayment,
            'customers' => $this->creditBillCustomers($partnerPayment->pharmacy_customer_id),
            'responsibles' => PharmacyResponsible::orderBy('name')->get(),
            'banks' => BankDetail::orderBy('bank_name')->get(),
        ]);
    }

    public function update(Request $request, PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->isDraft(), 403, 'Only draft payments can be updated.');
        $this->assertStaffPassword($request);

        $partnerPayment->update($this->validated($request));
        $selectedIds = $this->selectedInvoiceIds($request);

        $afterAction = (string) $request->input('after_action', 'pay_bill');
        if ($afterAction === 'confirm') {
            $this->allocation->confirm($partnerPayment->fresh(), $selectedIds);
            $this->chequeSync->syncFromPartnerPayment($partnerPayment->fresh());

            return redirect()
                ->route('partner-payments.show', $partnerPayment)
                ->with('status', 'Payment confirmed. Invoices and credit updated.');
        }

        $this->allocation->markPaid($partnerPayment->fresh(), $selectedIds);
        $this->chequeSync->syncFromPartnerPayment($partnerPayment->fresh());

        return redirect()
            ->route('partner-payments.show', $partnerPayment)
            ->with('status', 'Payment marked as paid and bills allocated.');
    }

    public function destroy(PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->isDraft(), 403, 'Only draft payments can be deleted.');
        $this->chequeSync->detachForPayment($partnerPayment);
        $partnerPayment->delete();

        return redirect()
            ->route('partner-payments.index')
            ->with('status', 'Payment deleted.');
    }

    public function allocate(Request $request, PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->isDraft(), 403);
        $this->assertStaffPassword($request);
        $this->allocation->markPaid($partnerPayment, $this->selectedInvoiceIds($request));
        $this->chequeSync->syncFromPartnerPayment($partnerPayment->fresh());

        return back()->with('status', 'Payment marked as paid and bills allocated.');
    }

    public function confirm(Request $request, PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->canConfirm(), 403);
        $this->assertStaffPassword($request);
        $this->allocation->confirm($partnerPayment, $this->selectedInvoiceIds($request));
        $this->chequeSync->syncFromPartnerPayment($partnerPayment->fresh());

        return back()->with('status', 'Payment confirmed. Invoices and credit updated.');
    }

    public function cancel(Request $request, PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_if($partnerPayment->state === 'cancelled', 403, 'Payment is already cancelled.');
        $this->assertStaffPassword($request);

        $this->allocation->cancel($partnerPayment);
        $this->chequeSync->syncFromPartnerPayment($partnerPayment->fresh());

        return back()->with('status', 'Payment cancelled.');
    }

    public function bounce(Request $request, PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->isCheque(), 422, 'Only cheque payments can be bounced.');
        abort_unless(in_array($partnerPayment->state, ['draft', 'confirmed', 'paid'], true), 403);
        $this->assertStaffPassword($request);

        $this->allocation->bounce($partnerPayment);
        $this->chequeSync->syncFromPartnerPayment($partnerPayment->fresh());

        return redirect()
            ->route('partner-payments.show', $partnerPayment)
            ->with('status', 'Cheque marked as bounced.');
    }

    public function clearCheque(PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->isCheque(), 422, 'Only cheque payments can be cleared.');
        abort_unless(in_array($partnerPayment->state, ['draft', 'paid', 'confirmed'], true), 403);

        if ($partnerPayment->isDraft()) {
            $this->allocation->confirm($partnerPayment->fresh());
            $partnerPayment->refresh();
        }

        $partnerPayment->update([
            'deposit_date' => $partnerPayment->deposit_date ?: now()->toDateString(),
            'state' => 'confirmed',
        ]);
        $this->chequeSync->syncFromPartnerPayment($partnerPayment->fresh());

        return redirect()
            ->route('partner-payments.show', $partnerPayment)
            ->with('status', 'Cheque cleared and payment confirmed.');
    }

    public function print(PartnerPayment $partnerPayment): View|Response|RedirectResponse
    {
        $partnerPayment->load(['customer', 'lines.invoice', 'responsiblePerson']);

        if (request()->boolean('html') || request()->boolean('noprint') || request()->boolean('autoprint')) {
            return view('pharmacy.partner-payments.print', [
                'payment' => $partnerPayment,
                'pdfMode' => false,
            ]);
        }

        $html = view('pharmacy.partner-payments.print', [
            'payment' => $partnerPayment,
            'pdfMode' => true,
        ])->render();

        try {
            $pdf = $this->wkhtmlToPdf->fromHtml($html);
        } catch (\Throwable $e) {
            // Missing/failing wkhtmltopdf on the server: keep the browser print working
            // instead of returning a bare 500. Flutter endpoints stay strict.
            report($e);

            return redirect()
                ->route('partner-payments.print', ['partner_payment' => $partnerPayment->id, 'html' => 1])
                ->with('status', 'PDF engine unavailable — showing the browser print view.');
        }

        $filename = 'Payment Receipt - '.str_replace('/', '_', (string) ($partnerPayment->name ?? $partnerPayment->id)).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function customerHistory(PharmacyCustomer $pharmacyCustomer): View
    {
        return view('pharmacy.partner-payments.history', $this->paymentHistory->forCustomer($pharmacyCustomer));
    }

    public function customerHistoryFragment(PharmacyCustomer $pharmacyCustomer): View
    {
        return view('pharmacy.partner-payments._history_tables', $this->paymentHistory->forCustomer($pharmacyCustomer));
    }

    public function customerInvoices(PharmacyCustomer $pharmacyCustomer): JsonResponse
    {
        $invoices = $this->allocation->openCreditInvoicesForCustomer((int) $pharmacyCustomer->id);
        $rows = $invoices->map(function ($invoice): array {
            $status = (string) ($invoice->payment_state ?: 'not_paid');

            return [
                'id' => $invoice->id,
                'number' => $invoice->invoice_number ?: $invoice->displayNumber(),
                'invoice_date' => optional($invoice->invoice_date)->format('d/m/Y') ?? '—',
                'total' => round((float) $invoice->total, 2),
                'balance' => round((float) $invoice->balance, 2),
                'pay_amount' => 0.0,
                'status' => str_replace('_', ' ', ucwords(str_replace('_', ' ', $status))),
                'status_key' => $status,
                'responsible' => $invoice->responsiblePerson?->name ?? '—',
                'narration' => '',
            ];
        })->values();

        $outstanding = round((float) $rows->sum('balance'), 2);
        // Prefer the master customer advance; fall back to leftover payment advances.
        $customerAdvance = round((float) ($pharmacyCustomer->advance_amount ?? 0), 2);
        $paymentAdvance = round((float) PartnerPayment::query()
            ->where('pharmacy_customer_id', $pharmacyCustomer->id)
            ->where('state', 'confirmed')
            ->sum('advance_amt'), 2);
        $advance = $customerAdvance > 0 ? $customerAdvance : $paymentAdvance;

        return response()->json([
            'customer_id' => $pharmacyCustomer->id,
            'customer_name' => $pharmacyCustomer->name,
            'old_balance' => round((float) ($pharmacyCustomer->old_balance ?? 0), 2),
            'advance_amt' => round($advance, 2),
            'outstanding_balance' => $outstanding,
            'invoices' => $rows,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $payload = $request->all();
        foreach (['deposit_date', 'cheque_date', 'responsible_person_id', 'bank_detail_id', 'cheque_no', 'cheque_bank', 'cheque_branch', 'cheque_ifsc', 'remarks'] as $optional) {
            if (array_key_exists($optional, $payload) && $payload[$optional] === '') {
                $payload[$optional] = null;
            }
        }
        $request->merge($payload);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:64'],
            'date' => ['required', 'string', 'max:20'],
            'pharmacy_customer_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $payable = PharmacyCustomer::query()
                        ->payableForPartnerPayment()
                        ->whereKey($value)
                        ->exists();

                    if (! $payable) {
                        $fail('Select a customer with an outstanding credit bill or old balance.');
                    }
                },
            ],
            'responsible_person_id' => ['nullable', 'exists:pharmacy_responsibles,id'],
            'payment_mode' => ['required', 'in:cash,credit,advance,upi,card,cheque'],
            'received_amount' => ['required', 'numeric', 'min:0.01'],
            'paid_old_balance' => ['sometimes', 'boolean'],
            'use_advance' => ['sometimes', 'boolean'],
            'remarks' => ['nullable', 'string'],
            'cheque_no' => ['nullable', 'string', 'max:64'],
            'cheque_bank' => ['nullable', 'string', 'max:150'],
            'cheque_branch' => ['nullable', 'string', 'max:150'],
            'cheque_ifsc' => ['nullable', 'string', 'max:32'],
            'cheque_date' => ['nullable', 'string', 'max:20'],
            'deposit_date' => ['nullable', 'string', 'max:20'],
            'bank_detail_id' => ['nullable', 'exists:bank_details,id'],
            'after_action' => ['nullable', 'in:pay_bill,confirm'],
            'selected_invoice_ids' => ['nullable', 'array'],
            'selected_invoice_ids.*' => ['integer'],
            'password' => ['nullable', 'string'],
        ]);

        $data['paid_old_balance'] = $request->boolean('paid_old_balance');
        $data['use_advance'] = $request->boolean('use_advance') || $data['payment_mode'] === 'advance';

        // Normalize flexible date inputs (DD/MM/YYYY etc.) to ISO.
        foreach (['date', 'cheque_date', 'deposit_date'] as $dateKey) {
            if (! empty($data[$dateKey])) {
                $parsed = null;
                foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y'] as $format) {
                    try {
                        $carbon = Carbon::createFromFormat($format, trim((string) $data[$dateKey]));
                        if ($carbon !== false) {
                            $parsed = $carbon->toDateString();
                            break;
                        }
                    } catch (\Throwable) {
                        // try next format
                    }
                }
                if ($parsed === null) {
                    try {
                        $parsed = Carbon::parse((string) $data[$dateKey])->toDateString();
                    } catch (\Throwable) {
                        $parsed = null;
                    }
                }
                $data[$dateKey] = $parsed;
            }
        }
        if ($data['use_advance']) {
            $data['payment_mode'] = 'advance';
        }
        $customer = PharmacyCustomer::query()->find($data['pharmacy_customer_id']);
        $data['old_balance'] = round((float) ($customer?->old_balance ?? 0), 2);
        $data['advance_amt'] = 0;
        // Clearance date is optional for cheque drafts; set later via Clear Cheque.
        $data['deposit_date'] = $data['deposit_date'] ?? null;
        unset($data['after_action'], $data['selected_invoice_ids'], $data['password']);

        return $data;
    }

    /**
     * @return list<int>|null
     */
    private function selectedInvoiceIds(Request $request): ?array
    {
        $ids = $request->input('selected_invoice_ids', []);
        if (! is_array($ids) || $ids === []) {
            return null;
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function assertStaffPassword(Request $request): void
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Staff password is required.',
        ]);

        if (! $request->user()?->verifyStaffPassword($data['password'])) {
            throw ValidationException::withMessages([
                'password' => 'Invalid Staff Password.',
            ]);
        }
    }

    /**
     * @return Collection<int, PharmacyCustomer>
     */
    private function creditBillCustomers(?int $includeCustomerId = null): Collection
    {
        return PharmacyCustomer::query()
            ->where(function ($query) use ($includeCustomerId): void {
                $query->payableForPartnerPayment();

                if ($includeCustomerId) {
                    $query->orWhere($query->getModel()->getQualifiedKeyName(), $includeCustomerId);
                }
            })
            ->orderBy('name')
            ->get();
    }
}
