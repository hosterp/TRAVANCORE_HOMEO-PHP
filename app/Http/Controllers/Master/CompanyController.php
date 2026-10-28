<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacyCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = PharmacyCompany::query()
            ->when($q !== '', function ($query) use ($q): void {
                $query->where('name', 'like', '%'.$q.'%');
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.companies.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.companies.form', ['item' => new PharmacyCompany]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:pharmacy_companies,name'],
        ]);

        PharmacyCompany::create($data);

        return redirect()->route('masters.companies.index')->with('success', 'Company created.');
    }

    public function edit(PharmacyCompany $company): View
    {
        return view('pharmacy.masters.companies.form', ['item' => $company]);
    }

    public function update(Request $request, PharmacyCompany $company): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('pharmacy_companies', 'name')->ignore($company->id)],
        ]);

        $company->update($data);

        return redirect()->route('masters.companies.index')->with('success', 'Company updated.');
    }

    public function destroy(PharmacyCompany $company): RedirectResponse
    {
        $company->delete();

        return redirect()->route('masters.companies.index')->with('success', 'Company deleted.');
    }
}
