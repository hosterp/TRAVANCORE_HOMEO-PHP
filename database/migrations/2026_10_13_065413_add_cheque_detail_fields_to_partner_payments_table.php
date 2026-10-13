<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->string('cheque_bank')->nullable()->after('cheque_no');
            $table->string('cheque_branch')->nullable()->after('cheque_bank');
            $table->string('cheque_ifsc')->nullable()->after('cheque_branch');
        });
    }

    public function down(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->dropColumn(['cheque_bank', 'cheque_branch', 'cheque_ifsc']);
        });
    }
};
