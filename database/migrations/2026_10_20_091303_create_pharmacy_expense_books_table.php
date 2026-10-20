<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_expense_books', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('expense_date');
            $table->string('period')->nullable();
            $table->string('status', 20)->default('draft');
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('credited', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['expense_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_expense_books');
    }
};
