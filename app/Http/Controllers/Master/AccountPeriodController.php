<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AccountPeriod;
use App\Models\FiscalYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountPeriodController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $items = AccountPeriod::query()
            ->with('fiscalYear')
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('state', 'like', $like)
                        ->orWhereHas('fiscalYear', fn ($fy) => $fy->where('name', 'like', $like));
                });
            })
            ->orderByDesc('date_start')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.masters.account-periods.index', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.account-periods.form', [
            'item' => new AccountPeriod(['state' => 'draft']),
            'fiscalYears' => FiscalYear::orderByDesc('date_start')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $account_period = AccountPeriod::create($this->validated($request));

        return redirect()->route('masters.account-periods.edit', $account_period)->with('success', 'Account period created.');
    }

    public function edit(AccountPeriod $account_period): View
    {
        return view('pharmacy.masters.account-periods.form', [
            'item' => $account_period,
            'fiscalYears' => FiscalYear::orderByDesc('date_start')->get(),
        ]);
    }

    public function update(Request $request, AccountPeriod $account_period): RedirectResponse
    {
        $account_period->update($this->validated($request));

        return redirect()->route('masters.account-periods.edit', $account_period)->with('success', 'Account period updated.');
    }

    public function destroy(AccountPeriod $account_period): RedirectResponse
    {
        $account_period->delete();

        return redirect()->route('masters.account-periods.index')->with('success', 'Account period deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'fiscal_year_id' => ['required', 'exists:fiscal_years,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'date_start' => ['required', 'date'],
            'date_end' => ['required', 'date', 'after_or_equal:date_start'],
            'state' => ['required', Rule::in(['draft', 'done'])],
        ]);
    }
}
