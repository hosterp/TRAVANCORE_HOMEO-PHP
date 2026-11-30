<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyResponsible;
use App\Services\Pharmacy\PaymentAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerPaymentController extends Controller
{
    public function __construct(private readonly PaymentAllocationService $allocator) {}

    public function index(): View
    {
        return view('pharmacy.payments.customer.index', [
            'items' => PartnerPayment::with('customer')->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.payments.customer.form', [
            'payment' => new PartnerPayment(['date' => now()->toDateString(), 'payment_mode' => 'cash']),
            'customers' => PharmacyCustomer::orderBy('name')->get(),
            'responsibles' => PharmacyResponsible::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pharmacy_customer_id' => 'required|exists:pharmacy_customers,id',
            'date' => 'required|date',
            'payment_mode' => 'required|in:cash,credit,advance,upi,card,cheque',
            'received_amount' => 'required|numeric|min:0.01',
            'responsible_person_id' => 'nullable|exists:pharmacy_responsibles,id',
            'remarks' => 'nullable|string',
        ]);
        $payment = PartnerPayment::query()->create($data + [
            'name' => 'PAY/'.now()->format('YmdHis'),
            'state' => 'draft',
        ]);
        $this->allocator->allocateFifo($payment);

        return redirect()->route('payments.customer.edit', $payment)->with('success', 'Payment allocated (FIFO).');
    }

    public function edit(PartnerPayment $payment): View
    {
        return view('pharmacy.payments.customer.form', [
            'payment' => $payment->load('lines'),
            'customers' => PharmacyCustomer::orderBy('name')->get(),
            'responsibles' => PharmacyResponsible::orderBy('name')->get(),
        ]);
    }

    public function confirm(PartnerPayment $payment): RedirectResponse
    {
        $this->allocator->confirm($payment);

        return back()->with('success', 'Payment confirmed.');
    }
}
