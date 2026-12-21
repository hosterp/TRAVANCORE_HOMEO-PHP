<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacyGroup;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierAdditionalDiscount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierAdditionalDiscountController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = SupplierAdditionalDiscount::query()
            ->with(['supplier', 'group', 'potency', 'packing'])
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->whereHas('supplier', fn ($s) => $s->where('name', 'like', $like))
                        ->orWhereHas('group', fn ($g) => $g->where('name', 'like', $like));
                });
            })
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.supplier-additional-discounts.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.supplier-additional-discounts.form', $this->formData(new SupplierAdditionalDiscount));
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier_additional_discount = SupplierAdditionalDiscount::create($this->validated($request));

        return redirect()->route('masters.supplier-additional-discounts.edit', $supplier_additional_discount)->with('success', 'Additional discount created.');
    }

    public function edit(SupplierAdditionalDiscount $supplier_additional_discount): View
    {
        return view('pharmacy.masters.supplier-additional-discounts.form', $this->formData($supplier_additional_discount));
    }

    public function update(Request $request, SupplierAdditionalDiscount $supplier_additional_discount): RedirectResponse
    {
        $supplier_additional_discount->update($this->validated($request));

        return redirect()->route('masters.supplier-additional-discounts.edit', $supplier_additional_discount)->with('success', 'Additional discount updated.');
    }

    public function destroy(SupplierAdditionalDiscount $supplier_additional_discount): RedirectResponse
    {
        $supplier_additional_discount->delete();

        return redirect()->route('masters.supplier-additional-discounts.index')->with('success', 'Additional discount deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'pharmacy_supplier_id' => ['required', 'exists:pharmacy_suppliers,id'],
            'group_id' => ['nullable', 'exists:pharmacy_groups,id'],
            'potency_id' => ['nullable', 'exists:pharmacy_potencies,id'],
            'packing_id' => ['nullable', 'exists:pharmacy_packings,id'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'expiry_months' => ['required', 'integer', 'min:0'],
        ]);
    }

    private function formData(SupplierAdditionalDiscount $item): array
    {
        return [
            'item' => $item,
            'suppliers' => PharmacySupplier::orderBy('name')->get(),
            'groups' => PharmacyGroup::orderBy('name')->get(),
            'potencies' => PharmacyPotency::orderBy('name')->get(),
            'packings' => PharmacyPacking::orderBy('name')->get(),
        ];
    }
}
