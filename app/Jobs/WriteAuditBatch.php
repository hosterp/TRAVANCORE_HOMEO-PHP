<?php

namespace App\Jobs;

use App\Models\Audit;
use App\Models\PharmacyMedicine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class WriteAuditBatch implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Columns of the audits table in insert order.
     *
     * @var list<string>
     */
    private const COLUMNS = [
        'auditable_type',
        'auditable_id',
        'audit_action_id',
        'event',
        'old_values',
        'new_values',
        'user_type',
        'user_id',
        'user_name',
        'user_email',
        'url',
        'ip_address',
        'user_agent',
        'tags',
        'module',
        'invoice_number',
        'created_at',
        'updated_at',
    ];

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    public function __construct(public array $entries) {}

    public function handle(): void
    {
        if ($this->entries === []) {
            return;
        }

        Audit::$writingFromQueue = true;

        try {
            $rows = [];
            $now = now()->toDateTimeString();

            foreach ($this->entries as $attributes) {
                foreach (['old_values', 'new_values'] as $key) {
                    $value = $attributes[$key] ?? [];
                    if (is_string($value)) {
                        $decoded = json_decode($value, true);
                        $value = is_array($decoded) ? $decoded : [];
                    }
                    $attributes[$key] = is_array($value) ? $value : [];
                }

                $attributes['created_at'] = $attributes['created_at'] ?? $now;
                $attributes['updated_at'] = $attributes['updated_at'] ?? $now;

                $rows[] = $attributes;
            }

            $this->fillStockProductNames($rows);

            $connection = config('audit.drivers.database.connection');
            $table = (string) config('audit.drivers.database.table', 'audits');

            foreach (array_chunk($rows, 200) as $chunk) {
                $insertRows = [];
                foreach ($chunk as $row) {
                    $insertRow = [];
                    foreach (self::COLUMNS as $column) {
                        if ($column === 'old_values' || $column === 'new_values') {
                            $insertRow[$column] = json_encode($row[$column] ?? []);
                        } else {
                            $insertRow[$column] = $row[$column] ?? null;
                        }
                    }
                    $insertRows[] = $insertRow;
                }

                DB::connection($connection)->table($table)->insert($insertRows);
            }
        } finally {
            Audit::$writingFromQueue = false;
        }
    }

    /**
     * Fill stock product names with one query for the whole batch.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function fillStockProductNames(array &$rows): void
    {
        $medicineIds = [];
        foreach ($rows as $row) {
            if (($row['module'] ?? '') !== 'stock') {
                continue;
            }
            $values = $row['new_values'] ?? [];
            $id = $values['medicine_id'] ?? null;
            if ($id && empty($values['product'])) {
                $medicineIds[(int) $id] = true;
            }
        }

        if ($medicineIds === []) {
            return;
        }

        $names = PharmacyMedicine::query()
            ->whereIn('id', array_keys($medicineIds))
            ->pluck('name', 'id');

        foreach ($rows as $index => $row) {
            if (($row['module'] ?? '') !== 'stock') {
                continue;
            }
            $values = $row['new_values'] ?? [];
            $id = isset($values['medicine_id']) ? (int) $values['medicine_id'] : 0;
            if ($id <= 0 || ! empty($values['product']) || ! isset($names[$id])) {
                continue;
            }
            $rows[$index]['new_values']['product'] = $names[$id];
            $rows[$index]['old_values']['product'] = $names[$id];
        }
    }
}
