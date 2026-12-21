<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacySupplier;
use App\Support\IndianStates;
use App\Support\PharmacyMasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $supplier = PharmacySupplier::create($this->validated($request, null));
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.suppliers.edit', $supplier)->with('success', 'Supplier created.');
    }

    public function edit(PharmacySupplier $supplier): View
    {
        return view('pharmacy.masters.suppliers.form', $this->formData($supplier));
    }

    public function update(Request $request, PharmacySupplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request, $supplier));
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.suppliers.edit', $supplier)->with('success', 'Supplier updated.');
    }

    public function destroy(PharmacySupplier $supplier): RedirectResponse
    {
        if ($supplier->invoices()->exists()
            || $supplier->discounts()->exists()
            || $supplier->additionalDiscounts()->exists()
            || $supplier->purchaseOrders()->exists()
            || $supplier->customerInvoices()->exists()) {
            return redirect()->route('masters.suppliers.index')
                ->withErrors(['supplier' => 'Cannot delete: this supplier is still used in invoices, purchase orders, or discounts. Remove those references first.']);
        }

        $supplier->delete();
        PharmacyMasterOptions::forgetAll();

        return redirect()->route('masters.suppliers.index')->with('success', 'Supplier deleted.');
    }

    /**
     * Quick-create from supplier invoice Supplier typeahead.
     */
    public function quickStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $supplier = PharmacySupplier::query()->create([
            'name' => trim($data['name']),
            'is_b2b' => false,
            'is_b2c' => true,
            'is_interstate' => false,
        ]);
        PharmacyMasterOptions::forgetAll();

        return response()->json([
            'id' => $supplier->id,
            'name' => $supplier->name,
            'address' => $supplier->address ?? '',
            'state' => $supplier->state ?? '',
        ], 201);
    }

    /**
     * @return array{item: PharmacySupplier, states: array<string, string>}
     */
    private function formData(PharmacySupplier $item): array
    {
        return [
            'item' => $item,
            'states' => IndianStates::options(),
        ];
    }

    private function validated(Request $request, ?PharmacySupplier $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'place' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255', Rule::in(IndianStates::acceptedValues())],
            'reg_no' => ['nullable', 'string', 'max:255'],
            'is_b2b' => ['sometimes', 'boolean'],
            'is_b2c' => ['sometimes', 'boolean'],
            'is_interstate' => ['sometimes', 'boolean'],
            'gst_no' => ['nullable', 'string', 'max:20'],
            'dl_no' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $data['is_b2b'] = $request->boolean('is_b2b');
        $data['is_b2c'] = $request->boolean('is_b2c');
        // B2B and B2C are mutually exclusive; B2B wins if both are submitted.
        if ($data['is_b2b']) {
            $data['is_b2c'] = false;
        }
        $data['is_interstate'] = $request->boolean('is_interstate');
        $data['state'] = IndianStates::normalize($data['state'] ?? null);

        if ($data['is_b2b']) {
            $gst = strtoupper((string) ($data['gst_no'] ?? ''));
            if ($gst === '' || ! preg_match(self::GST_REGEX, $gst)) {
                throw ValidationException::withMessages([
                    'gst_no' => 'A valid Indian GST number is required for B2B suppliers.',
                ]);
            }
            $data['gst_no'] = $gst;
        }

        unset($data['photo'], $data['photo_path']);
        $upload = $request->file('photo');
        if ($upload && $upload->isValid()) {
            $storedPath = $upload->store('suppliers', 'public');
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
        $name = trim((string) ($data['name'] ?? ''));
        if ($place !== '' && $name !== '' && stripos($name, $place) === false) {
            $data['name'] = $name.', '.$place;
        }

        return $data;
    }
}
