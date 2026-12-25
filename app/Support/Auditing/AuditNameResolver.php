<?php

namespace App\Support\Auditing;

use App\Models\Audit;
use Illuminate\Support\Facades\DB;

class AuditNameResolver
{
    /**
     * @var array<string, array{table: string, column: string}>
     */
    private const FIELD_MAP = [
        'medicine_id' => ['table' => 'pharmacy_medicines', 'column' => 'name'],
        'product_id' => ['table' => 'pharmacy_medicines', 'column' => 'name'],
        'potency_id' => ['table' => 'pharmacy_potencies', 'column' => 'name'],
        'company_id' => ['table' => 'pharmacy_companies', 'column' => 'name'],
        'packing_id' => ['table' => 'pharmacy_packings', 'column' => 'name'],
        'group_id' => ['table' => 'pharmacy_groups', 'column' => 'name'],
        'pharmacy_group_id' => ['table' => 'pharmacy_groups', 'column' => 'name'],
        'rack_id' => ['table' => 'pharmacy_racks', 'column' => 'name'],
        'from_rack_id' => ['table' => 'pharmacy_racks', 'column' => 'name'],
        'to_rack_id' => ['table' => 'pharmacy_racks', 'column' => 'name'],
        'entry_stock_id' => ['table' => 'entry_stocks', 'column' => 'batch'],
        'pharmacy_customer_id' => ['table' => 'pharmacy_customers', 'column' => 'name'],
        'customer_id' => ['table' => 'pharmacy_customers', 'column' => 'name'],
        'pharmacy_supplier_id' => ['table' => 'pharmacy_suppliers', 'column' => 'name'],
        'supplier_id' => ['table' => 'pharmacy_suppliers', 'column' => 'name'],
        'pharmacy_doctor_id' => ['table' => 'pharmacy_doctors', 'column' => 'name'],
        'doctor_id' => ['table' => 'pharmacy_doctors', 'column' => 'name'],
        'responsible_person_id' => ['table' => 'pharmacy_responsibles', 'column' => 'name'],
        'user_id' => ['table' => 'users', 'column' => 'name'],
        'billed_by' => ['table' => 'users', 'column' => 'name'],
        'verified_by' => ['table' => 'users', 'column' => 'name'],
        'created_by' => ['table' => 'users', 'column' => 'name'],
        'updated_by' => ['table' => 'users', 'column' => 'name'],
        'validated_by' => ['table' => 'users', 'column' => 'name'],
    ];

    /**
     * @var array<string, array{table: string, column: string, label: string}>
     */
    private const RECORD_MAP = [
        'App\\Models\\PharmacyMedicine' => ['table' => 'pharmacy_medicines', 'column' => 'name', 'label' => 'Product / Medicine'],
        'App\\Models\\PharmacyPotency' => ['table' => 'pharmacy_potencies', 'column' => 'name', 'label' => 'Potency'],
        'App\\Models\\PharmacyCompany' => ['table' => 'pharmacy_companies', 'column' => 'name', 'label' => 'Company'],
        'App\\Models\\PharmacyPacking' => ['table' => 'pharmacy_packings', 'column' => 'name', 'label' => 'Packing'],
        'App\\Models\\PharmacyGroup' => ['table' => 'pharmacy_groups', 'column' => 'name', 'label' => 'Group'],
        'App\\Models\\PharmacyRack' => ['table' => 'pharmacy_racks', 'column' => 'name', 'label' => 'Rack'],
        'App\\Models\\PharmacyCustomer' => ['table' => 'pharmacy_customers', 'column' => 'name', 'label' => 'Customer'],
        'App\\Models\\PharmacySupplier' => ['table' => 'pharmacy_suppliers', 'column' => 'name', 'label' => 'Supplier'],
        'App\\Models\\PharmacyDoctor' => ['table' => 'pharmacy_doctors', 'column' => 'name', 'label' => 'Doctor'],
        'App\\Models\\PharmacyResponsible' => ['table' => 'pharmacy_responsibles', 'column' => 'name', 'label' => 'Responsible Person'],
        'App\\Models\\User' => ['table' => 'users', 'column' => 'name', 'label' => 'User'],
        'App\\Models\\EntryStock' => ['table' => 'entry_stocks', 'column' => 'batch', 'label' => 'Batch'],
        'App\\Models\\CustomerInvoice' => ['table' => 'customer_invoices', 'column' => 'invoice_number', 'label' => 'Customer Invoice'],
        'App\\Models\\SupplierInvoice' => ['table' => 'supplier_invoices', 'column' => 'supplier_invoice_no', 'label' => 'Supplier Invoice'],
    ];

    /**
     * @var array<string, array<string, array<int, string|null>>>
     */
    private array $fieldCache = [];

    /**
     * @var array<string, array<int, string|null>>
     */
    private array $recordCache = [];

    /**
     * @param  iterable<object|array<string, mixed>>  $rows
     */
    public function preload(iterable $rows): void
    {
        $needed = [];
        $records = [];

        foreach ($rows as $row) {
            $old = is_object($row) ? ($row->old_values_array ?? $row->old_values ?? []) : ($row['old_values_array'] ?? $row['old_values'] ?? []);
            $new = is_object($row) ? ($row->new_values_array ?? $row->new_values ?? []) : ($row['new_values_array'] ?? $row['new_values'] ?? []);

            if (is_array($old)) {
                $this->collectIds($old, $needed);
            }
            if (is_array($new)) {
                $this->collectIds($new, $needed);
            }

            $type = is_object($row) ? ($row->auditable_type ?? null) : ($row['auditable_type'] ?? null);
            $id = is_object($row) ? ($row->auditable_id ?? null) : ($row['auditable_id'] ?? null);
            if (is_string($type) && $type !== '' && $id) {
                $records[$type][(int) $id] = true;
            }
        }

        foreach ($needed as $table => $columns) {
            foreach ($columns as $column => $ids) {
                foreach (array_chunk(array_keys($ids), 500) as $chunk) {
                    $values = DB::table($table)
                        ->whereIn('id', $chunk)
                        ->pluck($column, 'id');

                    foreach ($values as $id => $value) {
                        $this->fieldCache[$table][$column][(int) $id] = $value;
                    }
                }
            }
        }

        foreach ($records as $type => $ids) {
            $map = self::RECORD_MAP[$type] ?? null;
            if (! $map) {
                continue;
            }

            foreach (array_chunk(array_keys($ids), 500) as $chunk) {
                if ($type === 'App\\Models\\SupplierInvoice') {
                    $values = DB::table($map['table'])
                        ->whereIn('id', $chunk)
                        ->get(['id', 'pharmacy_inv_no', 'supplier_invoice_no']);
                    foreach ($values as $value) {
                        $number = $value->pharmacy_inv_no ?: $value->supplier_invoice_no;
                        $this->recordCache[$type][(int) $value->id] = $number !== null ? (string) $number : null;
                    }

                    continue;
                }

                $values = DB::table($map['table'])
                    ->whereIn('id', $chunk)
                    ->pluck($map['column'], 'id');

                foreach ($values as $id => $value) {
                    $this->recordCache[$type][(int) $id] = $value !== null ? (string) $value : null;
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, array<string, array<int, bool>>>  $needed
     */
    private function collectIds(array $values, array &$needed, int $depth = 0): void
    {
        if ($depth > 3) {
            return;
        }

        foreach ($values as $field => $value) {
            if (is_string($field) && isset(self::FIELD_MAP[$field]) && $this->isId($value)) {
                $map = self::FIELD_MAP[$field];
                $needed[$map['table']][$map['column']][(int) $value] = true;
            }

            if (is_array($value)) {
                $this->collectIds($value, $needed, $depth + 1);
            }
        }
    }

    private function isId(mixed $value): bool
    {
        return is_int($value)
            ? $value > 0
            : (is_string($value) && ctype_digit($value) && (int) $value > 0);
    }

    public function recordLabel(?string $type, ?int $id): string
    {
        if (! $type || ! $id) {
            return '-';
        }

        $map = self::RECORD_MAP[$type] ?? null;
        if (! $map) {
            return class_basename($type).' #'.$id;
        }

        $value = $this->resolveRecordValue($type, $id, $map);
        if ($value === null || $value === '') {
            return 'Unknown (ID '.$id.')';
        }

        return $map['label'].': '.$value;
    }

    /**
     * @param  array{table: string, column: string, label: string}  $map
     */
    private function resolveRecordValue(string $type, int $id, array $map): ?string
    {
        if (array_key_exists($id, $this->recordCache[$type] ?? [])) {
            return $this->recordCache[$type][$id];
        }

        if ($type === 'App\\Models\\SupplierInvoice') {
            $row = DB::table($map['table'])
                ->where('id', $id)
                ->first(['pharmacy_inv_no', 'supplier_invoice_no']);
            $value = $row ? ($row->pharmacy_inv_no ?: $row->supplier_invoice_no) : null;
            $this->recordCache[$type][$id] = $value !== null ? (string) $value : null;

            return $this->recordCache[$type][$id];
        }

        $value = DB::table($map['table'])
            ->where('id', $id)
            ->value($map['column']);

        $this->recordCache[$type][$id] = $value !== null ? (string) $value : null;

        return $this->recordCache[$type][$id];
    }

    public function formatFieldValue(string $field, mixed $value, int $depth = 0): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            if ($value === []) {
                return '-';
            }

            if ($depth >= 3) {
                return count($value).' item(s)';
            }

            $parts = [];
            foreach ($value as $key => $item) {
                $label = is_int($key) ? '#'.($key + 1) : Audit::fieldLabel((string) $key);
                $parts[] = $label.': '.$this->formatFieldValue((string) $key, $item, $depth + 1);
            }

            return mb_substr(implode('; ', $parts), 0, 1000);
        }

        if (is_object($value)) {
            $value = (string) $value;
        }

        if (isset(self::FIELD_MAP[$field]) && $this->isId($value)) {
            $map = self::FIELD_MAP[$field];
            $name = $this->resolveName($map['table'], $map['column'], (int) $value);

            return $name !== null && $name !== '' ? $name : 'Unknown (ID '.(int) $value.')';
        }

        $string = (string) $value;
        if ($this->looksLikeDate($field, $string)) {
            return $this->formatDate($string);
        }

        return mb_substr($string, 0, 1000);
    }

    private function resolveName(string $table, string $column, int $id): ?string
    {
        if (array_key_exists($id, $this->fieldCache[$table][$column] ?? [])) {
            return $this->fieldCache[$table][$column][$id];
        }

        $value = DB::table($table)->where('id', $id)->value($column);
        $this->fieldCache[$table][$column][$id] = $value !== null ? (string) $value : null;

        return $this->fieldCache[$table][$column][$id];
    }

    private function looksLikeDate(string $field, string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}(?:[T ]\d{2}:\d{2}(?::\d{2})?)?/', $value) === 1) {
            return true;
        }

        $dateFields = [
            'date', 'invoice_date', 'delivery_date', 'payment_date', 'cheque_date',
            'deposit_date', 'exp', 'exp_date', 'expiry_date', 'mfg_date', 'mfd_date',
            'saved_at', 'staff_verified_at', 'created_at', 'updated_at', 'deleted_at',
            'from_date', 'to_date', 'date_from', 'date_to',
        ];

        return in_array($field, $dateFields, true) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1;
    }

    private function formatDate(string $value): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?/', $value, $matches) !== 1) {
            return $value;
        }

        $date = $matches[3].'-'.$matches[2].'-'.$matches[1];
        if (! empty($matches[4])) {
            return $date.' '.$matches[4].':'.$matches[5].':'.($matches[6] ?? '00');
        }

        return $date;
    }
}
