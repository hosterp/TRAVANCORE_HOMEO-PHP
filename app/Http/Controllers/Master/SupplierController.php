<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CustomerDiscount;
use App\Models\PharmacySupplier;
use App\Support\IndianStates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplierController extends Controller
{
    private const GST_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacySupplier::query()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('reg_no', 'like', $like)
                        ->orWhere('dl_no', 'like', $like)
                        ->orWhere('mobile', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('gst_no', 'like', $like)
                        ->orWhere('place', 'like', $like)
                        ->orWhere('state', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.suppliers.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.suppliers.form', $this->formData(new PharmacySupplier));
    }

    public function store(Request $request): RedirectResponse
    {
        PharmacySupplier::create($this->validated($request));

        return redirect()->route('masters.suppliers.index')->with('success', 'Supplier created.');
    }

    public function edit(PharmacySupplier $supplier): View
    {
        return view('pharmacy.masters.suppliers.form', $this->formData($supplier));
    }

    public function update(Request $request, PharmacySupplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request));

        return redirect()->route('masters.suppliers.index')->with('success', 'Supplier updated.');
    }

    public function destroy(PharmacySupplier $supplier): RedirectResponse
    {
        $supplier->delete();

        return redirect()->route('masters.suppliers.index')->with('success', 'Supplier deleted.');
    }

    /**
     * @return array{item: PharmacySupplier, discounts: Collection<int, CustomerDiscount>, states: list<string>}
     */
    private function formData(PharmacySupplier $item): array
    {
        return [
            'item' => $item,
            'discounts' => CustomerDiscount::orderBy('name')->get(),
            'states' => IndianStates::names(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'place' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255', Rule::in(IndianStates::names())],
            'reg_no' => ['nullable', 'string', 'max:255'],
            'is_b2b' => ['sometimes', 'boolean'],
            'is_b2c' => ['sometimes', 'boolean'],
            'is_interstate' => ['sometimes', 'boolean'],
            'gst_no' => ['nullable', 'string', 'max:20'],
            'dl_no' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'credit_limit_amount' => ['nullable', 'numeric', 'min:0'],
            'credit_limit_days' => ['nullable', 'integer', 'min:0'],
            'discount_category_id' => ['nullable', 'exists:customer_discounts,id'],
        ]);

        $data['is_b2b'] = $request->boolean('is_b2b');
        $data['is_b2c'] = $request->boolean('is_b2c');
        $data['is_interstate'] = $request->boolean('is_interstate');
        $data['credit_limit_amount'] = (float) ($data['credit_limit_amount'] ?? 0);
        $data['credit_limit_days'] = (int) ($data['credit_limit_days'] ?? 0);
        $data['state'] = filled($data['state'] ?? null) ? (string) $data['state'] : null;

        if ($data['is_b2b']) {
            $gst = strtoupper((string) ($data['gst_no'] ?? ''));
            if ($gst === '' || ! preg_match(self::GST_REGEX, $gst)) {
                throw ValidationException::withMessages([
                    'gst_no' => 'A valid Indian GST number is required for B2B suppliers.',
                ]);
            }
            $data['gst_no'] = $gst;
        }

        return $data;
    }
}
