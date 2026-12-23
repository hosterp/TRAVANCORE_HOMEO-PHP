<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CustomerDiscount;
use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Support\IndianGst;
use App\Support\IndianStates;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyCustomer::query()
            ->withOpenCreditTotal()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('mobile', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('place', 'like', $like)
                        ->orWhere('state', 'like', $like)
                        ->orWhere('reg_no', 'like', $like)
                        ->orWhere('dl_no', 'like', $like)
                        ->orWhere('gst_no', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.customers.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        $customer = new PharmacyCustomer([
            'is_b2c' => true,
        ]);

        return view('pharmacy.masters.customers.form', $this->formData($customer));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $customer = PharmacyCustomer::create($data);
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.customers.edit', $customer)->with('success', 'Customer created.');
    }

    public function edit(PharmacyCustomer $customer): View
    {
        return view('pharmacy.masters.customers.form', $this->formData($customer));
    }

    public function update(Request $request, PharmacyCustomer $customer): RedirectResponse
    {
        $customer->update($this->validated($request, $customer));
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.customers.edit', $customer)->with('success', 'Customer updated.');
    }

    public function destroy(PharmacyCustomer $customer): RedirectResponse
    {
        $customer->delete();
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.customers.index')->with('success', 'Customer deleted.');
    }

    /**
     * Live customer catalog for open invoice forms (refresh without full page reload).
     */
    public function options(Request $request): JsonResponse
    {
        $exceptInvoiceId = $request->filled('except_invoice')
            ? (int) $request->input('except_invoice')
            : null;
        $exceptCustomerId = $exceptInvoiceId
            ? (int) (CustomerInvoice::query()->whereKey($exceptInvoiceId)->value('pharmacy_customer_id') ?? 0)
            : 0;

        $customers = PharmacyMasterOptions::customers()->map(function (PharmacyCustomer $customer) use ($exceptInvoiceId, $exceptCustomerId): array {
            if ($exceptInvoiceId && $exceptCustomerId > 0 && (int) $customer->id === $exceptCustomerId) {
                $optionUsed = $customer->effectiveCreditUsed($exceptInvoiceId);
                $optionRemaining = max(0.0, round($customer->creditLimitValue() - $optionUsed, 2));
            } else {
                $optionUsed = round((float) ($customer->credit_used_amount ?? 0), 2);
                $optionRemaining = round(
                    (float) ($customer->credit_remaining_amount
                        ?? max(0, $customer->creditLimitValue() - $optionUsed)),
                    2
                );
            }

            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address ?? '',
                'old_balance' => round((float) ($customer->old_balance ?? 0), 2),
                'credit_limit' => round($customer->creditLimitValue(), 2),
                'credit_used' => $optionUsed,
                'credit_remaining' => $optionRemaining,
                'is_credit_customer' => (bool) $customer->is_credit_customer,
                'is_b2b' => (bool) $customer->is_b2b,
                'is_b2c' => (bool) $customer->is_b2c,
                'discount_category_id' => $customer->discount_category_id
                    ? (int) $customer->discount_category_id
                    : null,
            ];
        })->values();

        return response()->json([
            'customers' => $customers,
        ]);
    }

    /**
     * Quick-create from customer invoice Customer dropdown.
     */
    public function quickStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_b2b' => ['sometimes', 'boolean'],
            'is_b2c' => ['sometimes', 'boolean'],
        ]);

        $name = (string) $data['name'];
        $this->ensureValidCustomerName($name);
        if ($this->customerNameExists($name)) {
            throw ValidationException::withMessages([
                'name' => 'The customer name has already been taken.',
            ]);
        }

        $customer = PharmacyCustomer::query()->create([
            'name' => $name,
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
            'credit_limit_amount' => 0,
            'credit_limit' => 0,
            'credit_used_amount' => 0,
            'credit_remaining_amount' => 0,
            'is_credit_customer' => false,
            'is_b2b' => $request->boolean('is_b2b'),
            'is_b2c' => $request->boolean('is_b2c'),
        ]);
        PharmacyMasterOptions::forgetAll();

        return response()->json($this->quickCustomerPayload($customer), 201);
    }

    /**
     * Quick-update from customer invoice Customer Edit button.
     */
    public function quickUpdate(Request $request, PharmacyCustomer $customer): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $name = (string) $data['name'];
        $this->ensureValidCustomerName($name);
        if (! $this->customerNameMatchesExisting($name, $customer->name)
            && $this->customerNameExists($name, (int) $customer->getKey())) {
            throw ValidationException::withMessages([
                'name' => 'The customer name has already been taken.',
            ]);
        }

        $customer->forceFill([
            'name' => $name,
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
        ])->save();
        PharmacyMasterOptions::forgetAll();

        return response()->json($this->quickCustomerPayload($customer->fresh()));
    }

    /**
     * @return array<string, mixed>
     */
    protected function quickCustomerPayload(PharmacyCustomer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'old_balance' => round((float) ($customer->old_balance ?? 0), 2),
            'credit_limit' => $customer->creditLimitValue(),
            'credit_used' => $customer->effectiveCreditUsed(),
            'credit_remaining' => $customer->effectiveCreditRemaining(),
            'is_credit_customer' => (bool) $customer->is_credit_customer,
            'is_b2b' => (bool) $customer->is_b2b,
            'is_b2c' => (bool) $customer->is_b2c,
        ];
    }

    /**
     * Live credit figures for customer invoice credit banner.
     * Pass except_invoice to exclude the invoice currently being edited
     * so the form can project that draft's total without double-counting.
     */
    public function creditSnapshot(Request $request, PharmacyCustomer $customer): JsonResponse
    {
        $exceptInvoiceId = $request->filled('except_invoice')
            ? (int) $request->input('except_invoice')
            : null;

        return response()->json([
            'id' => $customer->id,
            'credit_limit' => $customer->creditLimitValue(),
            'credit_used' => $customer->effectiveCreditUsed($exceptInvoiceId),
            'credit_remaining' => $customer->effectiveCreditRemaining($exceptInvoiceId),
            'is_credit_customer' => (bool) $customer->is_credit_customer,
        ]);
    }

    /**
     * @return array{item: PharmacyCustomer, discounts: Collection<int, CustomerDiscount>, states: array<string, string>}
     */
    private function formData(PharmacyCustomer $item): array
    {
        return [
            'item' => $item,
            'discounts' => CustomerDiscount::orderBy('name')->get(),
            'states' => IndianStates::options(),
        ];
    }

    private function validated(Request $request, ?PharmacyCustomer $existing = null): array
    {
        // The Credit End Date field is DD/MM/YYYY; store it as a date column.
        $request->merge([
            'credit_end_date' => $this->parseDisplayDate($request->input('credit_end_date')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'place' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'state' => ['nullable', 'string', 'max:255', Rule::in(IndianStates::acceptedValues())],
            'reg_no' => ['nullable', 'string', 'max:255'],
            'is_b2b' => ['sometimes', 'boolean'],
            'is_b2c' => ['sometimes', 'boolean'],
            'is_interstate' => ['sometimes', 'boolean'],
            'gst_no' => ['nullable', 'string', 'max:15'],
            'dl_no' => ['nullable', 'string', 'max:255'],
            'is_credit_customer' => ['sometimes', 'boolean'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'credit_limit_amount' => ['nullable', 'numeric', 'min:0'],
            'credit_limit_days' => ['nullable', 'integer', 'min:0'],
            'credit_remaining_amount' => ['nullable', 'numeric', 'min:0'],
            'credit_end_date' => ['nullable', 'date'],
            'credit_add_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_category_id' => ['nullable', 'exists:customer_discounts,id'],
            'old_balance' => ['nullable', 'numeric'],
            'advance_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data['is_b2b'] = $request->boolean('is_b2b');
        $data['is_b2c'] = $request->boolean('is_b2c');
        // B2B and B2C are mutually exclusive; B2B wins if both are submitted.
        if ($data['is_b2b']) {
            $data['is_b2c'] = false;
        }
        $data['is_interstate'] = $request->boolean('is_interstate');
        $data['is_credit_customer'] = $request->boolean('is_credit_customer');
        $data['state'] = IndianStates::normalize($data['state'] ?? null);
        $data['old_balance'] = round((float) ($data['old_balance'] ?? 0), 2);
        $data['advance_amount'] = round((float) ($data['advance_amount'] ?? 0), 2);

        $gst = IndianGst::normalize($data['gst_no'] ?? null);
        if ($gst === '') {
            $data['gst_no'] = null;
        } elseif (! IndianGst::isValid($gst)) {
            throw ValidationException::withMessages([
                'gst_no' => 'Enter a valid 15-character Indian GSTIN (e.g. 32AAAAA0000A1Z5).',
            ]);
        } else {
            $data['gst_no'] = $gst;
        }

        if ($data['is_b2b'] && ! IndianGst::isValid($data['gst_no'] ?? null)) {
            throw ValidationException::withMessages([
                'gst_no' => 'A valid Indian GST number is required for B2B customers.',
            ]);
        }

        $limit = (float) ($data['credit_limit_amount'] ?? $data['credit_limit'] ?? $existing?->credit_limit_amount ?? 0);
        // Used comes from unpaid posted credit invoices + open drafts (not the stale column).
        $used = $existing ? $existing->effectiveCreditUsed() : 0.0;

        // Add Credit raises the facility. Remaining is always Limit − Used
        // (e.g. limit 50, used 50, add 100 → limit 150, remaining 100).
        $add = (float) ($data['credit_add_amount'] ?? 0);
        unset($data['credit_add_amount']);
        if ($add > 0) {
            $limit = round($limit + $add, 2);
            $data['is_credit_customer'] = true;
        }

        $data['credit_limit_amount'] = $limit;
        $data['credit_limit'] = $limit;
        // Used mirrors Credit Used on the form (posted + open draft/holding).
        $data['credit_used_amount'] = $used;
        $data['credit_remaining_amount'] = max(0.0, round($limit - $used, 2));

        $days = (int) ($data['credit_limit_days'] ?? 0);
        $data['credit_limit_days'] = max(0, $days);
        if ($data['credit_limit_days'] > 0 && blank($data['credit_end_date'] ?? null)) {
            $data['credit_end_date'] = now()->addDays($data['credit_limit_days'])->toDateString();
        }
        if ($data['credit_limit_days'] === 0) {
            $data['credit_end_date'] = null;
        }

        if ($data['credit_limit_amount'] > 0 || $data['credit_remaining_amount'] > 0) {
            $data['is_credit_customer'] = true;
        }

        unset($data['photo'], $data['photo_path']);
        $upload = $request->file('photo');
        if ($upload && $upload->isValid()) {
            $storedPath = $upload->store('customers', 'public');
            if ($storedPath) {
                $previous = $existing?->photo_path;
                $data['photo_path'] = $storedPath;
                if (
                    $previous
                    && $previous !== $storedPath
                    && ! str_starts_with((string) $previous, 'http')
                ) {
                    Storage::disk('public')->delete($previous);
                }
            }
        }

        // Combine place into the name when provided (e.g. "name, manamel").
        $place = trim((string) ($data['place'] ?? ''));
        $name = (string) ($data['name'] ?? '');
        $this->ensureValidCustomerName($name);
        if ($place !== '' && stripos($name, $place) === false) {
            $name .= ', '.$place;
        }
        if (! $this->customerNameMatchesExisting($name, $existing?->name)
            && $this->customerNameExists($name, $existing?->id === null ? null : (int) $existing->id)) {
            throw ValidationException::withMessages([
                'name' => 'The customer name has already been taken.',
            ]);
        }
        $data['name'] = $name;

        return $data;
    }

    private function ensureValidCustomerName(string $name): void
    {
        if (trim($name) === '') {
            throw ValidationException::withMessages([
                'name' => 'The name field is required.',
            ]);
        }
    }

    private function customerNameMatchesExisting(string $name, ?string $existingName): bool
    {
        return $existingName !== null && mb_strtolower($name) === mb_strtolower($existingName);
    }

    private function customerNameExists(string $name, ?int $ignoreId = null): bool
    {
        return PharmacyCustomer::query()
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->whereRaw("LOWER(CONCAT(name, '|')) = LOWER(CONCAT(?, '|'))", [$name])
            ->exists();
    }

    /**
     * Accepts DD/MM/YYYY (form) or YYYY-MM-DD (legacy links) and returns ISO.
     */
    private function parseDisplayDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        try {
            $date = Carbon::createFromFormat('!d/m/Y', $value);
        } catch (\Throwable) {
            return $value;
        }

        return $date && $date->format('d/m/Y') === $value ? $date->toDateString() : $value;
    }
}
