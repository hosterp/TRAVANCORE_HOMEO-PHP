<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('work_mobile')->nullable()->after('phone');
            $table->string('work_phone')->nullable()->after('work_mobile');
            $table->string('work_email')->nullable()->after('work_phone');
            $table->string('job_position')->nullable()->after('job_title');
            $table->string('tags')->nullable()->after('job_position');
            $table->foreignId('manager_id')->nullable()->after('tags')->constrained('employees')->nullOnDelete();
            $table->foreignId('coach_id')->nullable()->after('manager_id')->constrained('employees')->nullOnDelete();

            $table->string('work_address')->nullable();
            $table->string('work_location')->nullable();
            $table->string('company_name')->nullable();
            $table->string('timezone')->nullable();

            $table->string('private_street')->nullable();
            $table->string('private_city')->nullable();
            $table->string('private_state')->nullable();
            $table->string('private_zip')->nullable();
            $table->string('private_country')->nullable();
            $table->string('private_email')->nullable();
            $table->string('private_phone')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->string('emergency_phone')->nullable();
            $table->string('gender', 20)->nullable();
            $table->date('birthday')->nullable();
            $table->string('marital_status', 40)->nullable();
            $table->unsignedTinyInteger('children')->nullable();
            $table->string('nationality')->nullable();
            $table->string('identification_id')->nullable();
            $table->string('passport_id')->nullable();

            $table->string('employee_type', 40)->nullable();
            $table->string('badge_id')->nullable();
            $table->string('pin_code', 20)->nullable();
            $table->text('hr_notes')->nullable();
        });

        DB::table('employees')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('employees')->where('id', $row->id)->update([
                    'work_email' => $row->email,
                    'work_mobile' => $row->phone,
                    'job_position' => $row->job_title,
                ]);
            }
        });

        Schema::create('employee_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date_start')->nullable();
            $table->date('date_end')->nullable();
            $table->string('description');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('employee_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('level')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_skills');
        Schema::dropIfExists('employee_experiences');

        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
            $table->dropConstrainedForeignId('coach_id');
            $table->dropColumn([
                'work_mobile',
                'work_phone',
                'work_email',
                'job_position',
                'tags',
                'work_address',
                'work_location',
                'company_name',
                'timezone',
                'private_street',
                'private_city',
                'private_state',
                'private_zip',
                'private_country',
                'private_email',
                'private_phone',
                'emergency_contact',
                'emergency_phone',
                'gender',
                'birthday',
                'marital_status',
                'children',
                'nationality',
                'identification_id',
                'passport_id',
                'employee_type',
                'badge_id',
                'pin_code',
                'hr_notes',
            ]);
        });
    }
};
