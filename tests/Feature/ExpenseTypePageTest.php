<?php

namespace Tests\Feature;

use App\Models\PharmacyExpenseType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExpenseTypePageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_expense_types_master_crud(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('masters.expense-types.index'))
            ->assertOk()
            ->assertSee('Expense Types');

        $name = 'Travel '.uniqid();
        $storedName = mb_strtoupper($name);
        $this->post(route('masters.expense-types.store'), [
            'name' => $name,
            'active' => '1',
        ])->assertRedirect(route('masters.expense-types.index'));

        $this->assertDatabaseHas('pharmacy_expense_types', [
            'name' => $storedName,
            'active' => true,
        ]);

        $type = PharmacyExpenseType::query()->where('name', $storedName)->firstOrFail();

        $this->get(route('masters.expense-types.edit', $type))
            ->assertOk()
            ->assertSee($storedName);

        $this->get(route('reports.expense-types'))
            ->assertRedirect(route('masters.expense-types.index'));
    }
}
