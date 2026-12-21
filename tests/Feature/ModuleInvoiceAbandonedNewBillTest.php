<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The New page of every bill module writes a draft row so the form has an id
 * for its buttons. A bill left behind with the browser Back button must not
 * stay on record, and it must not consume the next number.
 */
class ModuleInvoiceAbandonedNewBillTest extends TestCase
{
    use DatabaseTransactions;

    private function signIn(): User
    {
        $user = User::factory()->create(['office_key' => 'main']);
        $this->actingAs($user);

        return $user;
    }

    /**
     * @return array<int, array{0: string}>
     */
    public static function moduleProvider(): array
    {
        return [
            ['b2b-invoices'],
            ['holding-invoices'],
            ['packing-slips'],
            ['quotations'],
            ['credit-notes'],
            ['debit-notes'],
        ];
    }

    #[DataProvider('moduleProvider')]
    public function test_returning_to_the_module_list_removes_the_untouched_new_invoice(string $route): void
    {
        $this->signIn();

        $this->get(route($route.'.create'))->assertRedirect();
        $shell = CustomerInvoice::query()->latest('id')->firstOrFail();

        // The Back button and the menu open the module list.
        $this->get(route($route.'.index'))->assertOk();

        $this->assertDatabaseMissing('customer_invoices', ['id' => $shell->id]);
    }

    #[DataProvider('moduleProvider')]
    public function test_opening_another_new_module_invoice_keeps_only_the_latest_one(string $route): void
    {
        $user = $this->signIn();

        $this->get(route($route.'.create'))->assertRedirect();
        $first = CustomerInvoice::query()->latest('id')->firstOrFail();

        $this->get(route($route.'.create'))->assertRedirect();

        $this->assertDatabaseMissing('customer_invoices', ['id' => $first->id]);
        $this->assertSame(1, CustomerInvoice::query()->where('billed_by', $user->id)->count());
    }

    public function test_module_cleanup_leaves_other_modules_alone(): void
    {
        $this->signIn();

        $this->get(route('b2b-invoices.create'))->assertRedirect();
        $b2b = CustomerInvoice::query()->latest('id')->firstOrFail();

        $this->get(route('customer-invoices.index'))->assertOk();

        $this->assertDatabaseHas('customer_invoices', ['id' => $b2b->id]);
    }
}
