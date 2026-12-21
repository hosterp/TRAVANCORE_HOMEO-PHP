<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_payment_lines', function (Blueprint $table) {
            $table->decimal('applied_amount', 14, 2)->default(0)->after('amount_to_pay');
        });

        // Payments confirmed before this column existed already reduced their
        // invoices by the full allocated amount. Mark those lines as applied so
        // a repeated confirm cannot subtract them a second time.
        DB::table('partner_payment_lines')
            ->whereIn('partner_payment_id', DB::table('partner_payments')->where('state', 'confirmed')->select('id'))
            ->update(['applied_amount' => DB::raw('amount_to_pay')]);
    }

    public function down(): void
    {
        Schema::table('partner_payment_lines', function (Blueprint $table) {
            $table->dropColumn('applied_amount');
        });
    }
};
