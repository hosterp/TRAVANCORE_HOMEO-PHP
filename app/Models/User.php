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
        if ($this->staff_password && Hash::check($plain, $this->staff_password)) {
            return true;
        }

        return Hash::check($plain, $this->password);
    }
}
