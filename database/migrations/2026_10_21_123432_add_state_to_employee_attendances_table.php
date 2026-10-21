<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_attendances', function (Blueprint $table) {
            $table->string('designation')->nullable()->after('employee_id');
            $table->string('state', 20)->default('pending')->after('notes');
        });

        DB::statement('ALTER TABLE employee_attendances ALTER COLUMN status DROP NOT NULL');
        DB::statement('ALTER TABLE employee_attendances ALTER COLUMN status DROP DEFAULT');
    }

    public function down(): void
    {
        DB::table('employee_attendances')->whereNull('status')->update(['status' => 'present']);
        DB::statement("ALTER TABLE employee_attendances ALTER COLUMN status SET DEFAULT 'present'");
        DB::statement('ALTER TABLE employee_attendances ALTER COLUMN status SET NOT NULL');

        Schema::table('employee_attendances', function (Blueprint $table) {
            $table->dropColumn(['state', 'designation']);
        });
    }
};
