<?php

namespace App\Http\Controllers;

use App\Models\BankDetail;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyResponsible;
use App\Services\Pharmacy\PaymentAllocationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentAllocationService $allocation,
    ) {}

    public function index(Request $request): View
    {
        $query = PartnerPayment::query()
            ->with(['customer', 'responsiblePerson'])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if ($request->filled('state')) {
            $query->where('state', $request->string('state'));
        }
        if ($request->filled('pharmacy_customer_id')) {
            $query->where('pharmacy_customer_id', $request->integer('pharmacy_customer_id'));
        }

        return view('pharmacy.partner-payments.index', [
            'payments' => $query->paginate(25)->withQueryString(),
            'customers' => PharmacyCustomer::orderBy('name')->get(),
            'filters' => $request->only(['state', 'pharmacy_customer_id']),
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
        $data = $this->validated($request);
        $data['state'] = 'draft';
        $next = (int) PartnerPayment::query()->count() + 1;
        $data['name'] = $data['name'] ?? ('PAY/'.str_pad((string) $next, 5, '0', STR_PAD_LEFT));

        $payment = PartnerPayment::create($data);
        $this->allocation->allocateFifo($payment);

        return redirect()
            ->route('partner-payments.show', $payment)
            ->with('status', 'Payment draft created and allocated (FIFO).');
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

        return view('pharmacy.partner-payments.show', [
            'payment' => $partnerPayment,
            'nav' => [
                'prev' => $prevId,
                'next' => $nextId,
                'position' => $index === false ? null : $index + 1,
                'total' => count($orderedIds),
            ],
        ]);
    }

    public function edit(PartnerPayment $partnerPayment): View
    {
        abort_unless($partnerPayment->isDraft(), 403, 'Only draft payments can be edited.');

        $partnerPayment->load('lines');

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

        $partnerPayment->update($this->validated($request));
        $this->allocation->allocateFifo($partnerPayment->fresh());

        return redirect()
            ->route('partner-payments.show', $partnerPayment)
            ->with('status', 'Payment updated and re-allocated.');
    }

    public function destroy(PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->isDraft(), 403, 'Only draft payments can be deleted.');
        $partnerPayment->delete();

        return redirect()
            ->route('partner-payments.index')
            ->with('status', 'Payment deleted.');
    }

    public function allocate(PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->isDraft(), 403);
        $this->allocation->allocateFifo($partnerPayment);

        return back()->with('status', 'FIFO allocation applied.');
    }

    public function confirm(PartnerPayment $partnerPayment): RedirectResponse
    {
        abort_unless($partnerPayment->isDraft(), 403);
        $this->allocation->confirm($partnerPayment);

        return redirect()
            ->route('partner-payments.show', $partnerPayment)
            ->with('status', 'Payment confirmed. Invoices and credit updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['nullable', 'string', 'max:64'],
            'date' => ['required', 'date'],
            'pharmacy_customer_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $hasCreditBill = PharmacyCustomer::query()
                        ->withOutstandingCreditBills()
                        ->whereKey($value)
                        ->exists();

                    if (! $hasCreditBill) {
                        $fail('Select a customer with an outstanding credit bill.');
                    }
                },
            ],
            'responsible_person_id' => ['nullable', 'exists:pharmacy_responsibles,id'],
            'payment_mode' => ['required', 'in:cash,upi,card,cheque'],
            'received_amount' => ['required', 'numeric', 'min:0.01'],
            'remarks' => ['nullable', 'string'],
            'cheque_no' => ['nullable', 'string', 'max:64'],
            'cheque_date' => ['nullable', 'date'],
            'deposit_date' => ['nullable', 'date'],
            'bank_detail_id' => ['nullable', 'exists:bank_details,id'],
        ]);
    }

    /**
     * @return Collection<int, PharmacyCustomer>
     */
    private function creditBillCustomers(?int $includeCustomerId = null): Collection
    {
        return PharmacyCustomer::query()
            ->withOutstandingCreditBills()
            ->when($includeCustomerId, function ($query) use ($includeCustomerId): void {
                $query->orWhereKey($includeCustomerId);
            })
            ->orderBy('name')
            ->get();
    }
}
