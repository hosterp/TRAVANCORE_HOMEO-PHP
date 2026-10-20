<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyExpenseBook;
use App\Models\PharmacyExpenseType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExpenseBookController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));

        $query = PharmacyExpenseBook::query()
            ->with('createdByUser')
            ->when($q !== '', function ($builder) use ($q): void {
                $like = '%'.$q.'%';
                $builder->where(function ($inner) use ($like, $q): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('period', 'like', $like)
                        ->orWhere('status', 'like', $like);
                    if (ctype_digit($q)) {
                        $inner->orWhere('id', (int) $q);
                    }
                });
            })
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        $books = $query->paginate(25)->withQueryString();

        return view('pharmacy.expense-books.index', [
            'books' => $books,
            'q' => $q,
            'status' => $status,
            'sumTotal' => (float) $books->getCollection()->sum('total'),
            'sumCredited' => (float) $books->getCollection()->sum('credited'),
            'sumBalance' => (float) $books->getCollection()->sum('balance'),
        ]);
    }

    public function create(): RedirectResponse
    {
        $book = PharmacyExpenseBook::query()->create([
            'expense_date' => now()->toDateString(),
            'status' => 'draft',
            'created_by' => auth()->id(),
        ]);
        $book->update([
            'name' => 'EXP/'.str_pad((string) $book->id, 4, '0', STR_PAD_LEFT),
        ]);

        return redirect()->route('expense-books.edit', $book);
    }

    public function edit(PharmacyExpenseBook $expense_book): View
    {
        $expense_book->load(['lines.expenseType', 'createdByUser']);

        return view('pharmacy.expense-books.form', [
            'book' => $expense_book,
            'expenseTypes' => PharmacyExpenseType::query()
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'nav' => $this->navFor($expense_book),
        ]);
    }

    public function update(Request $request, PharmacyExpenseBook $expense_book): RedirectResponse
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'period' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:draft,balanced,unbalanced'],
            'lines' => ['nullable', 'array'],
            'lines.*.pharmacy_expense_type_id' => ['nullable', 'exists:pharmacy_expense_types,id'],
            'lines.*.narration' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.status' => ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($expense_book, $data): void {
            $expense_book->lines()->delete();

            $totalDebit = 0.0;
            $totalCredit = 0.0;
            $sort = 0;

            foreach ($data['lines'] ?? [] as $line) {
                $debit = round((float) ($line['debit'] ?? 0), 2);
                $credit = round((float) ($line['credit'] ?? 0), 2);
                $typeId = $line['pharmacy_expense_type_id'] ?? null;
                $narration = trim((string) ($line['narration'] ?? ''));

                if (! $typeId && $narration === '' && $debit <= 0 && $credit <= 0) {
                    continue;
                }

                $lineBalance = round($debit - $credit, 2);
                $totalDebit += $debit;
                $totalCredit += $credit;

                $expense_book->lines()->create([
                    'pharmacy_expense_type_id' => $typeId,
                    'narration' => $narration !== '' ? $narration : null,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $lineBalance,
                    'status' => $line['status'] ?? null,
                    'sort_order' => $sort++,
                ]);
            }

            $status = $data['status'];
            if ($status === 'draft' && ($totalDebit > 0 || $totalCredit > 0)) {
                $status = abs($totalDebit - $totalCredit) < 0.005 ? 'balanced' : 'unbalanced';
            }

            $expense_book->update([
                'expense_date' => $data['expense_date'],
                'period' => $data['period'] ?? null,
                'status' => $status,
                'total' => round($totalDebit, 2),
                'credited' => round($totalCredit, 2),
                'balance' => round($totalDebit - $totalCredit, 2),
                'name' => $expense_book->name ?: ('EXP/'.str_pad((string) $expense_book->id, 4, '0', STR_PAD_LEFT)),
            ]);
        });

        return redirect()
            ->route('expense-books.edit', $expense_book)
            ->with('status', 'Expense book saved.');
    }

    public function destroy(PharmacyExpenseBook $expense_book): RedirectResponse
    {
        $expense_book->delete();

        return redirect()
            ->route('expense-books.index')
            ->with('status', 'Expense book deleted.');
    }

    /**
     * @return array{prev: ?int, next: ?int, position: ?int, total: int}
     */
    protected function navFor(PharmacyExpenseBook $book): array
    {
        $orderedIds = PharmacyExpenseBook::query()
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->pluck('id')
            ->all();
        $index = array_search($book->id, $orderedIds, true);

        return [
            'prev' => ($index !== false && $index > 0) ? $orderedIds[$index - 1] : null,
            'next' => ($index !== false && $index < count($orderedIds) - 1) ? $orderedIds[$index + 1] : null,
            'position' => $index === false ? null : $index + 1,
            'total' => count($orderedIds),
        ];
    }
}
