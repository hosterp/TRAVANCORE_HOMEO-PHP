<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserStaffPasswordTest extends TestCase
{
    use DatabaseTransactions;

    public function test_verify_staff_password_accepts_only_staff_secret_and_trims(): void
    {
        $user = User::factory()->create([
            'password' => 'LoginPass99',
            'staff_password' => 'HoldPin99',
        ]);

        $this->assertTrue($user->verifyStaffPassword('HoldPin99'));
        $this->assertTrue($user->verifyStaffPassword('  HoldPin99  '));
        // Billing verifies the staff password only, never the login password.
        $this->assertFalse($user->verifyStaffPassword('LoginPass99'));
        $this->assertFalse($user->verifyStaffPassword('HOLDPIN99'));
        $this->assertFalse($user->verifyStaffPassword('wrong'));
        $this->assertFalse($user->verifyStaffPassword(''));
    }

    public function test_find_by_staff_password_matches_staff_secret_only(): void
    {
        $staff = User::factory()->create([
            'password' => Hash::make('unused-login'),
            'staff_password' => 'SharedStaffPin',
        ]);
        $loginOnly = User::factory()->create([
            'password' => 'LoginOnlyPin',
            'staff_password' => 'other-pin',
        ]);

        $matched = User::findByStaffPassword('SharedStaffPin');

        $this->assertNotNull($matched);
        $this->assertSame($staff->id, $matched->id);
        $this->assertNull(User::findByStaffPassword('LoginOnlyPin'));
        $this->assertSame($loginOnly->id, User::findByStaffPassword('other-pin')?->id);
    }
}
