<?php

namespace Tests\Feature\Pharmacy;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacyStockTransfer;
use App\Services\Pharmacy\CustomerInvoiceService;
use App\Services\Pharmacy\GstCalculator;
use App\Services\Pharmacy\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockInvoiceFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(): array
    {
        $group = PharmacyGroup::query()->create([
            'name' => 'G12', 'hsn' => '3004', 'type' => 'rate', 'tax' => 12,
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Test Med',
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
            'pharmacy_group_id' => $group->id,
        ]);
        $potency = PharmacyPotency::query()->create(['name' => '30C']);
        $packing = PharmacyPacking::query()->create(['name' => '30ml']);
        $company = PharmacyCompany::query()->create(['name' => 'Co']);
        $rackA = PharmacyRack::query()->create(['name' => 'RA']);
        $rackB = PharmacyRack::query()->create(['name' => 'RB']);

        return compact('group', 'medicine', 'potency', 'packing', 'company', 'rackA', 'rackB');
    }

    public function test_gst_minus_is_tax_inclusive(): void
    {
        $calc = app(GstCalculator::class)->lineAmounts(1000, 1, 5, 'minus');

        $this->assertEqualsWithDelta(952.38, $calc['base'], 0.01);
        $this->assertEqualsWithDelta(47.62, $calc['tax'], 0.01);
        $this->assertEqualsWithDelta(1000.0, $calc['total'], 0.01);
    }

    public function test_gst_plus_is_tax_exclusive(): void
    {
        $calc = app(GstCalculator::class)->lineAmounts(1000, 1, 5, 'plus');

        $this->assertEqualsWithDelta(1000.0, $calc['base'], 0.01);
        $this->assertEqualsWithDelta(50.0, $calc['tax'], 0.01);
        $this->assertEqualsWithDelta(1050.0, $calc['total'], 0.01);
    }

    public function test_credit_limit_blocks_invoice(): void
    {
        $this->seedCatalog();
        $customer = PharmacyCustomer::query()->create([
            'name' => 'Credit Cust',
            'is_credit_customer' => true,
            'credit_limit' => 100,
            'credit_limit_amount' => 100,
            'credit_remaining_amount' => 100,
            'credit_used_amount' => 0,
        ]);

        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'plus',
            'state' => 'draft',
            'total' => 500,
            'subtotal' => 500,
        ]);

        try {
            app(CustomerInvoiceService::class)->assertCreditLimit($invoice);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString(
                'Credit Limit Exceeded',
                collect($e->errors())->flatten()->implode(' ')
            );
        }
    }

    public function test_stock_transfer_moves_qty_between_racks(): void
    {
        $catalog = $this->seedCatalog();
        $source = EntryStock::query()->create([
            'medicine_id' => $catalog['medicine']->id,
            'potency_id' => $catalog['potency']->id,
            'packing_id' => $catalog['packing']->id,
            'company_id' => $catalog['company']->id,
            'group_id' => $catalog['group']->id,
            'rack_id' => $catalog['rackA']->id,
            'stock' => 40,
            'hold_qty' => 0,
            'batch' => 'BATCH-701',
            'mrp' => 100,
            'gst_percent' => 5,
            'stock_date' => now()->toDateString(),
        ]);

        $transfer = PharmacyStockTransfer::query()->create([
            'name' => 'TR/TEST',
            'date' => now()->toDateString(),
            'from_rack_id' => $catalog['rackA']->id,
            'to_rack_id' => $catalog['rackB']->id,
            'state' => 'draft',
        ]);
        $transfer->lines()->create([
            'entry_stock_id' => $source->id,
            'quantity' => 40,
            'transfer_qty' => 15,
        ]);

        app(StockService::class)->confirmTransfer($transfer->fresh('lines'));

        $this->assertSame('done', $transfer->fresh()->state);
        $this->assertEqualsWithDelta(25.0, $source->fresh()->stock, 0.01);
        $dest = EntryStock::query()
            ->where('rack_id', $catalog['rackB']->id)
            ->where('batch', 'BATCH-701')
            ->first();
        $this->assertNotNull($dest);
        $this->assertEqualsWithDelta(15.0, $dest->stock, 0.01);
    }
}
