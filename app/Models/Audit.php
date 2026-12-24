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

    public function getModuleLabelAttribute(): string
    {
        $module = (string) ($this->module ?? '');

        return self::MODULE_LABELS[$module] ?? ($module !== '' ? ucwords(str_replace('_', ' ', $module)) : 'General');
    }

    public function getActionLabelAttribute(): string
    {
        return match ((string) $this->event) {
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
            default => ucwords(str_replace('_', ' ', (string) $this->event)),
        };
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
