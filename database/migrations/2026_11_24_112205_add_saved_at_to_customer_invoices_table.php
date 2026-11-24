<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->timestamp('saved_at')->nullable()->after('status');
        });

        // Non-drafts and drafts that already have lines are treated as saved.
        // Empty draft shells stay null so the abandoned-draft cleanup can find
        // them without guessing from timestamps.
        DB::table('customer_invoices')
            ->whereNull('saved_at')
            ->where('state', '!=', 'draft')
            ->update(['saved_at' => DB::raw('updated_at')]);

        DB::table('customer_invoices')
            ->whereNull('saved_at')
            ->where('state', 'draft')
            ->whereIn('id', function ($query): void {
                $query->select('customer_invoice_id')
                    ->from('customer_invoice_lines')
                    ->whereNotNull('customer_invoice_id');
            })
            ->update(['saved_at' => DB::raw('updated_at')]);

        // Empty drafts that were genuinely edited afterwards are saved too;
        // untouched shells keep a null marker for the cleanup command.
        DB::table('customer_invoices')
            ->whereNull('saved_at')
            ->where('state', 'draft')
            ->whereColumn('updated_at', '>', 'created_at')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('customer_invoice_lines')
                    ->whereColumn('customer_invoice_lines.customer_invoice_id', 'customer_invoices.id');
            })
            ->update(['saved_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropColumn('saved_at');
        });
    }
};
