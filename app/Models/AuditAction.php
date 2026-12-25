<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditAction extends Model
{
    protected $table = 'audit_actions';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getModuleLabelAttribute(): string
    {
        $module = (string) ($this->module ?? '');

        return Audit::MODULE_LABELS[$module] ?? ($module !== '' ? ucwords(str_replace('_', ' ', $module)) : 'General');
    }

    public function getActionLabelDisplayAttribute(): string
    {
        if (is_string($this->action_label) && trim($this->action_label) !== '') {
            return $this->action_label;
        }

        return ucwords(str_replace('_', ' ', (string) $this->action));
    }

    public function getResultLabelAttribute(): string
    {
        return match ((string) $this->result) {
            'success' => 'Success',
            'failed' => 'Failed',
            'pending' => 'Pending',
            default => $this->result ? ucwords(str_replace('_', ' ', (string) $this->result)) : '—',
        };
    }
}
