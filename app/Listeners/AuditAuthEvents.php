<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\Auditing\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class AuditAuthEvents
{
    public function handleLogin(Login $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;

        AuditLogger::auth('login', $user, $user?->email, [
            'guard' => $event->guard,
            'remember' => $event->remember,
        ]);
    }

    public function handleLogout(Logout $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;

        AuditLogger::auth('logout', $user, $user?->email, [
            'guard' => $event->guard,
        ]);
    }

    public function handleFailed(Failed $event): void
    {
        // Never store the password — only the attempted email.
        $email = $event->credentials['email'] ?? null;

        AuditLogger::auth('failed_login', null, is_string($email) ? $email : null, [
            'guard' => $event->guard,
        ]);
    }
}
