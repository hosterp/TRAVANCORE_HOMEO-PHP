<?php

namespace App\Support\Auditing;

use App\Models\CustomerInvoice;
use App\Models\PharmacyMedicine;
use App\Models\SupplierInvoice;

class AuditContext
{
    /**
     * @var array<int, string|null>
     */
    private static array $medicineNames = [];

    public static function medicineName(?int $id): ?string
    {
        if (! $id) {
            return null;
        }

        if (! array_key_exists($id, self::$medicineNames)) {
            self::$medicineNames[$id] = PharmacyMedicine::query()->whereKey($id)->value('name');
        }

        return self::$medicineNames[$id];
    }

    /**
     * @var array<int, array{number: string, module: string}>
     */
    private static array $customerInvoices = [];

    /**
     * @var array<int, array{number: string, module: string}>
     */
    private static array $supplierInvoices = [];

    /**
     * @return array{number?: string, module?: string}
     */
    public static function customerInvoice(?int $id): array
    {
        if (! $id) {
            return [];
        }

        if (! isset(self::$customerInvoices[$id])) {
            $invoice = CustomerInvoice::query()->find($id, [
                'id', 'invoice_number', 'sequence_name',
                'is_credit_note', 'is_debit_note', 'is_packing_invoice',
                'is_quotation_invoice', 'is_holding_invoice', 'is_b2b_invoice',
            ]);

            self::$customerInvoices[$id] = $invoice ? [
                'number' => $invoice->displayNumber(),
                'module' => $invoice->auditModule(),
            ] : [];
        }

        return self::$customerInvoices[$id];
    }

    /**
     * @return array{number?: string, module?: string}
     */
    public static function supplierInvoice(?int $id): array
    {
        if (! $id) {
            return [];
        }

        if (! isset(self::$supplierInvoices[$id])) {
            $invoice = SupplierInvoice::query()->find($id, [
                'id', 'pharmacy_inv_no', 'supplier_invoice_no',
            ]);

            self::$supplierInvoices[$id] = $invoice ? [
                'number' => $invoice->displayNumber(),
                'module' => 'supplier_invoice',
            ] : [];
        }

        return self::$supplierInvoices[$id];
    }
}
