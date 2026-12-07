<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvoiceNumberTest extends TestCase
{
    use DatabaseTransactions;

    public function test_regular_invoice_number_uses_r0000_format(): void
    {
        $this->assertSame('R0034', CustomerInvoice::formatRegularNumber(34));
        $this->assertSame('R0001', CustomerInvoice::formatRegularNumber(1));
        $this->assertSame('R0125', CustomerInvoice::formatRegularNumber(125));
        $this->assertSame('A007', CustomerInvoice::formatB2bNumber(7));
        $this->assertSame('A001', CustomerInvoice::formatB2bNumber(1));
    }

    public function test_creating_customer_invoice_assigns_next_r_number_not_db_id(): void
    {
        $before = CustomerInvoice::nextRegularInvoiceNumber();

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
            'is_b2b_invoice' => false,
        ]);

        $this->assertSame($before, $invoice->fresh()->invoice_number);
        $this->assertSame($before, $invoice->fresh()->displayNumber());
        $this->assertMatchesRegularExpression('/^R\d{4,}$/', $invoice->fresh()->invoice_number);
    }

    public function test_regular_numbers_stay_contiguous_when_other_document_types_exist(): void
    {
        $first = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => false,
        ]);

        CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_holding_invoice' => true,
            'sequence_name' => 'HOLD/TEST',
        ]);

        CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => true,
        ]);

        $second = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => false,
        ]);

        preg_match('/^R(\d+)$/', (string) $first->fresh()->invoice_number, $firstMatch);
        preg_match('/^R(\d+)$/', (string) $second->fresh()->invoice_number, $secondMatch);

        $this->assertNotEmpty($firstMatch);
        $this->assertNotEmpty($secondMatch);
        $this->assertSame(((int) $firstMatch[1]) + 1, (int) $secondMatch[1]);
        $this->assertMatchesRegularExpression('/^A\d{3,}$/', CustomerInvoice::query()->where('is_b2b_invoice', true)->latest('id')->value('invoice_number'));
    }

    public function test_new_bill_create_generates_invoice_number_immediately(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $expected = CustomerInvoice::nextRegularInvoiceNumber();

        $response = $this->get(route('customer-invoices.create'));
        $invoice = $this->invoiceFromCreateRedirect($response);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $this->assertSame($expected, $invoice->invoice_number);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee($expected)
            ->assertDontSee('>NEW</span>', false);
    }

    public function test_new_bill_always_creates_next_invoice_not_old_empty_draft(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $oldEmpty = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'total' => 0,
            'billed_by' => $user->id,
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $beforeMaxId = (int) CustomerInvoice::query()->max('id');
        $expected = CustomerInvoice::nextRegularInvoiceNumber();

        $response = $this->get(route('customer-invoices.create'));
        $invoice = $this->invoiceFromCreateRedirect($response);

        $response->assertRedirect(route('customer-invoices.edit', $invoice));
        $this->assertNotSame((int) $oldEmpty->id, (int) $invoice->id);
        $this->assertGreaterThan($beforeMaxId, (int) $invoice->id);
        $this->assertSame($expected, $invoice->invoice_number);
    }

    public function test_customer_invoice_index_orders_by_number_desc(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Seq Customer '.uniqid(),
            'is_b2b' => false,
        ]);

        $older = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'is_b2b_invoice' => false,
        ]);
        $newer = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'posted',
            'status' => 'posted',
            'is_b2b_invoice' => false,
        ]);

        $html = $this->get(route('customer-invoices.index'))->assertOk()->getContent();
        $posNewer = strpos($html, $newer->fresh()->invoice_number);
        $posOlder = strpos($html, $older->fresh()->invoice_number);

        $this->assertNotFalse($posNewer);
        $this->assertNotFalse($posOlder);
        $this->assertLessThan($posOlder, $posNewer);
    }

    public function test_moving_customer_invoice_to_holding_keeps_customer_bill_and_numbers_holding_bill(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);
        $user->forceFill(['staff_password' => Hash::make('staff123')])->save();

        $this->actingAs($user);

        $first = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => false,
        ]);
        $originalNumber = (string) $first->invoice_number;
        $this->assertMatchesRegularExpression('/^R\d{4,}$/', $originalNumber);

        $this->post(route('customer-invoices.hold', $first), [
            'password' => 'staff123',
        ])->assertRedirect(route('holding-invoices.index'));

        $first->refresh();
        $this->assertTrue((bool) $first->is_holding_invoice);
        $this->assertSame('moved_to_holding', $first->state);
        // The customer bill is never deleted or renumbered — it stays read-only.
        $this->assertSame($originalNumber, $first->invoice_number);
        $this->assertSame($originalNumber, $first->displayNumber());

        // A separate holding bill carries the holding-series number.
        $held = CustomerInvoice::query()
            ->where('is_holding_invoice', true)
            ->whereKeyNot($first->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertTrue((bool) $held->holding_is_open);
        $this->assertMatchesRegularExpression('/^\d{4}\/\d{4}-\d{2}$/', (string) $held->invoice_number);
        $this->assertSame($held->invoice_number, $held->displayNumber());

        $this->get(route('customer-invoices.index'))
            ->assertOk()
            ->assertSee($originalNumber, false)
            ->assertSee('Move to Holding Invoice');

        $this->get(route('holding-invoices.index'))
            ->assertOk()
            ->assertSee($held->displayNumber(), false)
            ->assertSee('Imported from Customer Invoice')
            ->assertDontSee($originalNumber, false);

        $second = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_b2b_invoice' => false,
        ]);

        $secondNumber = (string) $second->fresh()->invoice_number;
        $this->assertMatchesRegularExpression('/^R\d{4,}$/', $secondNumber);
        $this->assertSame(
            1,
            CustomerInvoice::query()->where('invoice_number', $secondNumber)->count()
        );
    }

    protected function invoiceFromCreateRedirect($response): CustomerInvoice
    {
        $location = (string) $response->headers->get('Location');
        $this->assertMatchesRegularExpression('#/customer-invoices/(\d+)/edit#', $location);
        preg_match('#/customer-invoices/(\d+)/edit#', $location, $matches);

        return CustomerInvoice::query()->findOrFail((int) $matches[1]);
    }
}
