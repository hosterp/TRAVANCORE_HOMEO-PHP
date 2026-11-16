<?php

namespace Tests\Feature;

use App\Models\EntryStock;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyMedicine;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class FlutterApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_flutter_test_route_is_alive(): void
    {
        $this->get('/api/flutter/test')
            ->assertOk()
            ->assertSee('HOMEO Laravel API is ALIVE');
    }

    public function test_login_accepts_email_or_login_field(): void
    {
        $user = User::factory()->create([
            'email' => 'flutter-api-'.uniqid().'@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/flutter/login', [
            'login' => $user->email,
            'password' => 'secret123',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['session_id', 'uid', 'name', 'data' => ['token']]);
    }

    public function test_get_stock_list_returns_items(): void
    {
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Flutter Stock Med '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);

        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'stock' => 10,
            'hold_qty' => 0,
            'item_qty' => 10,
            'batch' => 'FL-BATCH',
            'mrp' => 100,
            'unit_price' => 80,
            'line_uid' => (string) Str::uuid(),
            'stock_date' => now()->toDateString(),
        ]);

        $this->postJson('/api/flutter/get_stock_list', ['limit' => 20])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['items', 'count', 'total_count']]);
    }

    public function test_get_qr_details_by_supplier_line_uid(): void
    {
        $supplier = PharmacySupplier::query()->create([
            'name' => 'Flutter Supplier '.uniqid(),
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Flutter QR Med '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $invoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);
        $uid = (string) Str::uuid();
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $invoice->id,
            'medicine_id' => $medicine->id,
            'batch' => 'QR1',
            'qty' => 5,
            'received_qty' => 5,
            'mrp' => 50,
            'u_price' => 40,
            'discount_percent' => 0,
            'tax_percent' => 12,
            'line_uid' => $uid,
            'qr_payload' => 'SUPPLIER:'.$uid,
        ]);

        $this->postJson('/api/flutter/get_qr_details', ['qr_data' => 'SUPPLIER:'.$uid])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.line_uid', $uid)
            ->assertJsonPath('data.document_type', 'supplier')
            ->assertJsonPath('data.product_name', $medicine->name);
    }

    public function test_customer_invoice_list_and_detail_return_create_date_with_time(): void
    {
        $list = $this->postJson('/api/flutter/get_customer_invoice_list', [])
            ->assertOk()
            ->json('data.invoice_list');

        if ($list === []) {
            $this->markTestSkipped('No customer invoices in the database.');
        }

        foreach ($list as $row) {
            $this->assertMatchesRegularExpression(
                '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
                (string) $row['create_date'],
                'Invoice '.$row['id'].' has no clock-time create_date.'
            );
            $this->assertSame($row['create_date'], $row['created_at']);
            $this->assertMatchesRegularExpression(
                '#^\d{2}/\d{2}/\d{4} \d{2}:\d{2}:\d{2}$#',
                (string) $row['create_date_display'],
                'Invoice '.$row['id'].' has no dd/mm/yyyy display timestamp.'
            );
            // The date-only business day stays present and unchanged for filters.
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', (string) $row['invoice_date']);
        }

        $first = $list[0];
        $detail = $this->postJson('/api/flutter/get_customer_invoice', ['invoice_id' => $first['id']])
            ->assertOk()
            ->json('data');

        $this->assertSame($first['create_date'], $detail['create_date']);
        $this->assertSame($first['create_date_display'], $detail['create_date_display']);
        $this->assertSame($first['invoice_date'], $detail['invoice_date']);
    }

    public function test_customer_payment_list_and_detail_return_create_date_with_time(): void
    {
        $customer = PharmacyCustomer::query()->first()
            ?? PharmacyCustomer::query()->create(['name' => 'Flutter Customer '.uniqid()]);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/TEST-'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'payment_mode' => 'cash',
            'received_amount' => 100,
            'old_balance' => 0,
            'state' => 'draft',
        ]);

        $rows = $this->postJson('/api/flutter/get_customer_payment_list', ['partner_id' => $customer->id])
            ->assertOk()
            ->json('data.payments');

        $row = collect($rows)->firstWhere('id', $payment->id);
        $this->assertNotNull($row, 'Payment missing from get_customer_payment_list.');
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) $row['create_date']);
        $this->assertSame($row['create_date'], $row['payment_datetime']);
        $this->assertMatchesRegularExpression('#^\d{2}/\d{2}/\d{4} \d{2}:\d{2}:\d{2}$#', (string) $row['create_date_display']);

        $detail = $this->postJson('/api/flutter/get_customer_payment', ['payment_id' => $payment->id])
            ->assertOk()
            ->json('data');

        $this->assertSame($row['create_date'], $detail['create_date']);
        $this->assertSame($row['create_date_display'], $detail['create_date_display']);

        // A payment created through the API is stamped at save time.
        $created = $this->postJson('/api/flutter/create_customer_payment', [
            'partner_id' => $customer->id,
            'date' => now()->toDateString(),
            'received_amount' => 50,
        ])->assertOk()->json('data');

        $this->assertMatchesRegularExpression('#^\d{2}/\d{2}/\d{4} \d{2}:\d{2}:\d{2}$#', (string) $created['create_date_display']);
        $this->assertSame($created['create_date'], $created['created_at']);

        $createdDetail = $this->postJson('/api/flutter/get_customer_payment', ['payment_id' => $created['id']])
            ->assertOk()
            ->json('data');

        $this->assertSame($created['create_date_display'], $createdDetail['create_date_display']);

        // Editing remarks must not move the Cash Book timestamp.
        $payment->update(['remarks' => 'edited after creation']);

        $afterEdit = collect($this->postJson('/api/flutter/get_customer_payment_list', ['partner_id' => $customer->id])
            ->assertOk()
            ->json('data.payments'))->firstWhere('id', $payment->id);

        $this->assertSame($row['create_date'], $afterEdit['create_date']);
    }

    public function test_get_customer_invoice_list_and_supplier_invoice_list(): void
    {
        PharmacyCustomer::query()->first()
            ?? PharmacyCustomer::query()->create(['name' => 'Flutter Customer '.uniqid()]);

        $this->postJson('/api/flutter/get_customer_invoice_list', [])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['invoice_list', 'invoice_numbers', 'count']]);

        $this->postJson('/api/flutter/get_supplier_invoice_list', [])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['invoice_list', 'invoice_numbers', 'count']]);
    }

    public function test_add_to_supplier_invoice_creates_line_from_qr_uid(): void
    {
        $supplier = PharmacySupplier::query()->create([
            'name' => 'Flutter Add Supplier '.uniqid(),
        ]);
        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Flutter Add Med '.uniqid(),
            'is_available' => true,
            'can_be_sold' => true,
            'can_be_purchased' => true,
        ]);
        $sourceInvoice = SupplierInvoice::query()->create([
            'pharmacy_supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'state' => 'draft',
        ]);
        $uid = (string) Str::uuid();
        SupplierInvoiceLine::query()->create([
            'supplier_invoice_id' => $sourceInvoice->id,
            'medicine_id' => $medicine->id,
            'batch' => 'ADD1',
            'qty' => 2,
            'received_qty' => 2,
            'mrp' => 25,
            'u_price' => 20,
            'discount_percent' => 0,
            'tax_percent' => 0,
            'line_uid' => $uid,
            'qr_payload' => 'SUPPLIER:'.$uid,
        ]);

        $response = $this->postJson('/api/flutter/add_to_supplier_invoice', [
            'partner_id' => $supplier->id,
            'qr_data' => "UID:{$uid}\nMED:{$medicine->name}\nQTY:3\nBATCH:ADD1",
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('items_added', 1);

        $this->assertDatabaseHas('supplier_invoice_lines', [
            'line_uid' => $uid.'_BULK',
            'medicine_id' => $medicine->id,
        ]);
    }

    public function test_supplier_invoice_scan_endpoint(): void
    {
        $this->postJson('/api/supplier_invoice/scan', ['uid' => 'missing-uid-xyz'])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
    }
}
