<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class User extends Authenticatable implements AuditableContract
{
    use Auditable;
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'office_key',
        'password',
        'staff_password',
    ];

    public function isAdmin(): bool
    {
        return (bool) ($this->is_admin ?? false);
    }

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

    /**
     * Billing actions verify the dedicated staff password only — never the login password.
     */
    public function verifyStaffPassword(string $plain): bool
    {
        $plain = trim($plain);
        if ($plain === '') {
            return false;
        }

        return $this->matchesPassword($plain, $this->getRawOriginal('staff_password'));
    }

    /**
     * Resolve the staff user whose staff password matches $plain.
     */
    public static function findByStaffPassword(string $plain): ?self
    {
        $plain = trim($plain);
        if ($plain === '') {
            return null;
        }

        foreach (static::query()->orderBy('id')->cursor() as $user) {
            if ($user->matchesPassword($plain, $user->getRawOriginal('staff_password'))) {
                return $user;
            }
        }

        return null;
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
