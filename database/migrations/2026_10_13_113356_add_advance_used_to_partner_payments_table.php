<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->decimal('advance_used', 14, 2)->default(0)->after('use_advance');
        });
    }

    public function down(): void
    {
        Schema::table('partner_payments', function (Blueprint $table) {
            $table->dropColumn('advance_used');
        });
    }
};
