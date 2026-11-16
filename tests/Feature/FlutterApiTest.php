<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PartnerPayment;
use App\Models\PartnerPaymentLine;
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

    public function test_customer_invoice_pdf_endpoint_returns_a_real_pdf(): void
    {
        $invoice = CustomerInvoice::query()->first();
        $this->assertNotNull($invoice, 'Database has no customer invoice to print.');

        $response = $this->withHeader('Authorization', 'Bearer '.$this->flutterApiToken())
            ->post('/api/flutter/get_customer_invoice_pdf', [
                'jsonrpc' => '2.0',
                'method' => 'call',
                'params' => ['invoice_id' => $invoice->id, 'id' => $invoice->id],
                'id' => 1,
                'invoice_id' => $invoice->id,
            ]);

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $this->assertStringContainsString('invoice_', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_customer_invoice_pdf_endpoint_supports_base64_and_invoice_number(): void
    {
        $invoice = CustomerInvoice::query()->whereNotNull('invoice_number')->first();
        $this->assertNotNull($invoice, 'Database has no numbered customer invoice to print.');

        $response = $this->withHeader('Authorization', 'Bearer '.$this->flutterApiToken())
            ->postJson('/api/flutter/get_customer_invoice_pdf', [
                'invoice_number' => $invoice->invoice_number,
                'base64' => 1,
            ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['pdf_base64', 'filename', 'content_type']]);

        $pdf = base64_decode((string) $response->json('data.pdf_base64'), true);
        $this->assertIsString($pdf);
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_pdf_endpoints_read_ids_from_jsonrpc_params_and_ignore_envelope_id(): void
    {
        $invoice = CustomerInvoice::query()->where('id', '>', 1)->first();
        $customerId = PharmacyCustomer::query()->value('id');
        $this->assertNotNull($invoice, 'Database has no second invoice to test with.');
        $this->assertNotNull($customerId);

        $invoiceNumber = $invoice->invoice_number ?: $invoice->displayNumber();
        $expectedStem = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '_', $invoiceNumber), '_');

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customerId,
            'payment_mode' => 'cash',
            'received_amount' => 25,
            'state' => 'draft',
        ]);

        $token = $this->flutterApiToken();

        // Envelope "id": 1 is the RPC request id and must not become the invoice id.
        $invoicePdf = $this->withHeader('Authorization', 'Bearer '.$token)
            ->post('/api/flutter/get_customer_invoice_pdf', [
                'jsonrpc' => '2.0',
                'method' => 'call',
                'params' => ['invoice_id' => $invoice->id, 'id' => $invoice->id],
                'id' => 1,
            ]);

        $invoicePdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $invoicePdf->getContent());
        $this->assertStringContainsString(
            'invoice_'.$expectedStem.'.pdf',
            (string) $invoicePdf->headers->get('Content-Disposition'),
            'The PDF must belong to the invoice in params, not the jsonrpc envelope id.'
        );

        $paymentPdf = $this->withHeader('Authorization', 'Bearer '.$token)
            ->post('/api/flutter/get_customer_payment_pdf', [
                'jsonrpc' => '2.0',
                'method' => 'call',
                'params' => ['payment_id' => $payment->id],
                'id' => 1,
            ]);

        $paymentPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // base64 can also be requested inside params.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/flutter/get_customer_payment_pdf', [
                'payment_id' => $payment->id,
                'params' => ['base64' => 1],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['pdf_base64', 'filename']]);
    }

    public function test_customer_payment_pdf_endpoint_returns_a_real_pdf(): void
    {
        $customerId = PharmacyCustomer::query()->value('id');
        $this->assertNotNull($customerId, 'Database has no customer to attach a payment to.');

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customerId,
            'payment_mode' => 'cash',
            'received_amount' => 100,
            'state' => 'draft',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->flutterApiToken())
            ->post('/api/flutter/get_customer_payment_pdf', [
                'jsonrpc' => '2.0',
                'method' => 'call',
                'params' => ['payment_id' => $payment->id, 'id' => $payment->id],
                'id' => 1,
                'payment_id' => $payment->id,
            ]);

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $this->assertStringContainsString('PAY_', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_pdf_endpoints_return_json_errors_for_missing_ids_and_missing_token(): void
    {
        $this->postJson('/api/flutter/get_customer_invoice_pdf', ['invoice_id' => 999999])
            ->assertStatus(401)
            ->assertJsonPath('status', 'error');

        $token = $this->flutterApiToken();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/flutter/get_customer_invoice_pdf', ['invoice_id' => 999999])
            ->assertNotFound()
            ->assertJsonPath('status', 'error');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/flutter/get_customer_payment_pdf', ['payment_id' => 999999])
            ->assertNotFound()
            ->assertJsonPath('status', 'error');
    }

    public function test_website_invoice_print_route_still_returns_pdf_or_html_fallback(): void
    {
        $invoice = CustomerInvoice::query()->first();
        $this->assertNotNull($invoice, 'Database has no customer invoice to print.');

        $user = User::factory()->create(['email' => 'print-'.uniqid().'@example.com']);

        $response = $this->actingAs($user)->get('/customer-invoices/'.$invoice->id.'/print');

        if ($response->isRedirect()) {
            $this->assertStringContainsString('html=1', (string) $response->headers->get('Location'));

            return;
        }

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_invoice_print_shows_paid_and_balance_only_for_customer_payment_context(): void
    {
        $invoice = CustomerInvoice::query()->first();
        $customerId = PharmacyCustomer::query()->value('id');
        $this->assertNotNull($invoice);
        $this->assertNotNull($customerId);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customerId,
            'payment_mode' => 'cash',
            'received_amount' => 75,
            'state' => 'draft',
        ]);

        PartnerPaymentLine::query()->create([
            'partner_payment_id' => $payment->id,
            'customer_invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number ?: $invoice->displayNumber(),
            'total' => 300,
            'balance_due' => 290,
            'amount_to_pay' => 75,
            'balance_after' => 215,
            'selected' => true,
        ]);

        $user = User::factory()->create(['email' => 'print-ctx-'.uniqid().'@example.com']);

        // Plain invoice print (invoice module, F10, Flutter PDF): shows cumulative paid + balance.
        $this->actingAs($user)
            ->get('/customer-invoices/'.$invoice->id.'/print?html=1')
            ->assertOk()
            ->assertSee('Invoice Amount')
            ->assertSee('Invoice Amt Paid')
            ->assertSee('Balance');

        // Print opened from the Customer Payments row: that payment's paid + balance appear.
        $this->actingAs($user)
            ->get('/customer-invoices/'.$invoice->id.'/print?html=1&partner_payment='.$payment->id)
            ->assertOk()
            ->assertSee('Invoice Amt Paid')
            ->assertSee('75.00')
            ->assertSee('215.00');

        // A payment that does not allocate this bill must not leak its amounts.
        $otherInvoice = CustomerInvoice::query()->where('id', '!=', $invoice->id)->first();
        if ($otherInvoice) {
            $this->actingAs($user)
                ->get('/customer-invoices/'.$otherInvoice->id.'/print?html=1&partner_payment='.$payment->id)
                ->assertOk()
                ->assertDontSee('75.00')
                ->assertDontSee('215.00');
        }
    }

    public function test_website_print_routes_keep_html_mode_and_payment_pdf(): void
    {
        $invoice = CustomerInvoice::query()->first();
        $customerId = PharmacyCustomer::query()->value('id');
        $this->assertNotNull($invoice);
        $this->assertNotNull($customerId);

        $payment = PartnerPayment::query()->create([
            'name' => 'PAY/'.uniqid(),
            'date' => now()->toDateString(),
            'pharmacy_customer_id' => $customerId,
            'payment_mode' => 'cash',
            'received_amount' => 40,
            'state' => 'draft',
        ]);

        $user = User::factory()->create(['email' => 'print-pay-'.uniqid().'@example.com']);

        $this->actingAs($user)
            ->get('/customer-invoices/'.$invoice->id.'/print?html=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');

        $this->actingAs($user)
            ->get('/partner-payments/'.$payment->id.'/print?html=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');

        $pdf = $this->actingAs($user)->get('/partner-payments/'.$payment->id.'/print');

        if ($pdf->isRedirect()) {
            $this->assertStringContainsString('html=1', (string) $pdf->headers->get('Location'));
        } else {
            $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());
        }
    }

    private function flutterApiToken(): string
    {
        $user = User::factory()->create(['email' => 'pdf-'.uniqid().'@example.com']);

        return $user->createToken('flutter-test')->plainTextToken;
    }
}
