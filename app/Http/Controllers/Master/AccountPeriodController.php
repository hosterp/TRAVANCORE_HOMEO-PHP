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
    public function index(): View
    {
        return view('pharmacy.masters.account-periods.index', [
            'items' => AccountPeriod::query()->with('fiscalYear')->orderByDesc('date_start')->paginate(20),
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
        AccountPeriod::create($this->validated($request));

        return redirect()->route('masters.account-periods.index')->with('success', 'Account period created.');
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

        return redirect()->route('masters.account-periods.index')->with('success', 'Account period updated.');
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
