<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class StockEntryMenuNavTest extends TestCase
{
    public function test_stock_entry_menu_lists_odoo_submenu_items(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Stock Entry ▾', false);
        $home->assertSee('>Stock</a>', false);
        $home->assertSee('Rack Stock Details');
        $home->assertSee('Rack Stock Transfer');
        $home->assertSee('Stock In');
        $home->assertSee('Medicine Stock Details');
        $home->assertSee('Medicine Location Transfer');
        $home->assertSee('Purchase &amp; Sales Details', false);
        $home->assertSee('Create Order');
        $home->assertSee('Stock Search');
        $home->assertSee(route('stock.entries.index'), false);
        $home->assertSee(route('stock.rack-details'), false);
        $home->assertSee(route('stock.transfers.index'), false);
        $home->assertSee(route('stock.stock-ins.index'), false);
        $home->assertSee(route('stock.medicine-details'), false);
        $home->assertSee(route('stock.transfers.create'), false);
        $home->assertSee(route('stock.purchase-sales'), false);
        $home->assertSee(route('stock.create-order'), false);
        $home->assertSee(route('stock.search'), false);
    }

    public function test_stock_entry_menu_aliases_redirect_to_existing_pages(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('stock.rack-details'))
            ->assertOk()
            ->assertSee('Rack Stock Details');
        $this->get(route('stock.medicine-details'))
            ->assertOk()
            ->assertSee('Medicine Stock Details');
        $this->get(route('stock.stock-in'))
            ->assertRedirect('/stock/stock-ins');
        $this->get(route('stock.stock-ins.index'))
            ->assertOk()
            ->assertSee('Stock In');
        $this->get(route('stock.purchase-sales'))
            ->assertOk()
            ->assertSee('Purchase &amp; Sales Details', false);
        $this->get(route('stock.create-order'))
            ->assertRedirect('/purchase-orders/create');
    }
}
