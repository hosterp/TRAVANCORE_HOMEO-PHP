<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\FiscalYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FiscalYearController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = FiscalYear::query()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('state', 'like', $like);
                });
            })
            ->orderByDesc('date_start')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.fiscal-years.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.fiscal-years.form', ['item' => new FiscalYear(['state' => 'draft'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $fiscal_year = FiscalYear::create($this->validated($request));

        return redirect()->route('masters.fiscal-years.edit', $fiscal_year)->with('success', 'Fiscal year created.');
    }

    public function edit(FiscalYear $fiscal_year): View
    {
        return view('pharmacy.masters.fiscal-years.form', ['item' => $fiscal_year]);
    }

    public function update(Request $request, FiscalYear $fiscal_year): RedirectResponse
    {
        $fiscal_year->update($this->validated($request));

        return redirect()->route('masters.fiscal-years.edit', $fiscal_year)->with('success', 'Fiscal year updated.');
    }

    public function destroy(FiscalYear $fiscal_year): RedirectResponse
    {
        $fiscal_year->delete();

        return redirect()->route('masters.fiscal-years.index')->with('success', 'Fiscal year deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'date_start' => ['required', 'date'],
            'date_end' => ['required', 'date', 'after_or_equal:date_start'],
            'state' => ['required', Rule::in(['draft', 'done'])],
        ]);
    }
}
