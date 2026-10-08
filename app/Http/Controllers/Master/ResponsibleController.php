<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacyResponsible;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResponsibleController extends Controller
{
    public function index(): View
    {
        return view('pharmacy.masters.responsibles.index', [
            'items' => PharmacyResponsible::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.responsibles.form', ['item' => new PharmacyResponsible]);
    }

    public function store(Request $request): RedirectResponse
    {
        PharmacyResponsible::create($this->validated($request));

        return redirect()->route('masters.responsibles.index')->with('success', 'Responsible created.');
    }

    public function edit(PharmacyResponsible $responsible): View
    {
        return view('pharmacy.masters.responsibles.form', ['item' => $responsible]);
    }

    public function update(Request $request, PharmacyResponsible $responsible): RedirectResponse
    {
        $responsible->update($this->validated($request));

        return redirect()->route('masters.responsibles.index')->with('success', 'Responsible updated.');
    }

    public function destroy(PharmacyResponsible $responsible): RedirectResponse
    {
        $responsible->delete();

        return redirect()->route('masters.responsibles.index')->with('success', 'Responsible deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
        ]);
    }
}
