<?php

namespace Tests\Feature;

use App\Http\Middleware\ForceUppercaseInput;
use App\Models\User;
use Illuminate\Http\Request;
use Tests\TestCase;

class ForceUppercaseInputTest extends TestCase
{
    public function test_string_fields_are_uppercased_while_secrets_and_email_are_preserved(): void
    {
        $request = Request::create('/example', 'POST', [
            'name' => 'john doe',
            'address' => ['city' => 'kochi', 'note' => 'near park'],
            'email' => 'Admin@Homeo.Local',
            'work_email' => 'Nurse.Lead@Example.COM',
            'private_email' => 'Private.User@Example.COM',
            'password' => 'Secret123',
            'staff_password' => 'StaffSecret',
            'type' => 'rate',
            'state' => 'draft',
            'timer_status' => 'ended',
            'timer_started_at' => '2026-10-15T10:00:00.000Z',
            'action' => 'transfer',
            'after_action' => 'pay_bill',
            'customer_type' => 'credit',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            'mode' => 'office',
            'transfer_mode' => 'office',
            'from_office_key' => 'main',
            'to_office_key' => 'branch',
            'nav_after_save' => '/customer-invoices/12/edit',
            'redirect_to' => '/customer-invoices/11/edit',
            '_token' => 'abc123token',
        ]);

        $middleware = new ForceUppercaseInput;

        $middleware->handle($request, function (Request $req) {
            $this->assertSame('JOHN DOE', $req->input('name'));
            $this->assertSame('KOCHI', $req->input('address.city'));
            $this->assertSame('NEAR PARK', $req->input('address.note'));
            $this->assertSame('admin@homeo.local', $req->input('email'));
            $this->assertSame('nurse.lead@example.com', $req->input('work_email'));
            $this->assertSame('private.user@example.com', $req->input('private_email'));
            $this->assertSame('Secret123', $req->input('password'));
            $this->assertSame('StaffSecret', $req->input('staff_password'));
            $this->assertSame('rate', $req->input('type'));
            $this->assertSame('draft', $req->input('state'));
            $this->assertSame('ended', $req->input('timer_status'));
            $this->assertSame('2026-10-15T10:00:00.000Z', $req->input('timer_started_at'));
            $this->assertSame('transfer', $req->input('action'));
            $this->assertSame('pay_bill', $req->input('after_action'));
            $this->assertSame('credit', $req->input('customer_type'));
            $this->assertSame('minus', $req->input('gst_type'));
            $this->assertSame('cash', $req->input('payment_mode'));
            $this->assertSame('office', $req->input('mode'));
            $this->assertSame('office', $req->input('transfer_mode'));
            $this->assertSame('main', $req->input('from_office_key'));
            $this->assertSame('branch', $req->input('to_office_key'));
            $this->assertSame('/customer-invoices/12/edit', $req->input('nav_after_save'));
            $this->assertSame('/customer-invoices/11/edit', $req->input('redirect_to'));
            $this->assertSame('abc123token', $req->input('_token'));

            return response('ok');
        });
    }

    public function test_home_layout_includes_force_uppercase_script(): void
    {
        $user = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($user);

        $this->get(route('pharmacy.home'))
            ->assertOk()
            ->assertSee('js/pharmacy/force-uppercase.js', false);
    }

    public function test_force_uppercase_script_skips_password_fields_by_name(): void
    {
        $script = file_get_contents(public_path('js/pharmacy/force-uppercase.js'));

        $this->assertNotFalse($script);
        $this->assertStringContainsString('function isPasswordField', $script);
        $this->assertStringContainsString("key === 'staff_password'", $script);
        $this->assertStringContainsString("key.slice(-9) === '_password'", $script);
        $this->assertStringContainsString('Password managers sometimes rewrite type="password"', $script);
    }
}
