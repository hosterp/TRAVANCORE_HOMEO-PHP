<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\NamesSortedPager;
use App\Models\CustomerDiscount;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerDiscountController extends Controller
{
    use NamesSortedPager;

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = CustomerDiscount::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('discount_type', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('pharmacy.masters.customer-discounts.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function quickStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:customer_discounts,name'],
        ]);

        $item = CustomerDiscount::create([
            'name' => trim($data['name']),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);

        PharmacyMasterOptions::forgetAll();

        return response()->json([
            'id' => $item->getKey(),
            'name' => $item->name,
        ], 201);
    }

    public function quickUpdate(Request $request, CustomerDiscount $customer_discount): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('customer_discounts', 'name')->ignore($customer_discount->id)],
        ]);

        $customer_discount->update(['name' => trim($data['name'])]);
        PharmacyMasterOptions::forgetAll();

        return response()->json([
            'id' => $customer_discount->getKey(),
            'name' => $customer_discount->name,
        ]);
    }

    public function quickStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:customer_discounts,name'],
        ]);

        $item = CustomerDiscount::create([
            'name' => trim($data['name']),
            'discount_type' => 'percentage',
            'value' => 0,
        ]);

        PharmacyMasterOptions::forgetAll();

        return response()->json([
            'id' => $item->getKey(),
            'name' => $item->name,
        ], 201);
    }

    public function quickUpdate(Request $request, CustomerDiscount $customer_discount): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('customer_discounts', 'name')->ignore($customer_discount->id)],
        ]);

        $customer_discount->update(['name' => trim($data['name'])]);
        PharmacyMasterOptions::forgetAll();

        return response()->json([
            'id' => $customer_discount->getKey(),
            'name' => $customer_discount->name,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.customer-discounts.form', [
            'item' => new CustomerDiscount(['discount_type' => 'percentage', 'value' => 0]),
            'position' => null,
            'total' => CustomerDiscount::count(),
            'prevId' => null,
            'nextId' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $item = CustomerDiscount::create($data);

        return redirect()
            ->route('masters.customer-discounts.edit', $item)
            ->with('success', 'Discount category created.');
    }

    public function edit(CustomerDiscount $customer_discount): View
    {
        return view('pharmacy.masters.customer-discounts.form', array_merge([
            'item' => $customer_discount,
        ], $this->pagerFor($customer_discount)));
    }

    public function update(Request $request, CustomerDiscount $customer_discount): RedirectResponse
    {
        $data = $this->validated($request, $customer_discount->id);
        $customer_discount->update($data);

        return redirect()
            ->route('masters.customer-discounts.edit', $customer_discount)
            ->with('success', 'Discount category updated.');
    }

    public function destroy(CustomerDiscount $customer_discount): RedirectResponse
    {
        $customer_discount->delete();

        return redirect()->route('masters.customer-discounts.index')->with('success', 'Discount category deleted.');
    }

    /**
     * @return array{position: int, total: int, prevId: int|null, nextId: int|null}
     */
    private function pagerFor(CustomerDiscount $item): array
    {
        return $this->pagerForNamed($item);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('customer_discounts', 'name')->ignore($ignoreId)],
            'discount_type' => ['required', Rule::in(['percentage', 'amount'])],
            'value' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
