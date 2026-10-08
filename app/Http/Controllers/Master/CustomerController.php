<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CustomerDiscount;
use App\Models\PharmacyCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        return view('pharmacy.masters.customers.index', [
            'items' => PharmacyCustomer::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.customers.form', [
            'item' => new PharmacyCustomer,
            'discounts' => CustomerDiscount::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        PharmacyCustomer::create($data);

        return redirect()->route('masters.customers.index')->with('success', 'Customer created.');
    }

    public function edit(PharmacyCustomer $customer): View
    {
        return view('pharmacy.masters.customers.form', [
            'item' => $customer,
            'discounts' => CustomerDiscount::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, PharmacyCustomer $customer): RedirectResponse
    {
        $customer->update($this->validated($request, updating: true));

        return redirect()->route('masters.customers.index')->with('success', 'Customer updated.');
    }

    public function destroy(PharmacyCustomer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('masters.customers.index')->with('success', 'Customer deleted.');
    }

    private function validated(Request $request, bool $updating = false): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'place' => ['nullable', 'string', 'max:255'],
            'is_b2b' => ['sometimes', 'boolean'],
            'is_b2c' => ['sometimes', 'boolean'],
            'gst_no' => ['nullable', 'string', 'max:20'],
            'is_credit_customer' => ['sometimes', 'boolean'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'credit_limit_amount' => ['nullable', 'numeric', 'min:0'],
            'credit_limit_days' => ['nullable', 'integer', 'min:0'],
            'credit_remaining_amount' => ['nullable', 'numeric'],
            'credit_end_date' => ['nullable', 'date'],
            'credit_used_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_category_id' => ['nullable', 'exists:customer_discounts,id'],
            'old_balance' => ['nullable', 'numeric'],
        ]);

        $data['is_b2b'] = $request->boolean('is_b2b');
        $data['is_b2c'] = $request->boolean('is_b2c');
        $data['is_credit_customer'] = $request->boolean('is_credit_customer');

        if (isset($data['credit_limit_amount']) && ! isset($data['credit_limit'])) {
            $data['credit_limit'] = $data['credit_limit_amount'];
        } elseif (isset($data['credit_limit']) && empty($data['credit_limit_amount'])) {
            $data['credit_limit_amount'] = $data['credit_limit'];
        }

        if ($updating) {
            // Keep client-provided remaining/end date on update; creating hook handles create.
        }

        return $data;
    }
}
