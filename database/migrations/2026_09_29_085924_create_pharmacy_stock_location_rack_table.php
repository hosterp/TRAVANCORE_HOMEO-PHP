<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_stock_location_rack', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('pharmacy_stock_locations')->cascadeOnDelete();
            $table->foreignId('rack_id')->constrained('pharmacy_racks')->cascadeOnDelete();
            $table->unique(['location_id', 'rack_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_stock_location_rack');
    }
};