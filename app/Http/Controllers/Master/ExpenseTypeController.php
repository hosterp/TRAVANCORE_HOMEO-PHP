<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PharmacyExpenseType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseTypeController extends Controller
{
    public function index(): View
    {
        return view('pharmacy.masters.expense-types.index', [
            'items' => PharmacyExpenseType::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.masters.expense-types.form', [
            'item' => new PharmacyExpenseType(['active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:pharmacy_expense_types,name'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['active'] = $request->boolean('active', true);

        PharmacyExpenseType::query()->create($data);

        return redirect()->route('masters.expense-types.index')->with('success', 'Expense type created.');
    }

    public function edit(PharmacyExpenseType $expense_type): View
    {
        return view('pharmacy.masters.expense-types.form', ['item' => $expense_type]);
    }

    public function update(Request $request, PharmacyExpenseType $expense_type): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('pharmacy_expense_types', 'name')->ignore($expense_type->id)],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['active'] = $request->boolean('active', true);

        $expense_type->update($data);

        return redirect()->route('masters.expense-types.index')->with('success', 'Expense type updated.');
    }

    public function destroy(PharmacyExpenseType $expense_type): RedirectResponse
    {
        $expense_type->delete();

        return redirect()->route('masters.expense-types.index')->with('success', 'Expense type deleted.');
    }
}
