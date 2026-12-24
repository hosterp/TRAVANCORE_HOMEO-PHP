<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audits', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('user_type')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event');
            $table->nullableMorphs('auditable');
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->text('url')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent', 1023)->nullable();
            $table->string('tags')->nullable();
            $table->string('module', 100)->nullable();
            $table->string('invoice_number', 100)->nullable();
            $table->string('user_name', 191)->nullable();
            $table->string('user_email', 191)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'user_type']);
            $table->index('created_at');
            $table->index('module');
            $table->index('invoice_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audits');
    }
};
