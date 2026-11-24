<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('customer_invoices')
            ->where('state', 'draft')
            ->where('status', 'draft')
            ->whereColumn('updated_at', '<=', 'created_at')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('customer_invoice_lines')
                    ->whereColumn('customer_invoice_lines.customer_invoice_id', 'customer_invoices.id');
            })
            ->update(['saved_at' => null]);
    }

    public function down(): void
    {
        // No safe reverse: the previous value cannot be reconstructed.
    }
};
