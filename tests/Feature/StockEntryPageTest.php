<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockEntryPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_stock_search_opens_stock_entry_page(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('stock.search'))
            ->assertRedirect(route('stock.entries.index'));

        $this->get(route('stock.search', ['expiry' => 'expiring_30']))
            ->assertRedirect(route('stock.entries.index', ['expiry' => 'expiring_30']));

        $wizard = $this->get(route('stock.entries.index', ['wizard' => 1]));
        $wizard->assertOk();
        $wizard->assertSee('Stock Search');
        $wizard->assertSee('Live batch inventory across racks');
        $wizard->assertSee('Expiring in 30 Days');
        $wizard->assertSee('Expiring in 210 Days');
        $wizard->assertSee('stock-entry-q', false);
        $wizard->assertSee('js-stock-pick-qty', false);
        $wizard->assertSee('js-stock-pick-add', false);
        $wizard->assertSee('pickAllEnteredQty', false);
        $wizard->assertSee('addEnteredQtyAndExit', false);
        $wizard->assertSee("e.key === ' '", false);
        $wizard->assertSee('pharmacy-stock-pick-batch', false);
        $wizard->assertSee('>Qty</th>', false);
        $wizard->assertSee('Add to invoice (Space)', false);

        $ajax = $this->getJson(route('stock.entries.index', ['wizard' => 1, 'ajax' => 1]));
        $ajax->assertOk();
        $this->assertStringContainsString('js-stock-pick-qty', (string) $ajax->json('html'));
        $this->assertStringContainsString('js-stock-pick-add', (string) $ajax->json('html'));

        $menu = $this->get(route('stock.entries.index'));
        $menu->assertOk();
        $menu->assertSee('stock-entry-page', false);
        $menu->assertSee('max-width: none', false);
        $menu->assertDontSee('stock-entry-qty-input', false);
        $menu->assertDontSee('js-stock-pick-add', false);

        $wizard->assertDontSee('>Edit</a>', false);
    }

    public function test_stock_search_keeps_typed_qty_across_search_rerenders(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        // Every search keystroke rebuilds the stock table, so picked quantities are
        // queued by entry_stock_id and re-applied, otherwise only the last product
        // of a multi-item pick reaches the invoice.
        $wizard = $this->get(route('stock.entries.index', ['wizard' => 1]));
        $wizard->assertOk();
        $wizard->assertSee('var pendingPicks = {};', false);
        $wizard->assertSee('rememberPick(inputRow);', false);
        $wizard->assertSee('restorePickQty();', false);
        $wizard->assertSee('queuedIds.forEach', false);
    }

    public function test_search_stock_wizard_filters_by_expiry_medicine_checkbox(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Wizard Expiry Med '.uniqid(),
            'can_be_purchased' => true,
            'can_be_sold' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 4,
            'item_qty' => 4,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'EXPIRED-BATCH',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->subDays(5)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 6,
            'item_qty' => 6,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'ACTIVE-BATCH',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(90)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $expired = $this->get(route('stock.entries.index', [
            'wizard' => 1,
            'expiry_medicine' => 1,
            'q' => $medicine->name,
        ]));
        $expired->assertOk();
        $expired->assertSee('EXPIRED-BATCH');
        $expired->assertDontSee('ACTIVE-BATCH');
        $expired->assertSee('name="expiry_medicine"', false);
        $expired->assertSee('value="1"', false);

        $active = $this->get(route('stock.entries.index', [
            'wizard' => 1,
            'expiry_medicine' => 0,
            'q' => $medicine->name,
        ]));
        $active->assertOk();
        $active->assertSee('ACTIVE-BATCH');
        $active->assertDontSee('EXPIRED-BATCH');
    }

    public function test_search_stock_wizard_hides_zero_available_qty_batches(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Wizard Qty Med '.uniqid(),
            'can_be_purchased' => true,
            'can_be_sold' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 0,
            'item_qty' => 0,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'ZERO-QTY-BATCH',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(30)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 5,
            'item_qty' => 5,
            'hold_qty' => 5,
            'mrp' => 10,
            'batch' => 'HELD-OUT-BATCH',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(30)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 8,
            'item_qty' => 8,
            'hold_qty' => 0,
            'mrp' => 10,
            'batch' => 'POSITIVE-QTY-BATCH',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(30)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $wizard = $this->get(route('stock.entries.index', ['wizard' => 1, 'q' => $medicine->name]));
        $wizard->assertOk();
        $wizard->assertSee('POSITIVE-QTY-BATCH');
        $wizard->assertDontSee('ZERO-QTY-BATCH');
        $wizard->assertDontSee('HELD-OUT-BATCH');

        $menu = $this->get(route('stock.entries.index', ['q' => $medicine->name]));
        $menu->assertOk();
        $menu->assertSee('POSITIVE-QTY-BATCH');
        $menu->assertSee('ZERO-QTY-BATCH');
        $menu->assertSee('HELD-OUT-BATCH');
    }

    public function test_stock_menu_page_lists_entry_stocks_with_expiry_legend(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Stock Entry Med '.uniqid(),
            'can_be_purchased' => true,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 12,
            'item_qty' => 12,
            'hold_qty' => 0,
            'mrp' => 25,
            'batch' => 'SE-BATCH',
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addDays(30)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $response = $this->get(route('stock.entries.index'));
        $response->assertOk();
        $response->assertSee('Stock Entry');
        $response->assertSee('Expiring medicine');
        $response->assertSee('Expiring in 30 Days');
        $response->assertSee('Expiring in 60 Days');
        $response->assertSee('Expiring in 150 Days');
        $response->assertSee('Expiring in 210 Days');
        $response->assertSee('stock-expiry-legend-toolbar', false);
        $response->assertSee('Safe Medicine');
        $response->assertSee($medicine->name);
        $response->assertSee('SE-BATCH');
        $response->assertSee('Edit');
        $response->assertSee(route('stock.entries.edit', $stock), false);
    }

    public function test_stock_entry_can_be_edited_and_saved(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $group = PharmacyGroup::query()->create([
            'name' => 'Edit Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Edit Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Edit Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Edit Co '.uniqid()]);
        $rack = PharmacyRack::query()->create(['name' => 'Edit Rack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Edit Stock Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
            'can_be_sold' => true,
        ]);

        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 5,
            'item_qty' => 5,
            'hold_qty' => 1,
            'mrp' => 20,
            'batch' => 'EDIT-OLD',
            'stock_date' => now()->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $this->get(route('stock.entries.edit', $stock))
            ->assertOk()
            ->assertSee('Edit Stock Entry')
            ->assertSee('Edit mode')
            ->assertSee('Edit Mode')
            ->assertSee($medicine->name)
            ->assertSee('EDIT-OLD');

        $response = $this->put(route('stock.entries.update', $stock), [
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'rack_id' => $rack->id,
            'stock_date' => now()->toDateString(),
            'item_qty' => 12,
            'stock' => 10,
            'mrp' => 55,
            'batch' => 'EDIT-NEW',
            'mfd_date' => '01/2026',
            'exp_date' => now()->addYear()->toDateString(),
            'hsn_code' => '3004',
            'gst_percent' => 5,
        ]);

        $response->assertRedirect(route('stock.entries.edit', $stock));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('entry_stocks', [
            'id' => $stock->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'packing_id' => $packing->id,
            'company_id' => $company->id,
            'group_id' => $group->id,
            'rack_id' => $rack->id,
            'batch' => 'EDIT-NEW',
            'stock' => 10,
            'item_qty' => 12,
            'mrp' => 55,
            'hsn_code' => '3004',
            'gst_percent' => 5,
        ]);
    }

    public function test_stock_entry_update_rejects_stock_below_hold_qty(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Hold Guard Med '.uniqid(),
            'can_be_purchased' => true,
        ]);
        $stock = EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 8,
            'item_qty' => 8,
            'hold_qty' => 3,
            'mrp' => 10,
            'batch' => 'HOLD-1',
            'line_uid' => (string) Str::uuid(),
        ]);

        $this->from(route('stock.entries.edit', $stock))
            ->put(route('stock.entries.update', $stock), [
                'medicine_id' => $medicine->id,
                'item_qty' => 8,
                'stock' => 2,
                'mrp' => 10,
                'batch' => 'HOLD-1',
            ])
            ->assertRedirect(route('stock.entries.edit', $stock))
            ->assertSessionHasErrors('stock');

        $this->assertSame(8.0, (float) $stock->fresh()->stock);
    }

    public function test_saving_supplier_invoice_creates_stock_entry_rows(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Stock Supplier '.uniqid()])->id;

        $group = PharmacyGroup::query()->create([
            'name' => 'Stock Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Stock Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Stock Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Stock Co '.uniqid()]);
        $rack = PharmacyRack::query()->create(['name' => 'Stock Rack '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Saved Bill Med '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $lineUid = (string) Str::uuid();

        $response = $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplierId,
            'supplier_invoice_no' => 'STOCK-SAVE-1',
            'invoice_date' => now()->toDateString(),
            'lines' => [
                [
                    'line_uid' => $lineUid,
                    'medicine_id' => $medicine->id,
                    'potency_id' => $potency->id,
                    'company_id' => $company->id,
                    'packing_id' => $packing->id,
                    'group_id' => $group->id,
                    'rack_id' => $rack->id,
                    'batch' => 'SAVE-1',
                    'mrp' => 100,
                    'received_qty' => 8,
                    'ordered_qty' => 8,
                    'free_qty' => 0,
                    'discount_percent' => 0,
                    'tax_percent' => 5,
                    'hsn' => '3004',
                    'exp' => now()->addYear()->toDateString(),
                ],
            ],
        ]);

        $response->assertRedirect(route('supplier-invoices.edit', $invoice));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('entry_stocks', [
            'line_uid' => $lineUid,
            'medicine_id' => $medicine->id,
            'batch' => 'SAVE-1',
            'stock' => 8,
            'item_qty' => 8,
        ]);

        $page = $this->get(route('stock.entries.index', ['q' => $medicine->name]));
        $page->assertOk();
        $page->assertSee($medicine->name);
        $page->assertSee('SAVE-1');
    }

    public function test_stock_entry_filters_letter_by_letter_via_ajax(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $alpha = PharmacyMedicine::query()->create([
            'name' => 'Arnica Live Filter '.uniqid(),
            'can_be_purchased' => true,
        ]);
        $beta = PharmacyMedicine::query()->create([
            'name' => 'Belladonna Live Filter '.uniqid(),
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $alpha->id,
            'stock' => 5,
            'item_qty' => 5,
            'batch' => 'A-LIVE',
            'line_uid' => (string) Str::uuid(),
        ]);
        EntryStock::query()->create([
            'medicine_id' => $beta->id,
            'stock' => 3,
            'item_qty' => 3,
            'batch' => 'B-LIVE',
            'line_uid' => (string) Str::uuid(),
        ]);

        $page = $this->get(route('stock.entries.index'));
        $page->assertOk();
        $page->assertSee('stock-entry-q', false);
        $page->assertSee('Type letter by letter', false);
        $page->assertSee('fetchFiltered', false);

        $letter = $this->getJson(route('stock.entries.index', ['q' => 'A', 'ajax' => 1]));
        $letter->assertOk();
        $letter->assertJsonPath('q', 'A');
        $this->assertStringContainsString($alpha->name, $letter->json('html'));
        $this->assertStringNotContainsString($beta->name, $letter->json('html'));

        $typed = $this->getJson(route('stock.entries.index', ['q' => 'Arn', 'ajax' => 1]));
        $typed->assertOk();
        $this->assertStringContainsString($alpha->name, $typed->json('html'));
        $this->assertStringNotContainsString($beta->name, $typed->json('html'));

        // Case must not matter: lowercase query still finds "Arnica…".
        $lower = $this->getJson(route('stock.entries.index', ['q' => 'arn', 'ajax' => 1]));
        $lower->assertOk();
        $this->assertStringContainsString($alpha->name, $lower->json('html'));

        $upper = $this->getJson(route('stock.entries.index', ['q' => 'ARN', 'ajax' => 1]));
        $upper->assertOk();
        $this->assertStringContainsString($alpha->name, $upper->json('html'));
    }

    public function test_blank_or_productless_supplier_lines_are_not_saved_to_stock(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Blank Line Supplier '.uniqid()])->id;

        $group = PharmacyGroup::query()->create([
            'name' => 'Blank Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Blank Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Blank Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Blank Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Real Product '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $before = EntryStock::query()->count();

        $this->put(route('supplier-invoices.update', $invoice), [
            'pharmacy_supplier_id' => $supplierId,
            'supplier_invoice_no' => 'STOCK-BLANK-1',
            'invoice_date' => now()->toDateString(),
            'lines' => [
                [
                    // blank row — must be ignored
                    'medicine_id' => '',
                    'mrp' => '',
                    'received_qty' => '',
                ],
                [
                    'line_uid' => (string) Str::uuid(),
                    'medicine_id' => $medicine->id,
                    'potency_id' => $potency->id,
                    'company_id' => $company->id,
                    'packing_id' => $packing->id,
                    'group_id' => $group->id,
                    'batch' => 'KEEP-1',
                    'mrp' => 40,
                    'received_qty' => 3,
                    'tax_percent' => 5,
                ],
            ],
        ])->assertRedirect(route('supplier-invoices.edit', $invoice));

        $invoice->refresh()->load('lines');
        $this->assertCount(1, $invoice->lines);
        $this->assertSame($medicine->id, (int) $invoice->lines->first()->medicine_id);
        $this->assertSame($before + 1, EntryStock::query()->count());
        $this->assertDatabaseHas('entry_stocks', [
            'medicine_id' => $medicine->id,
            'batch' => 'KEEP-1',
            'stock' => 3,
        ]);
    }

    public function test_supplier_line_with_qty_but_no_product_keeps_existing_lines(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $supplierId = PharmacySupplier::query()->value('id')
            ?? PharmacySupplier::query()->create(['name' => 'Keep Line Supplier '.uniqid()])->id;

        $group = PharmacyGroup::query()->create([
            'name' => 'Keep Group '.uniqid(),
            'tax' => 5,
            'type' => 'mrp',
        ]);
        $potency = PharmacyPotency::query()->create(['name' => 'Keep Potency '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Keep Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Keep Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Keep Product '.uniqid(),
            'pharmacy_group_id' => $group->id,
            'can_be_purchased' => true,
        ]);

        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplierId,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);
        $invoice->lines()->create([
            'line_uid' => (string) Str::uuid(),
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'batch' => 'KEEP-EXISTING',
            'mrp' => 100,
            'received_qty' => 10,
            'qty' => 10,
            'u_price' => 100,
            'tax_percent' => 5,
        ]);

        $this->from(route('supplier-invoices.edit', $invoice))
            ->put(route('supplier-invoices.update', $invoice), [
                'pharmacy_supplier_id' => $supplierId,
                'supplier_invoice_no' => 'STOCK-KEEP-1',
                'invoice_date' => now()->toDateString(),
                'lines' => [[
                    'medicine_id' => '',
                    'potency_id' => '',
                    'company_id' => '',
                    'packing_id' => '',
                    'group_id' => '',
                    'mrp' => 100,
                    'received_qty' => 10,
                    'u_price' => 100,
                    'tax_percent' => 5,
                ]],
            ])
            ->assertRedirect(route('supplier-invoices.edit', $invoice))
            ->assertSessionHasErrors();

        $invoice->refresh()->load('lines');
        $this->assertCount(1, $invoice->lines);
        $this->assertSame($medicine->id, (int) $invoice->lines->first()->medicine_id);
        $this->assertSame(10.0, (float) $invoice->lines->first()->received_qty);
    }
}
