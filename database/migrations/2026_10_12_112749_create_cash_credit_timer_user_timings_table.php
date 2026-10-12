<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_credit_timer_user_timings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_credit_timer_log_id')
                ->constrained('cash_credit_timer_logs')
                ->cascadeOnDelete();
            $table->string('invoice_no')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('role')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('break_seconds')->default(0);
            $table->unsignedInteger('work_duration_seconds')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_credit_timer_user_timings');
    }
};
