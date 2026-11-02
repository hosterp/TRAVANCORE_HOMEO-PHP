<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\QuickStoresByName;
use App\Models\PharmacyDoctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DoctorController extends Controller
{
    use QuickStoresByName;

    /**
     * Quick-create from invoice Doctor typeahead.
     */
    public function quickStore(Request $request): JsonResponse
    {
        return $this->quickStoreNamed($request, PharmacyDoctor::class, 'pharmacy_doctors', 'doctor');
    }

    public function quickUpdate(Request $request, PharmacyDoctor $doctor): JsonResponse
    {
        return $this->quickUpdateNamed($request, $doctor, 'pharmacy_doctors', 'doctor');
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyDoctor::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.doctors.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.doctors.form', ['item' => new PharmacyDoctor]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:pharmacy_doctors,name'],
        ]);

        $doctor = PharmacyDoctor::query()->create($data);

        return redirect()
            ->route('masters.doctors.edit', $doctor)
            ->with('success', 'Doctor created.');
    }

    public function edit(PharmacyDoctor $doctor): View
    {
        return view('pharmacy.masters.doctors.form', ['item' => $doctor]);
    }

    public function update(Request $request, PharmacyDoctor $doctor): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('pharmacy_doctors', 'name')->ignore($doctor->id)],
        ]);

        $doctor->update($data);

        return redirect()
            ->route('masters.doctors.edit', $doctor)
            ->with('success', 'Doctor updated.');
    }

    public function destroy(PharmacyDoctor $doctor): RedirectResponse
    {
        $doctor->delete();

        return redirect()
            ->route('masters.doctors.index')
            ->with('success', 'Doctor deleted.');
    }
}
