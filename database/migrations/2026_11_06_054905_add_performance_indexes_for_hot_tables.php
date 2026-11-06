<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for hot list/filter/report paths (invoice, payment, stock).
     */
    public function up(): void
    {
        $this->addIndexes('customer_invoices', [
            'customer_invoices_customer_id_index' => ['pharmacy_customer_id'],
            'customer_invoices_invoice_date_index' => ['invoice_date'],
            'customer_invoices_state_index' => ['state'],
            'customer_invoices_payment_state_index' => ['payment_state'],
            'customer_invoices_holding_packing_quotation_index' => [
                'is_holding_invoice',
                'is_packing_invoice',
                'is_quotation_invoice',
            ],
            'customer_invoices_state_date_index' => ['state', 'invoice_date'],
        ]);

        $this->addIndexes('customer_invoice_lines', [
            'customer_invoice_lines_invoice_id_index' => ['customer_invoice_id'],
            'customer_invoice_lines_medicine_id_index' => ['medicine_id'],
        ]);

        $this->addIndexes('supplier_invoices', [
            'supplier_invoices_supplier_id_index' => ['pharmacy_supplier_id'],
            'supplier_invoices_invoice_date_index' => ['invoice_date'],
            'supplier_invoices_state_index' => ['state'],
        ]);

        $this->addIndexes('supplier_invoice_lines', [
            'supplier_invoice_lines_invoice_id_index' => ['supplier_invoice_id'],
            'supplier_invoice_lines_medicine_id_index' => ['medicine_id'],
        ]);

        $this->addIndexes('partner_payments', [
            'partner_payments_customer_id_index' => ['pharmacy_customer_id'],
            'partner_payments_date_index' => ['date'],
            'partner_payments_state_index' => ['state'],
            'partner_payments_state_date_index' => ['state', 'date'],
        ]);

        $this->addIndexes('partner_payment_lines', [
            'partner_payment_lines_payment_id_index' => ['partner_payment_id'],
            'partner_payment_lines_invoice_id_index' => ['customer_invoice_id'],
        ]);

        $this->addIndexes('entry_stocks', [
            'entry_stocks_medicine_id_index' => ['medicine_id'],
            'entry_stocks_company_id_index' => ['company_id'],
        ]);

        $this->addIndexes('cheque_entries', [
            'cheque_entries_deposit_date_state_index' => ['deposit_date', 'state'],
            'cheque_entries_customer_id_index' => ['pharmacy_customer_id'],
        ]);
    }

    public function down(): void
    {
        $this->dropIndexes('customer_invoices', [
            'customer_invoices_customer_id_index',
            'customer_invoices_invoice_date_index',
            'customer_invoices_state_index',
            'customer_invoices_payment_state_index',
            'customer_invoices_holding_packing_quotation_index',
            'customer_invoices_state_date_index',
        ]);

        $this->dropIndexes('customer_invoice_lines', [
            'customer_invoice_lines_invoice_id_index',
            'customer_invoice_lines_medicine_id_index',
        ]);

        $this->dropIndexes('supplier_invoices', [
            'supplier_invoices_supplier_id_index',
            'supplier_invoices_invoice_date_index',
            'supplier_invoices_state_index',
        ]);

        $this->dropIndexes('supplier_invoice_lines', [
            'supplier_invoice_lines_invoice_id_index',
            'supplier_invoice_lines_medicine_id_index',
        ]);

        $this->dropIndexes('partner_payments', [
            'partner_payments_customer_id_index',
            'partner_payments_date_index',
            'partner_payments_state_index',
            'partner_payments_state_date_index',
        ]);

        $this->dropIndexes('partner_payment_lines', [
            'partner_payment_lines_payment_id_index',
            'partner_payment_lines_invoice_id_index',
        ]);

        $this->dropIndexes('entry_stocks', [
            'entry_stocks_medicine_id_index',
            'entry_stocks_company_id_index',
        ]);

        $this->dropIndexes('cheque_entries', [
            'cheque_entries_deposit_date_state_index',
            'cheque_entries_customer_id_index',
        ]);
    }

    /**
     * @param  array<string, list<string>>  $indexes
     */
    private function addIndexes(string $table, array $indexes): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existing = collect(Schema::getIndexes($table))
            ->mapWithKeys(fn (array $index): array => [($index['name'] ?? '') => $index['columns'] ?? []]);

        Schema::table($table, function (Blueprint $blueprint) use ($indexes, $existing, $table): void {
            foreach ($indexes as $name => $columns) {
                if ($existing->has($name)) {
                    continue;
                }

                $missingColumn = collect($columns)->first(fn (string $column): bool => ! Schema::hasColumn($table, $column));
                if ($missingColumn !== null) {
                    continue;
                }

                $duplicate = $existing->contains(fn (array $cols): bool => $cols === $columns);
                if ($duplicate) {
                    continue;
                }

                $blueprint->index($columns, $name);
            }
        });
    }

    /**
     * @param  list<string>  $names
     */
    private function dropIndexes(string $table, array $names): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existing = collect(Schema::getIndexes($table))->pluck('name')->filter()->all();

        Schema::table($table, function (Blueprint $blueprint) use ($names, $existing): void {
            foreach ($names as $name) {
                if (in_array($name, $existing, true)) {
                    $blueprint->dropIndex($name);
                }
            }
        });
    }
};
