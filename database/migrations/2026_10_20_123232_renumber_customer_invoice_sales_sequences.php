<?php

use App\Models\CustomerInvoice;
use App\Models\PartnerPaymentLine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Contiguous series per bill type:
     * - Regular (B2C) cash/credit invoices: R0001, R0002, …
     * - B2B invoices: A001, A002, … (does not share or reflect the R series)
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $this->renumberSeries(
                CustomerInvoice::query()->regularCustomerBills()->orderBy('id'),
                'R',
                4
            );

            $this->renumberSeries(
                CustomerInvoice::query()->b2bBills()->orderBy('id'),
                'A',
                3
            );
        });
    }

    public function down(): void
    {
        // Irreversible data repair — original id-based numbers are not restored.
    }

    /**
     * @param  Builder<CustomerInvoice>  $query
     */
    protected function renumberSeries($query, string $prefix, int $pad): void
    {
        $sequence = 0;

        $query->select(['id', 'invoice_number'])->chunkById(100, function ($invoices) use (&$sequence, $prefix, $pad): void {
            foreach ($invoices as $invoice) {
                $sequence++;
                $number = $prefix.str_pad((string) $sequence, $pad, '0', STR_PAD_LEFT);
                $old = (string) ($invoice->invoice_number ?? '');

                if ($old === $number) {
                    continue;
                }

                CustomerInvoice::query()->whereKey($invoice->id)->update([
                    'invoice_number' => $number,
                ]);

                if ($old !== '') {
                    PartnerPaymentLine::query()
                        ->where('customer_invoice_id', $invoice->id)
                        ->where('invoice_number', $old)
                        ->update(['invoice_number' => $number]);
                }
            }
        });
    }
};
