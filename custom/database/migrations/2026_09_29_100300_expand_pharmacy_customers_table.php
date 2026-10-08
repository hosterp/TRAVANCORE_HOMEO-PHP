<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacy_customers', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('name');
            $table->string('mobile')->nullable()->after('phone');
            $table->string('email')->nullable()->after('mobile');
            $table->text('address')->nullable()->after('email');
            $table->string('place')->nullable()->after('address');
            $table->boolean('is_b2b')->default(false)->after('place');
            $table->boolean('is_b2c')->default(false)->after('is_b2b');
            $table->string('gst_no')->nullable()->after('is_b2c');
            $table->decimal('credit_limit_amount', 14, 2)->default(0)->after('credit_limit');
            $table->unsignedInteger('credit_limit_days')->default(0)->after('credit_limit_amount');
            $table->decimal('credit_remaining_amount', 14, 2)->default(0)->after('credit_limit_days');
            $table->date('credit_end_date')->nullable()->after('credit_remaining_amount');
            $table->decimal('credit_used_amount', 14, 2)->default(0)->after('credit_end_date');
            $table->foreignId('discount_category_id')->nullable()->after('credit_used_amount')->constrained('customer_discounts')->nullOnDelete();
            $table->decimal('old_balance', 14, 2)->default(0)->after('discount_category_id');
        });

        DB::table('pharmacy_customers')->update([
            'credit_limit_amount' => DB::raw('credit_limit'),
            'credit_remaining_amount' => DB::raw('credit_limit'),
        ]);
    }

    public function down(): void
    {
        Schema::table('pharmacy_customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_category_id');
            $table->dropColumn([
                'phone', 'mobile', 'email', 'address', 'place',
                'is_b2b', 'is_b2c', 'gst_no',
                'credit_limit_amount', 'credit_limit_days', 'credit_remaining_amount',
                'credit_end_date', 'credit_used_amount', 'old_balance',
            ]);
        });
    }
};