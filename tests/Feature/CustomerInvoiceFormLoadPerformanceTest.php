<?php

namespace Tests\Feature;

use App\Models\CustomerInvoice;
use App\Models\PharmacyCustomer;
use App\Models\User;
use App\Support\PharmacyMasterOptions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerInvoiceFormLoadPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_invoice_edit_does_not_query_credit_per_customer(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        PharmacyMasterOptions::forgetAll();

        $now = now();
        $rows = [];
        for ($i = 0; $i < 80; $i++) {
            $rows[] = [
                'name' => 'PERF CUST '.str_pad((string) $i, 3, '0', STR_PAD_LEFT).' '.uniqid(),
                'is_credit_customer' => true,
                'credit_limit' => 1000,
                'credit_limit_amount' => 1000,
                'credit_used_amount' => 100,
                'credit_remaining_amount' => 900,
                'old_balance' => 0,
                'is_b2c' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('pharmacy_customers')->insert($rows);

        $customer = PharmacyCustomer::query()->where('name', 'like', 'PERF CUST 000%')->firstOrFail();
        $invoice = CustomerInvoice::query()->create([
            'pharmacy_customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'credit',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $started = microtime(true);
        $this->get(route('customer-invoices.edit', $invoice))->assertOk();
        $elapsedMs = (microtime(true) - $started) * 1000;

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $creditSumQueries = collect($queries)->filter(function (array $query): bool {
            $sql = strtolower($query['query']);

            return str_contains($sql, 'sum(')
                && str_contains($sql, 'customer_invoices')
                && str_contains($sql, 'pharmacy_customer_id');
        })->count();

        // Selected customer may need 1–2 live credit sums; never one pair per catalog row.
        $this->assertLessThan(
            5,
            $creditSumQueries,
            'CI edit must not run credit SUM queries for every customer in the catalog.'
        );
        $this->assertLessThan(
            1500,
            $elapsedMs,
            'CI edit should stay under 1.5s once credit catalog N+1 is removed.'
        );
    }
}
