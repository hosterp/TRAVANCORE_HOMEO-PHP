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
            'password' => 'Secret123',
            'staff_password' => 'StaffSecret',
            'type' => 'rate',
            'state' => 'draft',
            'action' => 'transfer',
            'after_action' => 'pay_bill',
            'customer_type' => 'credit',
            'gst_type' => 'minus',
            'payment_mode' => 'cash',
            '_token' => 'abc123token',
        ]);

        $middleware = new ForceUppercaseInput;

        $middleware->handle($request, function (Request $req) {
            $this->assertSame('JOHN DOE', $req->input('name'));
            $this->assertSame('KOCHI', $req->input('address.city'));
            $this->assertSame('NEAR PARK', $req->input('address.note'));
            $this->assertSame('Admin@Homeo.Local', $req->input('email'));
            $this->assertSame('Secret123', $req->input('password'));
            $this->assertSame('StaffSecret', $req->input('staff_password'));
            $this->assertSame('rate', $req->input('type'));
            $this->assertSame('draft', $req->input('state'));
            $this->assertSame('transfer', $req->input('action'));
            $this->assertSame('pay_bill', $req->input('after_action'));
            $this->assertSame('credit', $req->input('customer_type'));
            $this->assertSame('minus', $req->input('gst_type'));
            $this->assertSame('cash', $req->input('payment_mode'));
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
}
