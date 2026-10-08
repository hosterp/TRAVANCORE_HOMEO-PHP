<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CustomerInvoice;
use App\Models\CustomerDiscount;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyResponsible;
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerInvoiceController extends Controller
{
    public function __construct(protected readonly CustomerInvoiceService $service) {}

    public function index(): View
    {
        return view('pharmacy.customer-invoices.index', [
            'title' => 'Customer Invoices',
            'invoices' => CustomerInvoice::with('customer')
                ->where('is_holding_invoice', false)
                ->where('is_packing_invoice', false)
                ->where('is_quotation_invoice', false)
                ->orderByDesc('id')
                ->paginate(20),
            'createRoute' => 'customer-invoices.create',
            'showRoute' => 'customer-invoices.show',
        ]);
    }

    public function create(): View
    {
        return $this->form(new CustomerInvoice([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $header = $this->validatedHeader($request);
        $invoice = CustomerInvoice::query()->create($header + [
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);
        $this->syncLines($invoice, $request->input('lines', []));

        try {
            $this->service->recalculate($invoice);
            $this->service->assertCreditLimit($invoice->fresh());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('customer-invoices.edit', $invoice)
                ->withErrors(['credit' => $e->getMessage()]);
        }

        return redirect()->route('customer-invoices.show', $invoice)->with('status', 'Invoice saved.');
    }

    public function show(CustomerInvoice $customerInvoice): View
    {
        $customerInvoice->load(['customer', 'lines.medicine', 'responsiblePerson']);

        return view('pharmacy.customer-invoices.show', [
            'invoice' => $customerInvoice,
            'routePrefix' => 'customer-invoices',
        ]);
    }

    public function edit(CustomerInvoice $customerInvoice): View|RedirectResponse
    {
        if ($customerInvoice->state === 'posted') {
            return redirect()->route('customer-invoices.show', $customerInvoice);
        }
        $customerInvoice->load('lines');

        return $this->form($customerInvoice);
    }

    public function update(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        if ($customerInvoice->state === 'posted') {
            return back()->withErrors(['state' => 'Posted invoices cannot be edited.']);
        }
        $customerInvoice->update($this->validatedHeader($request));
        $customerInvoice->lines()->delete();
        $this->syncLines($customerInvoice, $request->input('lines', []));

        try {
            $this->service->recalculate($customerInvoice);
            $this->service->assertCreditLimit($customerInvoice->fresh());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['credit' => $e->getMessage()]);
        }

        return redirect()->route('customer-invoices.show', $customerInvoice)->with('status', 'Updated.');
    }

    public function verify(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        try {
            $this->service->verify($customerInvoice, $request->user(), $data['password']);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['password' => $e->getMessage()]);
        }

        return back()->with('status', 'Invoice verified.');
    }

    public function hold(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        try {
            $this->service->holdBill($customerInvoice, $request->user(), $data['password']);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['password' => $e->getMessage()]);
        }

        return redirect()->route('holding-invoices.show', $customerInvoice)
            ->with('status', 'Bill held; stock reserved.');
    }

    public function post(CustomerInvoice $customerInvoice): RedirectResponse
    {
        try {
            $this->service->assertCreditLimit($customerInvoice);
            $this->service->post($customerInvoice);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['post' => $e->getMessage()]);
        }

        return back()->with('status', 'Invoice posted.');
    }

    public function print(CustomerInvoice $customerInvoice): View
    {
        $customerInvoice->load(['customer', 'lines.medicine']);

        return view('pharmacy.customer-invoices.print', ['invoice' => $customerInvoice]);
    }

    protected function form(CustomerInvoice $invoice, string $view = 'pharmacy.customer-invoices.form'): View
    {
        return view($view, [
            'invoice' => $invoice,
            'customers' => PharmacyCustomer::orderBy('name')->get(),
            'responsibles' => PharmacyResponsible::orderBy('name')->get(),
            'discounts' => CustomerDiscount::orderBy('name')->get(),
            'medicines' => PharmacyMedicine::orderBy('name')->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'stocks' => EntryStock::with('medicine')->whereRaw('(stock - hold_qty) > 0')->limit(200)->get(),
            'routePrefix' => 'customer-invoices',
        ]);
    }

    protected function validatedHeader(Request $request): array
    {
        return $request->validate([
            'pharmacy_customer_id' => ['nullable', 'exists:pharmacy_customers,id'],
            'phone_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'gst_type' => ['required', 'in:plus,minus'],
            'responsible_person_id' => ['nullable', 'exists:pharmacy_responsibles,id'],
            'discount_category_id' => ['nullable', 'exists:customer_discounts,id'],
            'invoice_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'payment_mode' => ['nullable', 'in:cash,credit,upi,card,cheque'],
            'expense' => ['nullable', 'numeric', 'min:0'],
            'is_credit_customer' => ['nullable', 'boolean'],
        ]);
    }

    protected function syncLines(CustomerInvoice $invoice, array $lines): void
    {
        foreach ($lines as $line) {
            if (empty($line['medicine_id']) && empty($line['entry_stock_id']) && empty($line['qty'])) {
                continue;
            }

            $stock = null;
            if (! empty($line['entry_stock_id'])) {
                $stock = EntryStock::query()->find($line['entry_stock_id']);
            }

            $invoice->lines()->create([
                'medicine_id' => $line['medicine_id'] ?? $stock?->medicine_id,
                'potency_id' => $line['potency_id'] ?? $stock?->potency_id,
                'company_id' => $line['company_id'] ?? $stock?->company_id,
                'packing_id' => $line['packing_id'] ?? $stock?->packing_id,
                'group_id' => $line['group_id'] ?? $stock?->group_id,
                'entry_stock_id' => $stock?->id,
                'batch' => $line['batch'] ?? $stock?->batch,
                'mfg' => $line['mfg'] ?? $stock?->mfd_date,
                'exp' => $line['exp'] ?? $stock?->exp_date,
                'mrp' => $line['mrp'] ?? $stock?->mrp ?? 0,
                'qty' => $line['qty'] ?? 0,
                'discount_percent' => $line['discount_percent'] ?? 0,
                'tax_percent' => $line['tax_percent'] ?? $stock?->gst_percent ?? 0,
                'hsn' => $line['hsn'] ?? $stock?->hsn_code,
            ]);
        }
    }
}
