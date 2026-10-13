<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserMasterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_master_menu_lists_and_creates_user(): void
    {
        $admin = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($admin);

        $home = $this->get(route('pharmacy.home'));
        $home->assertOk();
        $home->assertSee('Users');
        $home->assertSee(route('masters.users.index'), false);

        $list = $this->get(route('masters.users.index'));
        $list->assertOk();
        $list->assertSee('Users');
        $list->assertSee(route('masters.users.create'), false);

        $create = $this->get(route('masters.users.create'));
        $create->assertOk();
        $create->assertSee('Name');
        $create->assertSee('Email');
        $create->assertSee('Password');
        $create->assertSee('Staff Password');

        $email = 'user.'.uniqid().'@example.com';
        $store = $this->post(route('masters.users.store'), [
            'name' => 'Staff User',
            'email' => $email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'staff_password' => 'staff-pin',
        ]);

        $created = User::query()->where('email', $email)->first();
        $this->assertNotNull($created);
        $store->assertRedirect(route('masters.users.edit', $created));
        $this->assertTrue(Hash::check('Password123!', $created->password));
        $this->assertTrue(Hash::check('staff-pin', $created->staff_password));
    }

    public function test_cannot_delete_own_user_account(): void
    {
        $admin = User::where('email', 'admin@homeo.local')->first()
            ?? User::factory()->create(['email' => 'admin@homeo.local']);

        $this->actingAs($admin);

        $this->delete(route('masters.users.destroy', $admin))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
