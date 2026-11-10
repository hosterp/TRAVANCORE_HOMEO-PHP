<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDesignation = Schema::hasColumn('employee_attendances', 'designation');
        $hasState = Schema::hasColumn('employee_attendances', 'state');

        if (! $hasDesignation || ! $hasState) {
            Schema::table('employee_attendances', function (Blueprint $table) use ($hasDesignation, $hasState) {
                if (! $hasDesignation) {
                    $table->string('designation')->nullable()->after('employee_id');
                }

                if (! $hasState) {
                    $table->string('state', 20)->default('pending')->after('notes');
                }
            });
        }

        // Make status nullable and drop its default (Postgres-only ALTER COLUMN syntax fails on MySQL).
        Schema::table('employee_attendances', function (Blueprint $table) {
            $table->string('status', 32)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('employee_attendances')->whereNull('status')->update(['status' => 'present']);

        Schema::table('employee_attendances', function (Blueprint $table) {
            $table->string('status', 32)->default('present')->nullable(false)->change();
        });

        $columns = array_values(array_filter([
            Schema::hasColumn('employee_attendances', 'state') ? 'state' : null,
            Schema::hasColumn('employee_attendances', 'designation') ? 'designation' : null,
        ]));

        if ($columns !== []) {
            Schema::table('employee_attendances', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
