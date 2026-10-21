<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EmployeeAttendanceMenuTest extends TestCase
{
    use DatabaseTransactions;

    public function test_main_menu_includes_employee_attendance_submenu(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Employee Attendance');
        $home->assertSee('>Employees</a>', false);
        $home->assertSee('>Attendance Marking</a>', false);
        $home->assertSee('>Monthly Attendance Report</a>', false);
        $home->assertSee(route('employees.index'), false);
        $home->assertSee(route('attendance-marking.index'), false);
        $home->assertSee(route('monthly-attendance-report.index'), false);
    }

    public function test_employees_kanban_page_loads(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        Employee::query()->create([
            'name' => 'ADMIN1',
            'email' => 'admin1@example.com',
            'phone' => '9999999999',
            'department' => 'Administration',
            'active' => true,
        ]);

        $this->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Employees')
            ->assertSee('Department')
            ->assertSee('New')
            ->assertSee('ADMIN1')
            ->assertSee('Administration');
    }

    public function test_attendance_marking_and_monthly_report_pages_load(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('attendance-marking.index'))
            ->assertOk()
            ->assertSee('Attendance Marking')
            ->assertSee('Load Employees');

        $this->get(route('monthly-attendance-report.index'))
            ->assertOk()
            ->assertSee('Monthly Attendance Report')
            ->assertSee('Approved Only?')
            ->assertSee('View');
    }
}
