<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // utf8mb4_unicode_ci is a PAD SPACE collation, so MySQL treats
        // "ANU", "ANU " and "ANU  " as equal. The NO PAD 0900 collation keeps
        // trailing spaces significant while remaining case-insensitive.
        DB::statement(
            'ALTER TABLE pharmacy_customers '
            .'MODIFY COLUMN name VARCHAR(255) CHARACTER SET utf8mb4 '
            .'COLLATE utf8mb4_0900_ai_ci NOT NULL'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement(
            'ALTER TABLE pharmacy_customers '
            .'MODIFY COLUMN name VARCHAR(255) CHARACTER SET utf8mb4 '
            .'COLLATE utf8mb4_unicode_ci NOT NULL'
        );
    }
};
