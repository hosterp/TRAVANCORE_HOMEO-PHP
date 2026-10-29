<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacy_customers', function (Blueprint $table) {
            $table->string('reg_no')->nullable()->after('state');
            $table->string('dl_no')->nullable()->after('gst_no');
        });
    }

    public function down(): void
    {
        Schema::table('pharmacy_customers', function (Blueprint $table) {
            $table->dropColumn(['reg_no', 'dl_no']);
        });
    }
};
