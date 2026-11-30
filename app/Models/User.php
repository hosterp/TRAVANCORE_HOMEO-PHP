<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'office_key',
        'password',
        'staff_password',
    ];

    protected $hidden = [
        'password',
        'staff_password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'staff_password' => 'hashed',
        ];
    }

    public function verifyStaffPassword(string $plain): bool
    {
        $plain = trim($plain);
        if ($plain === '') {
            return false;
        }

        if ($this->matchesPassword($plain, $this->getRawOriginal('staff_password'))) {
            return true;
        }

        return $this->matchesPassword($plain, $this->getRawOriginal('password'));
    }

    /**
     * Resolve the staff user whose staff (or login) password matches $plain.
     * Prefers a dedicated staff_password match over a login-password match.
     */
    public static function findByStaffPassword(string $plain): ?self
    {
        $plain = trim($plain);
        if ($plain === '') {
            return null;
        }

        $staffPasswordMatch = null;
        $loginPasswordMatch = null;

        foreach (static::query()->orderBy('id')->cursor() as $user) {
            if ($user->matchesPassword($plain, $user->getRawOriginal('staff_password'))) {
                $staffPasswordMatch = $user;
                break;
            }
            if ($loginPasswordMatch === null && $user->matchesPassword($plain, $user->getRawOriginal('password'))) {
                $loginPasswordMatch = $user;
            }
        }

        return $staffPasswordMatch ?? $loginPasswordMatch;
    }

    /**
     * Safe password check that ignores blank / non-bcrypt values (common after MySQL imports).
     */
    protected function matchesPassword(string $plain, mixed $hashed): bool
    {
        if (! is_string($hashed) || $hashed === '') {
            return false;
        }

        if (! Hash::isHashed($hashed)) {
            return hash_equals($hashed, $plain);
        }

        return Hash::check($plain, $hashed);
    }
}
