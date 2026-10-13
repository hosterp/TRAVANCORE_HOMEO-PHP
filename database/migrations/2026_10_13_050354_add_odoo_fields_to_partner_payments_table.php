<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->decimal('old_balance', 14, 2)->default(0)->after('received_amount');
            $table->decimal('advance_amt', 14, 2)->default(0)->after('old_balance');
            $table->boolean('paid_old_balance')->default(false)->after('advance_amt');
            $table->string('validated_by')->nullable()->after('paid_old_balance');
        });
    }

    public function down(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->dropColumn(['old_balance', 'advance_amt', 'paid_old_balance', 'validated_by']);
        });
    }
};
