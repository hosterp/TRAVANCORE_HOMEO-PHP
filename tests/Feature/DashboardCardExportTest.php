<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyHomeCard;
use App\Models\PharmacyMedicine;
use App\Models\User;
use App\Services\Pharmacy\DashboardCardExportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardCardExportTest extends TestCase
{
    use DatabaseTransactions;

    private function signIn(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        return $user;
    }

    public function test_guests_are_redirected_from_card_exports(): void
    {
        $this->get(route('pharmacy.home.card.excel', ['card' => 'unpaid-dues']))
            ->assertRedirect(route('login'));
        $this->get(route('pharmacy.home.card.pdf', ['card' => 'unpaid-dues']))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_home_does_not_show_excel_or_pdf(): void
    {
        $this->signIn();

        PharmacyHomeCard::query()->delete();
        PharmacyHomeCard::query()->create(['name' => 'Unpaid Dues', 'sequence' => 20]);

        $response = $this->get(route('pharmacy.home'));
        $response->assertOk();
        $response->assertSee('View Details');
        $response->assertDontSee('tree-export-actions', false);
        $response->assertDontSee(route('pharmacy.home.card.excel', ['card' => 'unpaid-dues']), false);
        $response->assertDontSee('>Excel</a>', false);
        $response->assertDontSee('>PDF</a>', false);
    }

    public function test_tree_pages_show_excel_and_pdf_actions(): void
    {
        $this->signIn();

        $pages = [
            route('unpaid-dues.index') => 'unpaid-dues',
            route('payment-book.index') => 'payment-book',
            route('stock-alerts.low-stock') => 'low-stock',
            route('stock-alerts.expired') => 'expiring',
            route('stock-alerts.nearest') => 'nearest-expiry',
            route('stock-alerts.item-to-expire') => 'item-to-expire',
            route('employee-performance.index') => 'employee-performance',
            route('partner-payments.index') => 'credit-payment',
            route('cheque-entries.index', ['filter' => 'today_clearance']) => 'cheque-clearance',
            route('customer-invoices.index', ['include_b2b' => 1]) => 'payment-history',
        ];

        foreach ($pages as $url => $key) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('tree-export-actions', false);
            $response->assertSee(route('pharmacy.home.card.excel', ['card' => $key]), false);
            $response->assertSee(route('pharmacy.home.card.pdf', ['card' => $key]), false);
            $response->assertSee('Excel', false);
            $response->assertSee('PDF', false);
        }
    }

    public function test_unpaid_dues_excel_and_pdf_export(): void
    {
        $this->signIn();

        $customer = PharmacyCustomer::query()->create([
            'name' => 'Export Due '.uniqid(),
        ]);
        CustomerInvoice::query()->create([
            'invoice_number' => 'EXP-DUE-'.uniqid(),
            'invoice_date' => now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'total' => 250,
            'balance' => 250,
            'payment_mode' => 'credit',
            'state' => 'posted',
            'status' => 'posted',
            'payment_state' => 'not_paid',
            'is_holding_invoice' => false,
            'is_packing_invoice' => false,
            'is_quotation_invoice' => false,
        ]);

        $excel = $this->get(route('pharmacy.home.card.excel', ['card' => 'unpaid-dues']));
        $excel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excel->headers->get('content-type')
        );
        $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('content-disposition'));

        $tmp = tempnam(sys_get_temp_dir(), 'dash_xlsx_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertStringContainsString('Unpaid Dues', $sheet);
        $this->assertStringContainsString($customer->name, $sheet);

        $html = $this->get(route('pharmacy.home.card.pdf', ['card' => 'unpaid-dues', 'html' => 1]));
        $html->assertOk();
        $html->assertSee('Unpaid Dues');
        $html->assertSee($customer->name);
    }

    public function test_low_stock_excel_includes_matching_rows(): void
    {
        $this->signIn();

        $medicine = PharmacyMedicine::query()->create([
            'name' => 'Low Stock Med '.uniqid(),
            'can_be_purchased' => true,
        ]);
        EntryStock::query()->create([
            'medicine_id' => $medicine->id,
            'batch' => 'LS-BATCH',
            'stock' => 5,
            'item_qty' => 5,
            'hold_qty' => 0,
            'mrp' => 12.5,
            'stock_date' => now()->toDateString(),
            'exp_date' => now()->addMonths(6)->toDateString(),
            'line_uid' => (string) Str::uuid(),
        ]);

        $excel = $this->get(route('pharmacy.home.card.excel', ['card' => 'low-stock']));
        $excel->assertOk();

        $tmp = tempnam(sys_get_temp_dir(), 'dash_low_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $excel->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertStringContainsString($medicine->name, $sheet);
        $this->assertStringContainsString('LS-BATCH', $sheet);
    }

    public function test_unknown_card_export_returns_not_found(): void
    {
        $this->signIn();

        $this->get(route('pharmacy.home.card.excel', ['card' => 'not-a-card']))
            ->assertNotFound();
        $this->get(route('pharmacy.home.card.pdf', ['card' => 'not-a-card']))
            ->assertNotFound();
    }

    public function test_all_known_card_keys_export_successfully(): void
    {
        $this->signIn();

        foreach (DashboardCardExportService::KEYS as $key) {
            $excel = $this->get(route('pharmacy.home.card.excel', ['card' => $key]));
            $excel->assertOk();
            $this->assertStringContainsString(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                (string) $excel->headers->get('content-type'),
                'Excel failed for '.$key
            );

            $html = $this->get(route('pharmacy.home.card.pdf', ['card' => $key, 'html' => 1]));
            $html->assertOk();
        }
    }
}
