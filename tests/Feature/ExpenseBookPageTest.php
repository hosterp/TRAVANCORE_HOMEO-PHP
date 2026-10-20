<?php

namespace Tests\Feature;

use App\Models\PharmacyExpenseBook;
use App\Models\PharmacyExpenseType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExpenseBookPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_expense_book_list_and_form_match_odoo_layout(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $type = PharmacyExpenseType::query()->create([
            'name' => 'Office Rent '.uniqid(),
            'active' => true,
        ]);

        $index = $this->get(route('expense-books.index'));
        $index->assertOk();
        $index->assertSee('Expense Book');
        $index->assertSee('New');
        $index->assertSee('Color & Status Reference');
        $index->assertSee('Reference');
        $index->assertSee('Credited');

        $create = $this->get(route('expense-books.create'));
        $create->assertRedirect();
        $book = PharmacyExpenseBook::query()->latest('id')->first();
        $this->assertNotNull($book);
        $create->assertRedirect(route('expense-books.edit', $book));

        $edit = $this->get(route('expense-books.edit', $book));
        $edit->assertOk();
        $edit->assertSee('Balanced');
        $edit->assertSee('Unbalanced');
        $edit->assertSee('Expense Type');
        $edit->assertSee('Narration');
        $edit->assertSee('Debit');
        $edit->assertSee('Credit');
        $edit->assertSee('Add a line');
        $edit->assertSee($type->name);

        $save = $this->put(route('expense-books.update', $book), [
            'expense_date' => now()->toDateString(),
            'period' => '2026-08',
            'status' => 'balanced',
            'lines' => [
                [
                    'pharmacy_expense_type_id' => $type->id,
                    'narration' => 'August rent',
                    'debit' => 1000,
                    'credit' => 1000,
                    'status' => '',
                ],
            ],
        ]);
        $save->assertRedirect(route('expense-books.edit', $book));

        $book->refresh();
        $this->assertSame('balanced', $book->status);
        $this->assertSame(1000.0, (float) $book->total);
        $this->assertSame(1000.0, (float) $book->credited);
        $this->assertSame(0.0, (float) $book->balance);
        $this->assertCount(1, $book->lines);
        $this->assertStringStartsWith('EXP/', $book->displayNumber());

        $this->get(route('reports.expense-book'))
            ->assertRedirect(route('expense-books.index'));
    }
}
