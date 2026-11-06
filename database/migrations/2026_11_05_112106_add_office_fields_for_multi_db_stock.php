<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'office_key')) {
                $table->string('office_key', 32)->default('main')->after('email');
                $table->index('office_key');
            }
        });

        Schema::table('pharmacy_stock_transfers', function (Blueprint $table) {
            if (! Schema::hasColumn('pharmacy_stock_transfers', 'from_office_key')) {
                $table->string('from_office_key', 32)->default('main')->after('note');
            }
            if (! Schema::hasColumn('pharmacy_stock_transfers', 'to_office_key')) {
                $table->string('to_office_key', 32)->nullable()->after('from_office_key');
            }
            if (! Schema::hasColumn('pharmacy_stock_transfers', 'to_office_rack_name')) {
                $table->string('to_office_rack_name')->nullable()->after('to_office_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'office_key')) {
                $table->dropIndex(['office_key']);
                $table->dropColumn('office_key');
            }
        });

        Schema::table('pharmacy_stock_transfers', function (Blueprint $table) {
            foreach (['from_office_key', 'to_office_key', 'to_office_rack_name'] as $column) {
                if (Schema::hasColumn('pharmacy_stock_transfers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
