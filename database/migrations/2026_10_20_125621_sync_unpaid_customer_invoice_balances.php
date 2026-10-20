<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tree/list Balance reads the stored column. Older cash bills forced balance=0
     * (and verify marked them paid). Align unpaid bills so Balance = Total until Pay.
     */
    public function up(): void
    {
        // Draft / not_paid / null: show full outstanding amount.
        DB::table('customer_invoices')
            ->where(function ($query): void {
                $query->whereNull('payment_state')
                    ->orWhere('payment_state', '')
                    ->orWhere('payment_state', 'not_paid');
            })
            ->where('state', '!=', 'cancelled')
            ->where('total', '>', 0)
            ->update([
                'balance' => DB::raw('total'),
            ]);

        // Old verify/post auto-marked cash as paid with balance 0 — reopen until Pay.
        DB::table('customer_invoices')
            ->where('payment_mode', 'cash')
            ->where('payment_state', 'paid')
            ->where('state', 'posted')
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->where('total', '>', 0)
            ->update([
                'payment_state' => 'not_paid',
                'balance' => DB::raw('total'),
            ]);
    }

    public function down(): void
    {
        // Data repair is not reversible.
    }
};
