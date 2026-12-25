<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_actions')) {
            Schema::create('audit_actions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('user_type')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_name', 191)->nullable();
                $table->string('user_email', 191)->nullable();
                $table->string('source', 20)->default('web');
                $table->string('action', 100);
                $table->string('action_label', 120)->nullable();
                $table->string('module', 100)->nullable();
                $table->string('page', 255)->nullable();
                $table->string('route_name', 191)->nullable();
                $table->string('method', 10)->nullable();
                $table->string('button', 120)->nullable();
                $table->string('invoice_number', 100)->nullable();
                $table->string('auditable_type')->nullable();
                $table->unsignedBigInteger('auditable_id')->nullable();
                $table->string('result', 20)->default('pending');
                $table->string('error_message', 500)->nullable();
                $table->text('url')->nullable();
                $table->ipAddress('ip_address')->nullable();
                $table->string('user_agent', 1023)->nullable();
                $table->timestamps();

                $table->index('created_at');
                $table->index('user_id');
                $table->index('module');
                $table->index('action');
                $table->index('invoice_number');
                $table->index('result');
            });
        }

        if (! Schema::hasTable('audit_details')) {
            Schema::create('audit_details', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('audit_action_id')->index();
                $table->string('type', 30);
                $table->string('record_type')->nullable();
                $table->unsignedBigInteger('record_id')->nullable();
                $table->string('label', 255)->nullable();
                $table->text('old_values')->nullable();
                $table->text('new_values')->nullable();
                $table->timestamps();

                $table->index(['audit_action_id', 'type']);
                $table->index(['record_type', 'record_id']);
            });
        }

        if (Schema::hasTable('audits') && ! Schema::hasColumn('audits', 'audit_action_id')) {
            Schema::table('audits', function (Blueprint $table) {
                $table->unsignedBigInteger('audit_action_id')->nullable()->after('id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audits') && Schema::hasColumn('audits', 'audit_action_id')) {
            Schema::table('audits', function (Blueprint $table) {
                $table->dropIndex(['audit_action_id']);
                $table->dropColumn('audit_action_id');
            });
        }

        Schema::dropIfExists('audit_details');
        Schema::dropIfExists('audit_actions');
    }
};
