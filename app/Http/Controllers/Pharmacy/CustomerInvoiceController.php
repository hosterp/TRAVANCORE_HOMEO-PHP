<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CustomerDiscount;
use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyDoctor;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyResponsible;
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

    public function create(): RedirectResponse
    {
        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'status' => 'draft',
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'expense' => 0,
            'expense_amt' => 0,
            'billed_by' => auth()->id(),
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        return redirect()->route('customer-invoices.edit', $invoice);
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
        } catch (ValidationException $e) {
            return redirect()->route('customer-invoices.edit', $invoice)
                ->withErrors($e->errors());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('customer-invoices.edit', $invoice)
                ->withErrors(['credit' => $e->getMessage()]);
        }

        return redirect()->route('customer-invoices.show', $invoice)->with('status', 'Invoice saved.');
    }

    public function show(CustomerInvoice $customerInvoice): View
    {
        $customerInvoice->load(['customer', 'doctor', 'lines.medicine', 'responsiblePerson']);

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
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['credit' => $e->getMessage()]);
        }

        return redirect()->route('customer-invoices.show', $customerInvoice)->with('status', 'Updated.');
    }

    public function verify(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);

        $this->service->verifyAndPost(
            $customerInvoice->fresh('lines'),
            $request->user(),
            $data['password']
        );

        return back()->with('status', 'Invoice verified and posted.');
    }

    public function hold(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);

        $this->service->saveAsHolding(
            $customerInvoice->fresh('lines'),
            $request->user(),
            $data['password']
        );

        return redirect()->route('holding-invoices.show', $customerInvoice)
            ->with('status', 'Bill held; stock reserved.');
    }

    public function post(Request $request, CustomerInvoice $customerInvoice): RedirectResponse
    {
        $this->service->post($customerInvoice->fresh('lines'), $request->user());

        return back()->with('status', 'Invoice posted.');
    }

    public function print(CustomerInvoice $customerInvoice): View
    {
        $customerInvoice->load(['customer', 'doctor', 'lines.medicine']);

        return view('pharmacy.customer-invoices.print', ['invoice' => $customerInvoice]);
    }

    protected function form(CustomerInvoice $invoice, string $view = 'pharmacy.customer-invoices.form'): View
    {
        return view($view, [
            'invoice' => $invoice->loadMissing(['billedByUser', 'verifiedByUser']),
            'customers' => PharmacyCustomer::query()->withOpenCreditTotal()->orderBy('name')->get(),
            'doctors' => PharmacyDoctor::orderBy('name')->get(),
            'responsibles' => PharmacyResponsible::orderBy('name')->get(),
            'discounts' => CustomerDiscount::orderBy('name')->get(),
            // Master → customer invoice lines (Product, Potency, Pack, Company, Group, Rack).
            'medicines' => PharmacyMedicine::query()
                ->where(function ($query) {
                    $query->where('can_be_sold', true)->orWhereNull('can_be_sold');
                })
                ->orderBy('name')
                ->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'racks' => PharmacyRack::orderBy('name')->get(),
            'stocks' => EntryStock::with(['medicine', 'rack'])->whereRaw('(stock - hold_qty) > 0')->limit(200)->get(),
            'holdBills' => CustomerInvoice::query()
                ->where('is_holding_invoice', true)
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'invoice_number', 'sequence_name']),
            'lookupInvoices' => CustomerInvoice::query()
                ->where('is_holding_invoice', false)
                ->where('is_packing_invoice', false)
                ->where('is_quotation_invoice', false)
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'invoice_number']),
            'routePrefix' => 'customer-invoices',
        ]);
    }

    protected function validatedHeader(Request $request): array
    {
        $header = $request->validate([
            'pharmacy_customer_id' => ['nullable', 'exists:pharmacy_customers,id'],
            'phone_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'gst_type' => ['required', 'in:plus,minus'],
            'responsible_person_id' => ['nullable', 'exists:pharmacy_responsibles,id'],
            'pharmacy_doctor_id' => ['nullable', 'exists:pharmacy_doctors,id'],
            'discount_category_id' => ['nullable', 'exists:customer_discounts,id'],
            'discount_type' => ['nullable', 'in:percentage,amount'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'invoice_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'payment_mode' => ['nullable', 'in:cash,credit,upi,card,cheque'],
            'expense' => ['nullable', 'numeric', 'min:0'],
            'expense_amt' => ['nullable', 'numeric', 'min:0'],
            'is_credit_customer' => ['nullable', 'boolean'],
        ]);
        $header['expiry_medicine'] = $request->boolean('expiry_medicine');
        $header['discount_type'] = $header['discount_type'] ?? 'percentage';
        $header['discount_rate'] = $header['discount_rate'] ?? 0;
        $header['discount_total'] = $header['discount_total'] ?? 0;
        $header['expense_amt'] = $header['expense_amt'] ?? ($header['expense'] ?? 0);
        if ($request->user()) {
            $header['billed_by'] = $request->user()->id;
        }

        return $header;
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

            $mrp = (float) ($line['mrp'] ?? $stock?->mrp ?? 0);
            $medicineId = $line['medicine_id'] ?? $stock?->medicine_id;
            $stockInHand = $line['stock_in_hand'] ?? null;
            if ($stockInHand === null || $stockInHand === '') {
                $stockInHand = $medicineId
                    ? EntryStock::query()
                        ->where('medicine_id', $medicineId)
                        ->get()
                        ->sum(fn (EntryStock $entry) => $entry->availableQty())
                    : ($stock?->availableQty() ?? 0);
            }

            $invoice->lines()->create([
                'medicine_id' => $medicineId,
                'potency_id' => $line['potency_id'] ?? $stock?->potency_id,
                'company_id' => $line['company_id'] ?? $stock?->company_id,
                'packing_id' => $line['packing_id'] ?? $stock?->packing_id,
                'group_id' => $line['group_id'] ?? $stock?->group_id,
                'rack_id' => $line['rack_id'] ?? $stock?->rack_id,
                'entry_stock_id' => $stock?->id,
                'stock_in_hand' => $stockInHand,
                'batch' => $line['batch'] ?? $stock?->batch,
                'mfg' => $line['mfg'] ?? $stock?->mfd_date,
                'exp' => $line['exp'] ?? $stock?->exp_date,
                'mrp' => $mrp,
                'qty' => $line['qty'] ?? 0,
                'discount_percent' => $line['discount_percent'] ?? 0,
                'unit_tp' => $line['unit_tp'] ?? $mrp,
                'unit_p' => $line['unit_p'] ?? $mrp,
                'tax_percent' => $line['tax_percent'] ?? $stock?->gst_percent ?? 0,
                'tax_amt' => $line['tax_amt'] ?? 0,
                'total' => $line['total'] ?? 0,
                'hsn' => $line['hsn'] ?? $stock?->hsn_code,
            ]);
        }
    }
}
