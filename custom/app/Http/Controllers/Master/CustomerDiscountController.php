<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CustomerDiscount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerDiscountController extends Controller
{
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
        $ids = CustomerDiscount::query()->orderBy('name')->orderBy('id')->pluck('id')->all();
        $total = count($ids);
        $index = array_search($item->id, $ids, true);
        $position = $index === false ? 0 : $index + 1;

        return [
            'position' => $position,
            'total' => $total,
            'prevId' => $index !== false && $index > 0 ? $ids[$index - 1] : null,
            'nextId' => $index !== false && $index < $total - 1 ? $ids[$index + 1] : null,
        ];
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
