<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierDiscount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierDiscountController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = SupplierDiscount::query()
            ->with(['supplier', 'lines'])
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->whereHas('supplier', fn ($s) => $s->where('name', 'like', $like));
            })
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.supplier-discounts.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.supplier-discounts.form', $this->formData(new SupplierDiscount));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $discount = null;
        DB::transaction(function () use ($data, &$discount) {
            $discount = SupplierDiscount::create(['pharmacy_supplier_id' => $data['pharmacy_supplier_id']]);
            $this->syncLines($discount, $data['lines'] ?? []);
        });

        return redirect()->route('masters.supplier-discounts.edit', $discount)->with('success', 'Supplier discount created.');
    }

    public function edit(SupplierDiscount $supplier_discount): View
    {
        $supplier_discount->load('lines');

        return view('pharmacy.masters.supplier-discounts.form', $this->formData($supplier_discount));
    }

    public function update(Request $request, SupplierDiscount $supplier_discount): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($supplier_discount, $data) {
            $supplier_discount->update(['pharmacy_supplier_id' => $data['pharmacy_supplier_id']]);
            $supplier_discount->lines()->delete();
            $this->syncLines($supplier_discount, $data['lines'] ?? []);
        });

        return redirect()->route('masters.supplier-discounts.edit', $supplier_discount)->with('success', 'Supplier discount updated.');
    }

    public function destroy(SupplierDiscount $supplier_discount): RedirectResponse
    {
        $supplier_discount->delete();

        return redirect()->route('masters.supplier-discounts.index')->with('success', 'Supplier discount deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'lines' => ['nullable', 'array'],
            'lines.*.group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'lines.*.discount_percent' => ['required_with:lines', 'numeric', 'min:0', 'max:100'],
            'lines.*.company_id' => ['nullable', 'exists:pharmacy_companies,id'],
            'lines.*.medicine_id' => ['nullable', 'exists:pharmacy_medicines,id'],
            'lines.*.potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'lines.*.packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
        ]);
    }

    private function syncLines(SupplierDiscount $discount, array $lines): void
    {
        foreach ($lines as $line) {
            if (! isset($line['discount_percent'])) {
                continue;
            }
            $discount->lines()->create($line);
        }
    }

    private function formData(SupplierDiscount $item): array
    {
        return [
            'item' => $item,
            'suppliers' => PharmacySupplier::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'companies' => PharmacyCompany::orderBy('name')->get(),
            'medicines' => PharmacyMedicine::orderBy('name')->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
        ];
    }
}
