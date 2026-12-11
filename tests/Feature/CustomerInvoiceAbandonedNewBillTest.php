<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * create() writes a draft row so the New bill page has an id for Pay, Verify,
 * Hold, Print, Cancel, Discard and F12. A bill that is left behind (browser
 * Back to the list, or another New bill) must not stay on record, and the
 * number it took must be reused.
 */
class CustomerInvoiceAbandonedNewBillTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(): User
    {
        $user = User::factory()->create(['office_key' => 'main']);
        $this->actingAs($user);

        return $user;
    }

    private function makeStock(float $qty = 10, float $mrp = 100): EntryStock
    {
        $suffix = substr((string) uniqid(), -6);

        $potency = PharmacyPotency::query()->create(['name' => 'SHELL POT '.$suffix]);
        $company = PharmacyCompany::query()->create(['name' => 'SHELL CO '.$suffix]);
        $packing = PharmacyPacking::query()->create(['name' => 'SHELL PACK '.$suffix]);
        $group = PharmacyGroup::query()->create([
            'name' => 'SHELL GRP '.$suffix,
            'hsn' => '3004',
            'type' => 'rate',
            'tax' => 12,
        ]);

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'SHELL MED '.$suffix,
            'pharmacy_group_id' => $group->id,
        ]);

        return EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'stock' => $qty,
            'hold_qty' => 0,
            'mrp' => $mrp,
            'unit_price' => $mrp,
            'batch' => 'B-SHELL',
            'exp_date' => now()->addYear()->toDateString(),
            'gst_percent' => 0,
            'item_qty' => 1,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function billPayload(EntryStock $stock, float $qty = 2): array
    {
        return [
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'lines' => [
                [
                    'entry_stock_id' => $stock->id,
                    'medicine_id' => $stock->medicine_id,
                    'potency_id' => $stock->potency_id,
                    'company_id' => $stock->company_id,
                    'packing_id' => $stock->packing_id,
                    'group_id' => $stock->group_id,
                    'rack_id' => $stock->rack_id,
                    'batch' => $stock->batch,
                    'qty' => $qty,
                    'mrp' => 100,
                    'tax_percent' => 0,
                    'discount_percent' => 0,
                ],
            ],
        ];
    }

    public function test_new_bill_page_keeps_its_action_buttons(): void
    {
        $this->signIn();

        $this->get(route('customer-invoices.create'))
            ->assertRedirect(route('customer-invoices.edit', CustomerInvoice::query()->firstOrFail()));

        $this->followingRedirects()
            ->get(route('customer-invoices.create'))
            ->assertOk()
            ->assertSee('id="btn-pay-invoice"', false)
            ->assertSee('id="btn-credit-pay"', false)
            ->assertSee('id="btn-save-invoice"', false)
            ->assertSee('id="btn-cancel-invoice"', false)
            ->assertSee('js-open-hold-wizard', false)
            ->assertSee('js-open-verify-wizard', false)
            ->assertSee('id="btn-print-invoice"', false)
            ->assertSee('discard-changes-form', false);
    }

    public function test_returning_to_the_list_removes_the_untouched_new_bill(): void
    {
        $this->signIn();

        $this->get(route('customer-invoices.create'))->assertRedirect();
        $this->assertSame(1, CustomerInvoice::query()->count());

        // Browser Back lands on the list: the blank bill is thrown away.
        $this->get(route('customer-invoices.index'))->assertOk();

        $this->assertSame(0, CustomerInvoice::query()->count());
    }

    public function test_opening_another_new_bill_keeps_only_the_latest_one(): void
    {
        $this->signIn();

        $this->get(route('customer-invoices.create'))->assertRedirect();
        $this->get(route('customer-invoices.create'))->assertRedirect();

        $this->assertSame(1, CustomerInvoice::query()->count());
    }

    public function test_abandoned_new_bill_does_not_consume_a_number(): void
    {
        $this->signIn();
        $stock = $this->makeStock(10);

        $this->get(route('customer-invoices.create'))->assertRedirect();
        $this->get(route('customer-invoices.index'))->assertOk();

        $this->post(route('customer-invoices.store'), $this->billPayload($stock, 1));

        $this->assertSame('R0001', CustomerInvoice::query()->firstOrFail()->invoice_number);
    }

    public function test_saved_bill_is_kept_when_the_list_opens(): void
    {
        $this->signIn();
        $stock = $this->makeStock(10);

        $this->post(route('customer-invoices.store'), $this->billPayload($stock, 1))->assertRedirect();
        $invoice = CustomerInvoice::query()->firstOrFail();

        $this->get(route('customer-invoices.index'))->assertOk();

        $this->assertSame(1, CustomerInvoice::query()->count());
        $this->assertNotNull($invoice->fresh()?->saved_at);
    }

    public function test_new_bill_with_copied_lines_is_not_thrown_away(): void
    {
        $this->signIn();

        $this->get(route('customer-invoices.create'))->assertRedirect();
        $invoice = CustomerInvoice::query()->firstOrFail();

        $invoice->lines()->create([
            'qty' => 1,
            'mrp' => 100,
            'tax_percent' => 0,
            'discount_percent' => 0,
        ]);

        $this->get(route('customer-invoices.index'))->assertOk();

        $this->assertNotNull($invoice->fresh());
    }
}
