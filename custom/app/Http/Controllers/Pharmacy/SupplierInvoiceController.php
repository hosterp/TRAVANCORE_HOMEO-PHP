<?php

namespace App\Http\Controllers\Pharmacy;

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
use Illuminate\Http\Response;
use Illuminate\View\View;

class SupplierInvoiceController extends Controller
{
    public function __construct(private readonly SupplierInvoiceService $service) {}

    public function index(): View
    {
        return view('pharmacy.supplier-invoices.index', [
            'invoices' => SupplierInvoice::with('supplier')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return $this->form(new SupplierInvoice([
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $invoice = SupplierInvoice::query()->create($this->validatedHeader($request) + ['state' => 'draft']);
        $this->syncLines($invoice, $request->input('lines', []));
        $this->service->recalculate($invoice);

        return redirect()->route('supplier-invoices.show', $invoice)->with('status', 'Supplier invoice created.');
    }

    public function show(SupplierInvoice $supplierInvoice): View
    {
        $supplierInvoice->load(['supplier', 'lines.medicine', 'lines.group', 'lines.rack']);

        return view('pharmacy.supplier-invoices.show', [
            'invoice' => $supplierInvoice,
            'groups' => PharmacyGroup::orderBy('name')->get(),
        ]);
    }

    public function edit(SupplierInvoice $supplierInvoice): View|RedirectResponse
    {
        if ($supplierInvoice->state !== 'draft') {
            return redirect()->route('supplier-invoices.show', $supplierInvoice)
                ->withErrors(['state' => 'Only draft invoices can be edited.']);
        }
        $supplierInvoice->load('lines');

        return $this->form($supplierInvoice);
    }

    public function update(Request $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        if ($supplierInvoice->state !== 'draft') {
            return back()->withErrors(['state' => 'Only draft invoices can be edited.']);
        }
        $supplierInvoice->update($this->validatedHeader($request));
        $supplierInvoice->lines()->delete();
        $this->syncLines($supplierInvoice, $request->input('lines', []));
        $this->service->recalculate($supplierInvoice);

        return redirect()->route('supplier-invoices.show', $supplierInvoice)->with('status', 'Updated.');
    }

    public function post(SupplierInvoice $supplierInvoice): RedirectResponse
    {
        try {
            $this->service->post($supplierInvoice);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['post' => $e->getMessage()]);
        }

        return back()->with('status', 'Invoice posted; stock created.');
    }

    public function pay(SupplierInvoice $supplierInvoice): RedirectResponse
    {
        try {
            $this->service->pay($supplierInvoice);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return back()->with('status', 'Invoice marked paid.');
    }

    public function groupDiscount(Request $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        $data = $request->validate([
            'group_id' => ['required', 'exists:pharmacy_groups,id'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $this->service->applyGroupDiscount(
                $supplierInvoice,
                (int) $data['group_id'],
                (float) $data['discount_percent']
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['group_discount' => $e->getMessage()]);
        }

        return back()->with('status', 'Group discount applied.');
    }

    public function downloadQr(SupplierInvoice $supplierInvoice, int $line): Response
    {
        $lineModel = $supplierInvoice->lines()->findOrFail($line);
        $payload = $lineModel->qr_payload ?: '{}';

        return response($payload, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="qr-line-'.$lineModel->id.'.json"',
        ]);
    }

    private function form(SupplierInvoice $invoice): View
    {
        return view('pharmacy.supplier-invoices.form', [
            'invoice' => $invoice,
            'suppliers' => PharmacySupplier::orderBy('name')->get(),
            'medicines' => PharmacyMedicine::orderBy('name')->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'racks' => PharmacyRack::orderBy('name')->get(),
        ]);
    }

    private function validatedHeader(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['nullable', 'exists:pharmacy_suppliers,id'],
            'supplier_invoice_no' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'bill_discount' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
        ]);
    }

    private function syncLines(SupplierInvoice $invoice, array $lines): void
    {
        foreach ($lines as $line) {
            if (empty($line['medicine_id']) && empty($line['qty'])) {
                continue;
            }
            $invoice->lines()->create([
                'medicine_id' => $line['medicine_id'] ?? null,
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
                'u_price' => $line['u_price'] ?? ($line['mrp'] ?? 0),
                'discount_percent' => $line['discount_percent'] ?? 0,
                'tax_percent' => $line['tax_percent'] ?? 0,
                'hsn' => $line['hsn'] ?? null,
            ]);
        }
    }
}
