<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PharmacyPrintFontStyleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_pharmacy_print_views_include_shared_odoo_font_partial(): void
    {
        $prints = [
            'resources/views/pharmacy/customer-invoices/print.blade.php',
            'resources/views/pharmacy/supplier-invoices/print.blade.php',
            'resources/views/pharmacy/partner-payments/print.blade.php',
            'resources/views/pharmacy/purchase-orders/print.blade.php',
            'resources/views/pharmacy/reports/cashbook-print.blade.php',
            'resources/views/pharmacy/reports/customer-payments-print.blade.php',
            'resources/views/pharmacy/reports/sales-print.blade.php',
            'resources/views/pharmacy/reports/gst-tax-print.blade.php',
            'resources/views/pharmacy/reports/purchase-print.blade.php',
            'resources/views/pharmacy/reports/customer-pending-invoice-print.blade.php',
            'resources/views/pharmacy/reports/supplier-invoice-print.blade.php',
            'resources/views/pharmacy/reports/customer-invoice-print.blade.php',
            'resources/views/pharmacy/employees/monthly-report-print.blade.php',
            'resources/views/pharmacy/enquiries/print.blade.php',
            'resources/views/pharmacy/invoices/customer/print.blade.php',
        ];

        foreach ($prints as $relative) {
            $path = base_path($relative);
            $this->assertFileExists($path, $relative);
            $contents = File::get($path);
            $this->assertStringContainsString(
                'pharmacy.partials.print-odoo-font',
                $contents,
                $relative.' must include shared Odoo print font partial'
            );
        }

        $partial = File::get(base_path('resources/views/pharmacy/partials/print-odoo-font.blade.php'));
        $this->assertStringContainsString('Arial, "Liberation Sans"', $partial);
        $this->assertStringContainsString('font-weight: bold', $partial);
        $this->assertStringContainsString('text-transform: uppercase', $partial);
        $this->assertStringContainsString('.title span', $partial);
        $this->assertStringContainsString('table.items td.l', $partial);
        $this->assertStringContainsString('table.items td', $partial);
        $this->assertStringContainsString('font-size: 14px', $partial);
        $this->assertStringContainsString('.header .line', $partial);
        $this->assertStringContainsString('.header .gst', $partial);
    }

    public function test_supplier_invoice_print_uses_shared_odoo_font_style(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = SupplierInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'delivery_date' => now()->toDateString(),
            'state' => 'draft',
            'subtotal' => 1000,
            'tax' => 50,
            'total' => 1050,
            'discount_total' => 0,
            'bill_discount' => 0,
        ]);

        $response = $this->get(route('supplier-invoices.print', [
            'supplier_invoice' => $invoice,
            'html' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('pharmacy-print-odoo-font', false);
        $response->assertSee('font-family: Arial, "Liberation Sans"', false);
        $response->assertSee('font-weight: bold', false);
        $response->assertSee('ATHURASRAMAM HOMOEO MEDICALS');
        $response->assertDontSee('text-decoration: underline', false);
    }

    public function test_customer_tax_invoice_print_includes_shared_font_and_bold_party_meta(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $invoice = CustomerInvoice::query()->create([
            'invoice_date' => now()->toDateString(),
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'paid',
            'total' => 50,
            'balance' => 0,
            'invoice_number' => 'R'.random_int(1000, 9999),
        ]);

        $response = $this->get(route('customer-invoices.print', [
            'customer_invoice' => $invoice,
            'html' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('pharmacy-print-odoo-font', false);
        $response->assertSee('table.party-meta td', false);
        $response->assertSee('table.items td.l', false);
        $response->assertSee('font-size: 14px', false);
        $response->assertSee('font-weight: bold', false);
        $response->assertSee('font-family: Arial, "Liberation Sans"', false);
    }
}
