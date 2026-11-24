<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->timestamp('saved_at')->nullable()->after('state');
        });

        // Existing supplier records are already saved. New create() shells get
        // a null marker and only become saved through the explicit Save action.
        DB::table('supplier_invoices')
            ->whereNull('saved_at')
            ->update(['saved_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->dropColumn('saved_at');
        });
    }
};
