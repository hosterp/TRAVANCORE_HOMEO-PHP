<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('audit_actions', ['created_at', 'id'], 'audit_actions_created_at_id_idx');
        $this->addIndexIfMissing('audit_actions', ['created_at', 'module'], 'audit_actions_created_at_module_idx');
        $this->addIndexIfMissing('audit_actions', ['created_at', 'user_id'], 'audit_actions_created_at_user_id_idx');
        $this->addIndexIfMissing('audit_actions', ['created_at', 'action'], 'audit_actions_created_at_action_idx');
        $this->addIndexIfMissing('audit_actions', ['invoice_number', 'created_at'], 'audit_actions_invoice_number_created_at_idx');

        $this->addIndexIfMissing('audits', ['audit_action_id', 'id'], 'audits_audit_action_id_id_idx');
        $this->addIndexIfMissing('audits', ['created_at', 'module'], 'audits_created_at_module_idx');
        $this->addIndexIfMissing('audits', ['created_at', 'id'], 'audits_created_at_id_idx');
        $this->addIndexIfMissing('audits', ['invoice_number', 'created_at'], 'audits_invoice_number_created_at_idx');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('audit_actions', 'audit_actions_created_at_id_idx');
        $this->dropIndexIfExists('audit_actions', 'audit_actions_created_at_module_idx');
        $this->dropIndexIfExists('audit_actions', 'audit_actions_created_at_user_id_idx');
        $this->dropIndexIfExists('audit_actions', 'audit_actions_created_at_action_idx');
        $this->dropIndexIfExists('audit_actions', 'audit_actions_invoice_number_created_at_idx');

        $this->dropIndexIfExists('audits', 'audits_audit_action_id_id_idx');
        $this->dropIndexIfExists('audits', 'audits_created_at_module_idx');
        $this->dropIndexIfExists('audits', 'audits_created_at_id_idx');
        $this->dropIndexIfExists('audits', 'audits_invoice_number_created_at_idx');
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $name): void
    {
        if ($this->hasIndex($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
            $blueprint->index($columns, $name);
        });
    }

    private function dropIndexIfExists(string $table, string $name): void
    {
        if (! $this->hasIndex($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name): void {
            $blueprint->dropIndex($name);
        });
    }

    private function hasIndex(string $table, string $name): bool
    {
        return DB::selectOne(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            [$table, $name]
        ) !== null;
    }
};
