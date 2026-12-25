<?php

namespace App\Models;

use App\Support\Auditing\AuditQueue;
use Illuminate\Database\Eloquent\Builder;
use OwenIt\Auditing\Models\Audit as BaseAudit;

class Audit extends BaseAudit
{
    public const MODULE_LABELS = [
        'auth' => 'Login / Logout',
        'customer_invoice' => 'Customer Invoice',
        'customer_invoice_line' => 'Customer Invoice Item',
        'b2b_invoice' => 'B2B Invoice',
        'holding_invoice' => 'Holding Invoice',
        'packing_slip' => 'Packing Slip',
        'quotation' => 'Quotation',
        'credit_note' => 'Credit Note',
        'debit_note' => 'Debit Note',
        'supplier_invoice' => 'Supplier Invoice',
        'supplier_invoice_line' => 'Supplier Invoice Item',
        'purchase_order' => 'Purchase Order',
        'purchase_order_line' => 'Purchase Order Item',
        'partner_payment' => 'Customer Payment',
        'partner_payment_line' => 'Customer Payment Line',
        'cheque_entry' => 'Cheque Entry',
        'customer' => 'Customer',
        'supplier' => 'Supplier',
        'product' => 'Product / Medicine',
        'user' => 'User',
        'stock' => 'Stock',
        'entry_stock' => 'Stock Batch',
        'stock_in' => 'Stock In',
        'stock_transfer' => 'Stock Transfer',
        'reports' => 'Report / Print / Export',
        'enquiry' => 'Enquiry',
        'expense_book' => 'Expense Book',
        'employee' => 'Employee',
        'attendance' => 'Attendance',
        'master' => 'Master',
        'pharmacy_customer' => 'Customer',
        'pharmacy_supplier' => 'Supplier',
        'pharmacy_medicine' => 'Product / Medicine',
        'pharmacy_potency' => 'Potency',
        'pharmacy_packing' => 'Packing',
        'pharmacy_company' => 'Company',
        'pharmacy_group' => 'Group',
        'pharmacy_rack' => 'Rack',
        'pharmacy_stock_location' => 'Stock Location',
        'pharmacy_doctor' => 'Doctor',
        'pharmacy_responsible' => 'Responsible Person',
        'pharmacy_stock_in' => 'Stock In',
        'pharmacy_stock_in_line' => 'Stock In Item',
        'pharmacy_stock_transfer' => 'Stock Transfer',
        'pharmacy_stock_transfer_line' => 'Stock Transfer Item',
        'pharmacy_enquiry' => 'Enquiry',
        'pharmacy_enquiry_line' => 'Enquiry Item',
        'pharmacy_expense_book' => 'Expense Book',
        'pharmacy_expense_book_line' => 'Expense Book Item',
        'pharmacy_expense_type' => 'Expense Type',
        'employee_attendance' => 'Attendance',
        'customer_discount' => 'Customer Discount',
        'customer_group_discount' => 'Customer Group Discount',
        'supplier_discount' => 'Supplier Discount',
        'supplier_additional_discount' => 'Supplier Additional Discount',
        'bank_detail' => 'Bank Detail',
        'fiscal_year' => 'Fiscal Year',
        'account_period' => 'Account Period',
    ];

    /**
     * True while the queued job writes rows (prevents re-queueing).
     */
    public static bool $writingFromQueue = false;

    protected $casts = [
        'old_values' => 'json',
        'new_values' => 'json',
    ];

    protected static function booted(): void
    {
        static::creating(function (Audit $audit): ?bool {
            if (static::$writingFromQueue || ! config('audit.queue.defer', false)) {
                return null;
            }

            AuditQueue::push($audit->getAttributes());

            return false;
        });
    }

    public static function isEnabled(): bool
    {
        return (bool) config('audit.enabled', true);
    }

    public static function extraEnabled(): bool
    {
        return (bool) config('audit.extra_enabled', false);
    }

    public static function clickEnabled(): bool
    {
        return (bool) config('audit.click_enabled', false);
    }

    public static function moduleLabel(string $module): string
    {
        return self::MODULE_LABELS[$module] ?? ($module !== '' ? ucwords(str_replace('_', ' ', $module)) : 'General');
    }

    public static function labelForEvent(string $event): string
    {
        return match ($event) {
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
            'restored' => 'Restored',
            'login' => 'Login',
            'logout' => 'Logout',
            'failed_login' => 'Failed Login',
            'view_report' => 'View Report',
            'print_report' => 'Print Report',
            'export_report' => 'Export Report',
            'stock_in' => 'Stock Added',
            'stock_out' => 'Stock Reduced',
            'stock_transfer' => 'Stock Transfer',
            'stock_delete' => 'Stock Batch Deleted',
            'stock_create' => 'Stock Batch Created',
            'stock_hold_clear' => 'Hold Qty Cleared',
            'discard' => 'Discard',
            'cancel' => 'Cancel',
            'post' => 'Post',
            'pay' => 'Pay',
            'hold' => 'Hold',
            'verify' => 'Verify',
            'delete' => 'Delete',
            'save' => 'Save',
            'update' => 'Update',
            'print' => 'Print (F10)',
            'export' => 'Export',
            'click' => 'Button / Shortcut',
            'credit_pay' => 'Credit Pay',
            'back' => 'Back',
            'back_draft_removed' => 'Back (empty draft removed)',
            'empty_draft_removed' => 'Empty draft removed automatically',
            default => ucwords(str_replace('_', ' ', $event)),
        };
    }

    public static function fieldLabel(string $field): string
    {
        $labels = [
            'invoice_number' => 'Invoice Number',
            'invoice_date' => 'Invoice Date',
            'customer_name' => 'Customer',
            'supplier_name' => 'Supplier',
            'medicine_name' => 'Product',
            'medicine_id' => 'Product',
            'potency_id' => 'Potency',
            'packing_id' => 'Packing',
            'company_id' => 'Company',
            'group_id' => 'Group',
            'batch' => 'Batch',
            'qty' => 'Quantity',
            'quantity' => 'Quantity',
            'mrp' => 'MRP',
            'discount' => 'Discount',
            'discount_percent' => 'Discount %',
            'tax_percent' => 'GST %',
            'gst_percent' => 'GST %',
            'grand_total' => 'Amount',
            'total' => 'Total',
            'subtotal' => 'Subtotal',
            'balance' => 'Balance',
            'state' => 'Status',
            'status' => 'Status',
            'payment_state' => 'Payment Status',
            'payment_mode' => 'Payment Mode',
            'payment_date' => 'Payment Date',
            'reference' => 'Reference',
            'reason' => 'Reason',
            'qty_before' => 'Stock Before',
            'qty_after' => 'Stock After',
            'qty_change' => 'Stock Change',
            'hold_qty' => 'Hold Quantity',
            'product' => 'Product',
            'report' => 'Report',
            'filters' => 'Filters',
            'route' => 'Page',
            'email' => 'Email',
            'guard' => 'Login Type',
            'remember' => 'Remember Me',
            'name' => 'Name',
            'phone' => 'Phone',
            'address' => 'Address',
            'billed_by' => 'Billed By',
            'verified_by' => 'Verified By',
            'created_by' => 'Created By',
            'updated_by' => 'Updated By',
            'pharmacy_customer_id' => 'Customer',
            'customer_id' => 'Customer',
            'pharmacy_supplier_id' => 'Supplier',
            'supplier_id' => 'Supplier',
            'pharmacy_doctor_id' => 'Doctor',
            'doctor_id' => 'Doctor',
            'responsible_person_id' => 'Responsible Person',
            'rack_id' => 'Rack',
            'from_rack_id' => 'From Rack',
            'to_rack_id' => 'To Rack',
            'entry_stock_id' => 'Batch',
            'saved_at' => 'Saved At',
            'staff_verified_at' => 'Verified At',
            'discount_category_id' => 'Discount Category',
            'pharmacy_group_id' => 'Group',
            'input_type' => 'Input',
            'shortcut_key' => 'Key',
        ];

        return $labels[$field] ?? ucwords(str_replace(['_', '.'], ' ', $field));
    }

    public static function formatValue(mixed $value, int $depth = 0): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            if ($value === []) {
                return '—';
            }

            if ($depth >= 3) {
                return count($value).' item(s)';
            }

            $parts = [];
            foreach ($value as $key => $item) {
                $label = is_int($key) ? '#'.($key + 1) : self::fieldLabel((string) $key);
                $parts[] = $label.': '.self::formatValue($item, $depth + 1);
            }

            return mb_substr(implode('; ', $parts), 0, 1000);
        }

        if (is_object($value)) {
            return mb_substr((string) $value, 0, 1000);
        }

        return mb_substr((string) $value, 0, 1000);
    }

    public function getModuleLabelAttribute(): string
    {
        return self::moduleLabel((string) ($this->module ?? ''));
    }

    public function getActionLabelAttribute(): string
    {
        return self::labelForEvent((string) $this->event);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(! empty($filters['from']), fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->when(! empty($filters['user_id']), fn (Builder $q) => $q->where('user_id', (int) $filters['user_id']))
            ->when(! empty($filters['module']), fn (Builder $q) => $q->where('module', $filters['module']))
            ->when(! empty($filters['action']), fn (Builder $q) => $q->where('event', $filters['action']))
            ->when(! empty($filters['invoice_number']), fn (Builder $q) => $q->where('invoice_number', 'like', '%'.$filters['invoice_number'].'%'));
    }
}
