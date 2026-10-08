<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Services\Pharmacy\SupplierInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierInvoiceController extends Controller
{
    public function __construct(private readonly SupplierInvoiceService $service) {}

    public function index(): View
    {
        return view('pharmacy.invoices.supplier.index', [
            'items' => SupplierInvoice::with('supplier')->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.invoices.supplier.form', $this->formData(new SupplierInvoice([
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $invoice = SupplierInvoice::query()->create($this->validated($request));
        $this->syncLines($invoice, $request->input('lines', []));
        $this->service->recomputeTotals($invoice->fresh('lines'));

        return redirect()->route('supplier-invoices.edit', $invoice)->with('success', 'Supplier invoice saved.');
    }

    public function edit(SupplierInvoice $supplier_invoice): View
    {
        return view('pharmacy.invoices.supplier.form', $this->formData($supplier_invoice->load('lines')));
    }

    public function update(Request $request, SupplierInvoice $supplier_invoice): RedirectResponse
    {
        $supplier_invoice->update($this->validated($request));
        $supplier_invoice->lines()->delete();
        $this->syncLines($supplier_invoice, $request->input('lines', []));
        $this->service->recomputeTotals($supplier_invoice->fresh('lines'));

        return back()->with('success', 'Updated.');
    }

    public function pay(SupplierInvoice $supplier_invoice): RedirectResponse
    {
        $this->service->postAndCreateStock($supplier_invoice->fresh('lines'));

        return back()->with('success', 'Invoice paid and stock created.');
    }

    public function groupDiscount(Request $request, SupplierInvoice $supplier_invoice): RedirectResponse
    {
        $data = $request->validate([
            'group_id' => 'required|exists:pharmacy_groups,id',
            'discount_percent' => 'required|numeric|min:0|max:100',
        ]);
        $this->service->applyGroupDiscount($supplier_invoice->fresh('lines'), (int) $data['group_id'], (float) $data['discount_percent']);

        return back()->with('success', 'Group discount applied.');
    }

    public function downloadQr(SupplierInvoice $supplier_invoice, int $line): StreamedResponse
    {
        $row = $supplier_invoice->lines()->findOrFail($line);
        if (! $row->line_uid) {
            $row->line_uid = (string) Str::uuid();
            $row->qr_payload = 'SUPPLIER:'.$row->line_uid;
            $row->save();
        }
        $payload = $row->qr_payload ?: ('SUPPLIER:'.$row->line_uid);

        return response()->streamDownload(function () use ($payload) {
            echo $payload;
        }, 'qr-'.$row->line_uid.'.txt');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'pharmacy_supplier_id' => 'required|exists:pharmacy_suppliers,id',
            'supplier_invoice_no' => 'nullable|string',
            'invoice_date' => 'nullable|date',
            'delivery_date' => 'nullable|date',
            'bill_discount' => 'nullable|numeric',
            'remarks' => 'nullable|string',
        ]);
    }

    private function syncLines(SupplierInvoice $invoice, array $lines): void
    {
        foreach ($lines as $line) {
            if (empty($line['medicine_id'])) {
                continue;
            }
            $invoice->lines()->create([
                'medicine_id' => $line['medicine_id'],
                'potency_id' => $line['potency_id'] ?? null,
                'packing_id' => $line['packing_id'] ?? null,
                'company_id' => $line['company_id'] ?? null,
                'group_id' => $line['group_id'] ?? null,
                'rack_id' => $line['rack_id'] ?? null,
                'batch' => $line['batch'] ?? null,
                'mfd' => $line['mfd'] ?? null,
                'exp' => $line['exp'] ?? null,
                'mrp' => $line['mrp'] ?? 0,
                'qty' => $line['qty'] ?? 0,
                'u_price' => $line['u_price'] ?? 0,
                'discount_percent' => $line['discount_percent'] ?? 0,
                'tax_percent' => $line['tax_percent'] ?? 0,
                'hsn' => $line['hsn'] ?? null,
                'line_uid' => (string) Str::uuid(),
            ]);
        }
    }

    private function formData(SupplierInvoice $invoice): array
    {
        return [
            'invoice' => $invoice,
            'suppliers' => PharmacySupplier::orderBy('name')->get(),
            'medicines' => PharmacyMedicine::orderBy('name')->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'racks' => PharmacyRack::orderBy('name')->get(),
        ];
    }
}
