<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EmployeeFormFieldsTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAdmin(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        return $user;
    }

    public function test_employee_form_shows_odoo_style_fields(): void
    {
        $this->actingAdmin();

        $this->get(route('employees.create'))
            ->assertOk()
            ->assertSee('Work Mobile')
            ->assertSee('Work Phone')
            ->assertSee('Work Email')
            ->assertSee('Department')
            ->assertSee('Job Position')
            ->assertSee('Manager')
            ->assertSee('Coach')
            ->assertSee('Resume')
            ->assertSee('Work Information')
            ->assertSee('Private Information')
            ->assertSee('HR Settings')
            ->assertSee('name="work_mobile"', false)
            ->assertSee('name="manager_id"', false)
            ->assertSee('name="experiences[0][description]"', false);
    }

    public function test_employee_can_be_saved_with_odoo_fields_and_resume_lines(): void
    {
        $this->actingAdmin();

        $manager = Employee::query()->create([
            'name' => 'Manager One',
            'department' => 'Administration',
            'active' => true,
        ]);

        $response = $this->post(route('employees.store'), [
            'name' => 'ADMIN1',
            'work_mobile' => '9999999999',
            'work_phone' => '0484123456',
            'work_email' => 'admin1@example.com',
            'department' => 'Administration',
            'job_position' => 'Pharmacist',
            'tags' => 'senior',
            'manager_id' => $manager->id,
            'coach_id' => $manager->id,
            'company_name' => 'ATHURASRAMAM HOMOEO MEDICALS',
            'work_location' => 'Head Office',
            'private_city' => 'Kollam',
            'gender' => 'Male',
            'employee_type' => 'Employee',
            'badge_id' => 'BADGE-1',
            'active' => '1',
            'experiences' => [
                [
                    'date_start' => '2026-08-14',
                    'date_end' => null,
                    'description' => 'ATHURASRAMAM HOMOEO MEDICALS',
                ],
            ],
            'skills' => [
                ['name' => 'Dispensing', 'level' => 'Expert'],
            ],
        ]);

        $employee = Employee::query()->where('name', 'ADMIN1')->first();
        $this->assertNotNull($employee);
        $response->assertRedirect(route('employees.edit', $employee));

        $this->assertSame('admin1@example.com', $employee->work_email);
        $this->assertSame('admin1@example.com', $employee->email);
        $this->assertSame('9999999999', $employee->work_mobile);
        // ForceUppercaseInput uppercases text masters; emails stay lowercase.
        $this->assertSame('PHARMACIST', $employee->job_position);
        $this->assertSame($manager->id, $employee->manager_id);
        $this->assertSame('ATHURASRAMAM HOMOEO MEDICALS', $employee->company_name);
        $this->assertSame('KOLLAM', $employee->private_city);
        $this->assertSame('BADGE-1', $employee->badge_id);

        $this->assertDatabaseHas('employee_experiences', [
            'employee_id' => $employee->id,
            'description' => 'ATHURASRAMAM HOMOEO MEDICALS',
        ]);
        $this->assertDatabaseHas('employee_skills', [
            'employee_id' => $employee->id,
            'name' => 'DISPENSING',
            'level' => 'EXPERT',
        ]);

        $this->get(route('employees.edit', $employee))
            ->assertOk()
            ->assertSee('ADMIN1')
            ->assertSee('ATHURASRAMAM HOMOEO MEDICALS')
            ->assertSee('DISPENSING');
    }
}
