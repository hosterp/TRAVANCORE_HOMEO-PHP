<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->decimal('old_balance_paid', 14, 2)->default(0)->after('paid_old_balance');
        });

        // Confirmed payments already reduced the customer's old balance by this amount.
        DB::table('partner_payments')
            ->where('state', 'confirmed')
            ->where('paid_old_balance', true)
            ->where('old_balance_paid', 0)
            ->orderBy('id')
            ->chunkById(200, function ($payments): void {
                foreach ($payments as $payment) {
                    $applied = min((float) $payment->received_amount, (float) $payment->old_balance);
                    if ($applied > 0) {
                        DB::table('partner_payments')
                            ->where('id', $payment->id)
                            ->update(['old_balance_paid' => round($applied, 2)]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->dropColumn('old_balance_paid');
        });
    }
};
