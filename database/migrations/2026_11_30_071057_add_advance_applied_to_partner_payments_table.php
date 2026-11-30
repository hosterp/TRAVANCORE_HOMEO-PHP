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
            $table->boolean('advance_applied')->default(false)->after('advance_used');
        });

        // Existing confirmed payments already deducted their advance at confirmation.
        DB::table('partner_payments')
            ->where('state', 'confirmed')
            ->where(function ($query): void {
                $query->where('advance_used', '<>', 0)
                    ->orWhere('advance_amt', '<>', 0);
            })
            ->update(['advance_applied' => true]);
    }

    public function down(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->dropColumn('advance_applied');
        });
    }
};
