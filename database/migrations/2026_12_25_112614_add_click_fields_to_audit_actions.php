<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_actions')) {
            return;
        }

        Schema::table('audit_actions', function (Blueprint $table): void {
            if (! Schema::hasColumn('audit_actions', 'input_type')) {
                $table->string('input_type', 20)->nullable()->after('button');
            }
            if (! Schema::hasColumn('audit_actions', 'shortcut_key')) {
                $table->string('shortcut_key', 50)->nullable()->after('input_type');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('audit_actions')) {
            return;
        }

        Schema::table('audit_actions', function (Blueprint $table): void {
            if (Schema::hasColumn('audit_actions', 'shortcut_key')) {
                $table->dropColumn('shortcut_key');
            }
            if (Schema::hasColumn('audit_actions', 'input_type')) {
                $table->dropColumn('input_type');
            }
        });
    }
};
