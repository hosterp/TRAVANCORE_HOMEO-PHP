<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_expense_book_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_expense_book_id')->constrained('pharmacy_expense_books')->cascadeOnDelete();
            $table->foreignId('pharmacy_expense_type_id')->nullable()->constrained('pharmacy_expense_types')->nullOnDelete();
            $table->string('narration')->nullable();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->default(0);
            $table->string('status', 20)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_expense_book_lines');
    }
};
