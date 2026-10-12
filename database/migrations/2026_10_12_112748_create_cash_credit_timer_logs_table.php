<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_credit_timer_logs', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable()->index();
            $table->string('invoice_ref')->nullable()->index();
            $table->foreignId('customer_invoice_id')
                ->nullable()
                ->constrained('customer_invoices')
                ->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('all_users_on_bill')->nullable();
            $table->foreignId('worked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('worked_by_name')->nullable();
            $table->foreignId('started_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('started_by_name')->nullable();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('completed_by_name')->nullable();
            $table->string('billing_stage')->default('Full Billing');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('breaks_count')->default(0);
            $table->unsignedInteger('total_break_seconds')->default(0);
            $table->unsignedInteger('work_duration_seconds')->default(0);
            $table->string('status')->default('done')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_credit_timer_logs');
    }
};
