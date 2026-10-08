<?php

namespace App\Http\Controllers\Invoice;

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
use App\Models\PharmacyResponsible;
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerInvoiceController extends Controller
{
    public function __construct(private readonly CustomerInvoiceService $service) {}

    public function index(Request $request): View
    {
        $type = $request->string('type')->toString();
        if ($type === '' && $request->routeIs('invoices.holding.index')) {
            $type = 'holding';
        } elseif ($type === '' && $request->routeIs('invoices.packing.index')) {
            $type = 'packing';
        } elseif ($type === '' && $request->routeIs('invoices.quotation.index')) {
            $type = 'quotation';
        }

        $query = CustomerInvoice::with('customer')->latest('id');
        if ($type === 'holding') {
            $query->where('is_holding_invoice', true);
        } elseif ($type === 'packing') {
            $query->where('is_packing_invoice', true);
        } elseif ($type === 'quotation') {
            $query->where('is_quotation_invoice', true);
        } else {
            $query->where('is_holding_invoice', false)
                ->where('is_packing_invoice', false)
                ->where('is_quotation_invoice', false);
        }

        return view('pharmacy.invoices.customer.index', [
            'items' => $query->paginate(20),
            'type' => $type ?: 'customer',
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->string('type')->toString() ?: 'customer';

        return view('pharmacy.invoices.customer.form', $this->formData(new CustomerInvoice([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'draft',
            'is_holding_invoice' => $type === 'holding',
            'is_packing_invoice' => $type === 'packing',
            'is_quotation_invoice' => $type === 'quotation',
        ]), $type));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $invoice = CustomerInvoice::query()->create($data + ['state' => 'draft', 'status' => 'draft']);
        $this->syncLines($invoice, $request->input('lines', []));
        $this->service->recalculate($invoice->fresh('lines'));

        return redirect()->route('invoices.customer.edit', $invoice)->with('success', 'Invoice saved.');
    }

    public function edit(CustomerInvoice $invoice): View
    {
        $type = $invoice->is_holding_invoice ? 'holding' : ($invoice->is_packing_invoice ? 'packing' : ($invoice->is_quotation_invoice ? 'quotation' : 'customer'));

        return view('pharmacy.invoices.customer.form', $this->formData($invoice->load('lines.medicine'), $type));
    }

    public function update(Request $request, CustomerInvoice $invoice): RedirectResponse
    {
        $invoice->update($this->validated($request));
        $invoice->lines()->delete();
        $this->syncLines($invoice, $request->input('lines', []));
        $this->service->recalculate($invoice->fresh('lines'));

        return back()->with('success', 'Invoice updated.');
    }

    public function hold(Request $request, CustomerInvoice $invoice): RedirectResponse
    {
        $request->validate(['staff_password' => 'required|string']);
        $this->service->recalculate($invoice->fresh('lines'));
        $this->service->saveAsHolding($invoice, $request->user(), $request->string('staff_password')->toString());

        return redirect()->route('invoices.holding.index')->with('success', 'Saved as holding bill.');
    }

    public function verify(Request $request, CustomerInvoice $invoice): RedirectResponse
    {
        $request->validate(['staff_password' => 'required|string']);
        $this->service->verifyAndPost($invoice->fresh('lines'), $request->user(), $request->string('staff_password')->toString());

        return redirect()->route('invoices.customer.print', $invoice)->with('success', 'Invoice verified and posted.');
    }

    public function print(CustomerInvoice $invoice): View
    {
        return view('pharmacy.invoices.customer.print', [
            'invoice' => $invoice->load(['customer', 'lines.medicine', 'responsiblePerson']),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'pharmacy_customer_id' => 'nullable|exists:pharmacy_customers,id',
            'invoice_date' => 'nullable|date',
            'delivery_date' => 'nullable|date',
            'phone_no' => 'nullable|string',
            'address' => 'nullable|string',
            'gst_type' => 'required|in:plus,minus',
            'payment_mode' => 'required|in:cash,credit,upi,card,cheque',
            'responsible_person_id' => 'nullable|exists:pharmacy_responsibles,id',
            'pharmacy_doctor_id' => 'nullable|exists:pharmacy_doctors,id',
            'discount_category_id' => 'nullable|exists:customer_discounts,id',
            'expense' => 'nullable|numeric',
            'is_holding_invoice' => 'sometimes|boolean',
            'is_packing_invoice' => 'sometimes|boolean',
            'is_quotation_invoice' => 'sometimes|boolean',
        ]);
        $data['is_holding_invoice'] = $request->boolean('is_holding_invoice');
        $data['is_packing_invoice'] = $request->boolean('is_packing_invoice');
        $data['is_quotation_invoice'] = $request->boolean('is_quotation_invoice');
        $data['expiry_medicine'] = $request->boolean('expiry_medicine');
        $data['is_credit_customer'] = ($data['payment_mode'] ?? '') === 'credit';

        return $data;
    }

    private function syncLines(CustomerInvoice $invoice, array $lines): void
    {
        foreach ($lines as $line) {
            if (empty($line['entry_stock_id']) && empty($line['medicine_id'])) {
                continue;
            }
            $stock = ! empty($line['entry_stock_id']) ? EntryStock::find($line['entry_stock_id']) : null;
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
                'qty' => $line['qty'] ?? 1,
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

    private function formData(CustomerInvoice $invoice, string $type): array
    {
        return [
            'invoice' => $invoice,
            'type' => $type,
            'customers' => PharmacyCustomer::orderBy('name')->get(),
            'doctors' => PharmacyDoctor::orderBy('name')->get(),
            'responsibles' => PharmacyResponsible::orderBy('name')->get(),
            'discounts' => CustomerDiscount::orderBy('name')->get(),
            'medicines' => PharmacyMedicine::orderBy('name')->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'stocks' => EntryStock::with('medicine')->whereRaw('stock > hold_qty')->orderByDesc('id')->limit(300)->get(),
        ];
    }
}
