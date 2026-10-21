<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MonthlyAttendanceReportWizardTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAdmin(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        return $user;
    }

    public function test_wizard_shows_odoo_fields_and_actions(): void
    {
        $this->actingAdmin();

        $this->get(route('monthly-attendance-report.index'))
            ->assertOk()
            ->assertSee('Monthly Attendance Report')
            ->assertSee('Month')
            ->assertSee('Year')
            ->assertSee('Employee')
            ->assertSee('Approved Only?')
            ->assertSee('>View</button>', false)
            ->assertSee('>Print</button>', false)
            ->assertSee('>Cancel</a>', false)
            ->assertSee(route('monthly-attendance-report.view'), false)
            ->assertSee(route('monthly-attendance-report.print'), false);
    }

    public function test_view_report_filters_approved_attendance(): void
    {
        $this->actingAdmin();

        $employee = Employee::query()->create([
            'name' => 'Report Emp',
            'department' => 'Administration',
            'active' => true,
        ]);

        EmployeeAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2099-10-05',
            'status' => 'present',
            'state' => 'approved',
        ]);

        EmployeeAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2099-10-06',
            'status' => 'absent',
            'state' => 'pending',
        ]);

        $response = $this->get(route('monthly-attendance-report.view', [
            'month' => 10,
            'year' => 2099,
            'employee_id' => $employee->id,
            'approved_only' => 1,
        ]));

        $response
            ->assertOk()
            ->assertSee('Report Emp')
            ->assertSee('October 2099')
            ->assertSee('Approved only')
            ->assertSee('>P</td>', false)
            ->assertSee('FP')
            ->assertSee('HP')
            ->assertSee('AB');

        $this->assertStringNotContainsString('>A</td>', $response->getContent());
    }

    public function test_print_report_matches_odoo_document_layout(): void
    {
        $this->actingAdmin();

        $this->get(route('monthly-attendance-report.print', [
            'month' => 10,
            'year' => 2099,
            'approved_only' => 1,
        ]))
            ->assertOk()
            ->assertSee('Monthly Attendance Report')
            ->assertSee('October 2099 | Approved only')
            ->assertSee('P = Full Present | H = Half Present | A = Absent')
            ->assertSee('Employee')
            ->assertSee('Designation')
            ->assertSee('FP')
            ->assertSee('HP')
            ->assertSee('AB')
            ->assertSee('Days')
            ->assertSee('No attendance markings found for this month.');
    }
}
