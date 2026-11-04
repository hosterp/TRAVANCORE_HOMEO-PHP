<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_invoice_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('supplier_invoice_lines', 'medicine_name')) {
                $table->string('medicine_name')->nullable()->after('medicine_id');
            }
            if (! Schema::hasColumn('supplier_invoice_lines', 'potency_name')) {
                $table->string('potency_name')->nullable()->after('potency_id');
            }
            if (! Schema::hasColumn('supplier_invoice_lines', 'packing_name')) {
                $table->string('packing_name')->nullable()->after('packing_id');
            }
            if (! Schema::hasColumn('supplier_invoice_lines', 'company_name')) {
                $table->string('company_name')->nullable()->after('company_id');
            }
            if (! Schema::hasColumn('supplier_invoice_lines', 'group_name')) {
                $table->string('group_name')->nullable()->after('group_id');
            }
            if (! Schema::hasColumn('supplier_invoice_lines', 'rack_name')) {
                $table->string('rack_name')->nullable()->after('rack_id');
            }
        });

        $this->backfillNames('medicine_id', 'medicine_name', 'pharmacy_medicines');
        $this->backfillNames('potency_id', 'potency_name', 'pharmacy_potencies');
        $this->backfillNames('packing_id', 'packing_name', 'pharmacy_packings');
        $this->backfillNames('company_id', 'company_name', 'pharmacy_companies');
        $this->backfillNames('group_id', 'group_name', 'pharmacy_groups');
        $this->backfillNames('rack_id', 'rack_name', 'pharmacy_racks');
    }

    public function down(): void
    {
        Schema::table('supplier_invoice_lines', function (Blueprint $table) {
            $columns = collect([
                'medicine_name',
                'potency_name',
                'packing_name',
                'company_name',
                'group_name',
                'rack_name',
            ])->filter(fn (string $column) => Schema::hasColumn('supplier_invoice_lines', $column))->all();

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    private function backfillNames(string $idColumn, string $nameColumn, string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable('supplier_invoice_lines')) {
            return;
        }

        if (! Schema::hasColumn('supplier_invoice_lines', $nameColumn)) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement("
                UPDATE supplier_invoice_lines AS sil
                SET {$nameColumn} = master.name
                FROM {$table} AS master
                WHERE master.id = sil.{$idColumn}
                  AND sil.{$idColumn} IS NOT NULL
                  AND (sil.{$nameColumn} IS NULL OR sil.{$nameColumn} = '')
            ");

            return;
        }

        if ($driver === 'mysql') {
            DB::statement("
                UPDATE supplier_invoice_lines AS sil
                INNER JOIN {$table} AS master ON master.id = sil.{$idColumn}
                SET sil.{$nameColumn} = master.name
                WHERE sil.{$idColumn} IS NOT NULL
                  AND (sil.{$nameColumn} IS NULL OR sil.{$nameColumn} = '')
            ");

            return;
        }

        $rows = DB::table('supplier_invoice_lines')
            ->whereNotNull($idColumn)
            ->where(function ($q) use ($nameColumn): void {
                $q->whereNull($nameColumn)->orWhere($nameColumn, '');
            })
            ->get(['id', $idColumn]);

        foreach ($rows as $row) {
            $name = DB::table($table)->where('id', $row->{$idColumn})->value('name');
            if (filled($name)) {
                DB::table('supplier_invoice_lines')->where('id', $row->id)->update([
                    $nameColumn => $name,
                ]);
            }
        }
    }
};
