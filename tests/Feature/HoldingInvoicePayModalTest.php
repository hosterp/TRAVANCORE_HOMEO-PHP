<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\User;
use App\Services\Pharmacy\CustomerInvoiceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HoldingInvoicePayModalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_holding_edit_page_shows_pay_button_and_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $holding = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'total' => 300,
            'balance' => 300,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $response = $this->get(route('holding-invoices.edit', $holding));
        $response->assertOk();
        $response->assertSee('Pay (F12)');
        $response->assertSee('id="btn-pay-invoice"', false);
        $response->assertSee('name="open_pay"', false);
        $response->assertSee('Invoice Password Wizard');
        $response->assertSee(route('customer-invoices.pay', $holding), false);
        $response->assertSee('pharmacyPayFlow', false);
        $response->assertSee('handleF12', false);
    }

    public function test_holding_pay_button_save_redirect_opens_password_wizard(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Hold Pay Customer '.uniqid(),
        ]);

        $holding = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'total' => 300,
            'balance' => 300,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);

        $response = $this->put(route('holding-invoices.update', $holding), [
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'invoice_date' => now()->toDateString(),
            'discount_type' => 'percentage',
            'discount_rate' => 0,
            'discount_total' => 0,
            'open_pay' => '1',
            'lines' => [],
        ]);

        $response->assertRedirect(route('holding-invoices.edit', $holding));
        $response->assertSessionHas('open_pay', true);
        $response->assertSessionHas('status', 'Invoice saved.');

        $edit = $this->followRedirects($response);
        $edit->assertOk();
        $edit->assertSee('Invoice Password Wizard');
        $edit->assertSee('openPasswordWizard();', false);
    }

    public function test_paying_holding_invoice_assigns_regular_r_number(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $group = PharmacyGroup::query()->create(['name' => 'Hold Pay Group '.uniqid(), 'tax' => 5, 'type' => 'mrp']);
        $potency = PharmacyPotency::query()->create(['name' => 'Hold Pay Pot '.uniqid()]);
        $packing = PharmacyPacking::query()->create(['name' => 'Hold Pay Pack '.uniqid()]);
        $company = PharmacyCompany::query()->create(['name' => 'Hold Pay Co '.uniqid()]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Hold Pay Med '.uniqid(),
            'can_be_sold' => true,
            'pharmacy_group_id' => $group->id,
        ]);

        $holdingNumber = CustomerInvoice::nextHoldingInvoiceNumber();
        $expectedRegular = CustomerInvoice::nextRegularInvoiceNumber();

        $holding = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'invoice_number' => $holdingNumber,
            'sequence_name' => $holdingNumber,
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'holding',
            'status' => 'holding',
            'is_holding_invoice' => true,
            'holding_is_open' => true,
        ]);
        CustomerInvoiceLine::query()->create([
            'customer_invoice_id' => $holding->id,
            'medicine_id' => $medicine->id,
            'potency_id' => $potency->id,
            'company_id' => $company->id,
            'packing_id' => $packing->id,
            'group_id' => $group->id,
            'batch' => 'HPAY1',
            'qty' => 2,
            'mrp' => 50,
            'discount_percent' => 0,
            'tax_percent' => 5,
            'hsn' => '3004',
        ]);

        $holding = app(CustomerInvoiceService::class)->recalculate($holding->fresh('lines'));
        $amount = (float) $holding->total;

        $this->assertGreaterThan(0, $amount);
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', (string) $holding->invoice_number);

        $this->post(route('customer-invoices.pay', $holding), [
            'payment_amount' => $amount,
            'payment_mode' => 'cash',
            'cash_given' => $amount,
            'payment_date' => now()->toDateString(),
            'staff_password' => 'staff123',
        ])->assertRedirect(route('customer-invoices.create', ['print_paid' => $holding->id]));

        $holding->refresh();
        $this->assertFalse((bool) $holding->is_holding_invoice);
        $this->assertSame('paid', $holding->payment_state);
        $this->assertSame($expectedRegular, $holding->invoice_number);
        $this->assertMatchesRegularExpression('/^R\d{4,}$/', (string) $holding->invoice_number);
    }
}
