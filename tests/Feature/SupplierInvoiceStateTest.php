<?php

namespace Tests\Feature;

use App\Models\PharmacyCompany;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Support\IndianStates;
use App\Support\PharmacyMasterOptions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SupplierInvoiceStateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_supplier_invoice_form_shows_state_with_statewise_number(): void
    {
        PharmacyMasterOptions::forgetAll();

        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'STATE FORM SUPPLIER '.uniqid(),
            'state' => 'Kerala-32',
            'address' => 'Kochi',
            'is_b2c' => true,
            'is_b2b' => false,
            'is_interstate' => false,
        ]);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
            'pharmacy_supplier_id' => $supplier->id,
        ]);

        $response = $this->get(route('supplier-invoices.edit', $invoice));
        $response->assertOk();
        $response->assertSee('name="supplier_state"', false);
        $response->assertSee('id="invoice-supplier-state"', false);
        $response->assertSee('Statewise Number');
        $response->assertSee('Kerala-32');
        $response->assertSee('Tamil Nadu-33');
        $response->assertSee('data-state-code', false);
        $response->assertSee('Includes GST statewise number', false);
        $response->assertSee('data-state="Kerala-32"', false);
    }

    public function test_supplier_invoice_saves_supplier_state_with_gst_code(): void
    {
        PharmacyMasterOptions::forgetAll();

        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'STATE SUPPLIER '.uniqid(),
            'state' => 'Kerala-32',
            'is_b2c' => true,
            'is_b2b' => false,
            'is_interstate' => false,
        ]);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->from(route('supplier-invoices.edit', $invoice))
            ->put(route('supplier-invoices.update', $invoice), [
                'pharmacy_supplier_id' => $supplier->id,
                'supplier_invoice_no' => 'SI-STATE-'.uniqid(),
                'invoice_date' => now()->toDateString(),
                'delivery_date' => now()->toDateString(),
                'supplier_state' => 'Kerala-32',
                'address' => 'Kochi',
                'bill_discount' => 0,
                'lines' => [
                    0 => array_merge($this->completeLineMasters(), [
                        'mrp' => 100,
                        'received_qty' => 1,
                        'ordered_qty' => 1,
                        'free_qty' => 0,
                        'discount_percent' => 0,
                        'tax_percent' => 5,
                        'u_price' => 100,
                    ]),
                ],
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $invoice->refresh();
        $this->assertSame('Kerala-32', $invoice->supplier_state);
        $this->assertSame('32', IndianStates::codeFrom($invoice->supplier_state));
    }

    public function test_supplier_invoice_normalizes_plain_state_name_to_coded_value(): void
    {
        PharmacyMasterOptions::forgetAll();

        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create([
                'email' => 'admin@homeo.local',
                'password' => Hash::make('password'),
            ]);

        $supplier = PharmacySupplier::query()->create([
            'name' => 'LEGACY STATE SUPPLIER '.uniqid(),
            'state' => 'Kerala',
            'is_b2c' => true,
            'is_b2b' => false,
            'is_interstate' => false,
        ]);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
        ]);

        $response = $this->from(route('supplier-invoices.edit', $invoice))
            ->put(route('supplier-invoices.update', $invoice), [
                'pharmacy_supplier_id' => $supplier->id,
                'supplier_invoice_no' => 'SI-LEGACY-'.uniqid(),
                'invoice_date' => now()->toDateString(),
                'delivery_date' => now()->toDateString(),
                'supplier_state' => 'Kerala',
                'bill_discount' => 0,
                'lines' => [
                    0 => array_merge($this->completeLineMasters(), [
                        'mrp' => 50,
                        'received_qty' => 1,
                        'ordered_qty' => 1,
                        'free_qty' => 0,
                        'discount_percent' => 0,
                        'tax_percent' => 5,
                        'u_price' => 50,
                    ]),
                ],
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertSame('Kerala-32', $invoice->fresh()->supplier_state);
    }

    /**
     * @return array{medicine_id:int,potency_id:int,company_id:int,packing_id:int,group_id:int}
     */
    private function completeLineMasters(): array
    {
        return [
            'medicine_id' => PharmacyMedicine::query()->value('id')
                ?? PharmacyMedicine::query()->create([
                    'name' => 'SI State Med '.uniqid(),
                    'is_available' => true,
                    'can_be_sold' => true,
                    'can_be_purchased' => true,
                ])->id,
            'potency_id' => PharmacyPotency::query()->value('id')
                ?? PharmacyPotency::query()->create(['name' => 'SI State Pot '.uniqid()])->id,
            'company_id' => PharmacyCompany::query()->value('id')
                ?? PharmacyCompany::query()->create(['name' => 'SI State Co '.uniqid()])->id,
            'packing_id' => PharmacyPacking::query()->value('id')
                ?? PharmacyPacking::query()->create(['name' => 'SI State Pack '.uniqid()])->id,
            'group_id' => PharmacyGroup::query()->value('id')
                ?? PharmacyGroup::query()->create([
                    'name' => 'SI State Group '.uniqid(),
                    'tax' => 5,
                    'type' => 'medicine',
                ])->id,
        ];
    }
}
