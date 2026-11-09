<?php

namespace Tests\Feature;

use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Support\PharmacyMasterOptions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SupplierInvoiceStateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_supplier_invoice_form_hides_state_and_statewise_number(): void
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
        $response->assertDontSee('name="supplier_state"', false);
        $response->assertDontSee('id="invoice-supplier-state"', false);
        $response->assertDontSee('Statewise Number', false);
        $response->assertDontSee('Includes GST statewise number', false);
        $response->assertDontSee('data-state-code', false);
        $response->assertDontSee('id="invoice-state-code"', false);
        $response->assertSee('Address');
        $response->assertSee('name="address"', false);
    }
}
