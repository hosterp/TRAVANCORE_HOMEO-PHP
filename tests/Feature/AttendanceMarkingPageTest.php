<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AttendanceMarkingPageTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAdmin(): User
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        return $user;
    }

    public function test_attendance_marking_page_shows_odoo_layout(): void
    {
        $this->actingAdmin();

        $this->get(route('attendance-marking.index'))
            ->assertOk()
            ->assertSee('Load Employees')
            ->assertSee('Approve All')
            ->assertSee('PRESENT')
            ->assertSee('HALF DAY')
            ->assertSee('ABSENT')
            ->assertSee('Full Present')
            ->assertSee('Half Present')
            ->assertSee('Add a line')
            ->assertSee('Pending')
            ->assertSee('Reference');
    }

    public function test_load_employees_marks_and_approve_flow(): void
    {
        $this->actingAdmin();

        $employee = Employee::query()->create([
            'name' => 'ADMIN1',
            'department' => 'Administration',
            'job_position' => 'Pharmacist',
            'active' => true,
        ]);

        $date = '2099-01-15';

        $this->post(route('attendance-marking.load-employees'), ['date' => $date])
            ->assertRedirect(route('attendance-marking.index', ['date' => $date]));

        $line = EmployeeAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $date)
            ->first();

        $this->assertNotNull($line);
        $this->assertSame('pending', $line->state);
        $this->assertNull($line->status);

        $this->get(route('attendance-marking.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('ADMIN1')
            ->assertSee('Pharmacist')
            ->assertSee('Attendance Marking - 15/01/2099');

        $this->post(route('attendance-marking.store'), [
            'date' => $date,
            'rows' => [
                [
                    'id' => $line->id,
                    'employee_id' => $employee->id,
                    'designation' => 'Pharmacist',
                    'status' => 'present',
                    'notes' => 'On time',
                ],
            ],
        ])->assertRedirect(route('attendance-marking.index', ['date' => $date]));

        $line->refresh();
        $this->assertSame('present', $line->status);
        $this->assertSame('ON TIME', $line->notes);

        $this->post(route('attendance-marking.store'), [
            'date' => $date,
            '_action' => 'approve_all',
            'rows' => [
                [
                    'id' => $line->id,
                    'employee_id' => $employee->id,
                    'designation' => 'Pharmacist',
                    'status' => 'present',
                    'notes' => 'On time',
                ],
            ],
        ])->assertRedirect(route('attendance-marking.index', ['date' => $date]));

        $line->refresh();
        $this->assertSame('approved', $line->state);
        $this->assertSame('present', $line->status);

        $this->get(route('attendance-marking.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('id="count-present">1</div>', false)
            ->assertSee('Approved');
    }

    public function test_approve_all_saves_checkbox_marks_before_approving(): void
    {
        $this->actingAdmin();

        $employee = Employee::query()->create([
            'name' => 'Mark Emp',
            'department' => 'Sales',
            'active' => true,
        ]);

        $date = '2099-02-20';

        $line = EmployeeAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'status' => null,
            'state' => 'pending',
        ]);

        $this->post(route('attendance-marking.store'), [
            'date' => $date,
            '_action' => 'approve_all',
            'rows' => [
                [
                    'id' => $line->id,
                    'employee_id' => $employee->id,
                    'designation' => 'Sales',
                    'status' => 'half_day',
                    'notes' => 'Morning only',
                ],
            ],
        ])->assertRedirect(route('attendance-marking.index', ['date' => $date]));

        $line->refresh();
        $this->assertSame('half_day', $line->status);
        $this->assertSame('approved', $line->state);
        $this->assertSame('MORNING ONLY', $line->notes);

        $this->get(route('attendance-marking.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('id="count-half">1</div>', false)
            ->assertSee('checked', false);
    }

    public function test_save_keeps_checkbox_marks_and_counts_with_action_field(): void
    {
        $this->actingAdmin();

        $employee = Employee::query()->create([
            'name' => 'James Save',
            'department' => 'Administration',
            'active' => true,
        ]);

        $date = '2099-03-02';

        $line = EmployeeAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'status' => null,
            'state' => 'pending',
        ]);

        $this->from(route('attendance-marking.index', ['date' => $date]))
            ->post(route('attendance-marking.store'), [
                'date' => $date,
                '_action' => 'save',
                'rows' => [
                    [
                        'id' => $line->id,
                        'employee_id' => $employee->id,
                        'designation' => '',
                        'status' => 'present',
                        'notes' => '',
                        '_delete' => '0',
                    ],
                ],
            ])
            ->assertRedirect(route('attendance-marking.index', ['date' => $date]))
            ->assertSessionDoesntHaveErrors();

        $line->refresh();
        $this->assertSame('present', $line->status);
        $this->assertSame('pending', $line->state);

        $this->get(route('attendance-marking.index', ['date' => $date]))
            ->assertOk()
            ->assertDontSee('The selected action is invalid.')
            ->assertSee('id="count-present">1</div>', false)
            ->assertSee('data-status="present"', false)
            ->assertSee('checked', false);
    }
}
