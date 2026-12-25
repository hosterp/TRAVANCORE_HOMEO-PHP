<?php

namespace App\Support\Auditing;

use App\Models\Audit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

class AuditLogger
{
    /**
     * Resolve the logged-in user across the configured guards (web, api).
     */
    public static function resolveUser(): ?User
    {
        foreach ((array) config('audit.user.guards', ['web']) as $guard) {
            $user = Auth::guard($guard)->user();
            if ($user instanceof User) {
                return $user;
            }
        }

        // Flutter tokens: resolve the token owner without changing API authentication.
        $request = app()->bound('request') ? request() : null;
        if ($request && $request->is('api/*')) {
            try {
                $token = $request->bearerToken();
                if (is_string($token) && $token !== '') {
                    $accessToken = PersonalAccessToken::findToken($token);
                    $tokenOwner = $accessToken?->tokenable;
                    if ($tokenOwner instanceof User) {
                        return $tokenOwner;
                    }
                }
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Request metadata for an audit entry (user, IP, browser, URL).
     *
     * @return array<string, mixed>
     */
    public static function meta(): array
    {
        $request = app()->bound('request') ? request() : null;
        $user = self::resolveUser();

        return [
            'user_type' => $user?->getMorphClass() ?? AuditActionContext::actorType(),
            'user_id' => $user?->getAuthIdentifier() ?? AuditActionContext::actorId(),
            'user_name' => $user?->name ?? AuditActionContext::actorName(),
            'user_email' => $user?->email ?? AuditActionContext::actorEmail(),
            'audit_action_id' => AuditActionContext::currentId(),
            'url' => $request ? mb_substr($request->url(), 0, 65000) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 1023) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function record(array $attributes): ?Audit
    {
        // Allow benchmarks/maintenance to silence manual logs together with the package.
        if (\OwenIt\Auditing\Models\Audit::$auditingGloballyDisabled) {
            return null;
        }

        $data = array_merge(self::meta(), $attributes);

        if (config('audit.queue.defer', false) && ! Audit::$writingFromQueue) {
            AuditQueue::push($data);

            return null;
        }

        return Audit::query()->create($data);
    }

    /**
     * Log an auth action (login, logout, failed login).
     *
     * @param  array<string, mixed>  $extra
     */
    public static function auth(string $action, ?User $user, ?string $email = null, array $extra = []): ?Audit
    {
        $values = array_filter([
            'email' => $email ?? $user?->email,
            'guard' => $extra['guard'] ?? null,
            'remember' => $extra['remember'] ?? null,
        ], fn ($value) => $value !== null);

        return self::record([
            'event' => $action,
            'module' => 'auth',
            'auditable_type' => $user?->getMorphClass(),
            'auditable_id' => $user?->getAuthIdentifier(),
            'user_type' => $user?->getMorphClass(),
            'user_id' => $user?->getAuthIdentifier(),
            'user_name' => $user?->name,
            'user_email' => $user?->email ?? $email,
            'old_values' => [],
            'new_values' => $values,
        ]);
    }

    /**
     * Log a report view, print or export.
     *
     * @param  array<string, mixed>  $filters
     */
    public static function report(string $action, string $reportName, array $filters = []): ?Audit
    {
        $request = app()->bound('request') ? request() : null;

        return self::record([
            'event' => $action,
            'module' => 'reports',
            'auditable_type' => null,
            'auditable_id' => null,
            'old_values' => [],
            'new_values' => [
                'report' => $reportName,
                'filters' => $filters,
                'route' => $request?->path(),
            ],
        ]);
    }

    /**
     * Log a stock quantity change for one batch.
     *
     * @param  array<string, mixed>  $extra
     */
    public static function stock(
        Model $stock,
        string $action,
        float $before,
        float $after,
        string $reason,
        ?string $invoiceNumber = null,
        array $extra = []
    ): ?Audit {
        // With the queue on, the job fills the product name in one batch query.
        $product = $extra['product']
            ?? ($stock->relationLoaded('medicine') ? $stock->medicine?->name : null);

        if ($product === null && ! config('audit.queue.defer', false)) {
            $product = AuditContext::medicineName((int) $stock->getAttribute('medicine_id'));
        }

        $values = array_filter([
            'product' => $product,
            'medicine_id' => $stock->getAttribute('medicine_id'),
            'batch' => $stock->getAttribute('batch'),
            'qty_before' => $before,
            'qty_after' => $after,
            'qty_change' => round($after - $before, 2),
            'reason' => $reason,
            'invoice_number' => $invoiceNumber,
        ], fn ($value) => $value !== null);

        $values = array_merge($values, $extra);

        $oldValues = [
            'stock' => $before,
            'batch' => $stock->getAttribute('batch'),
            'product' => $product,
        ];
        if (isset($extra['hold_qty_before'])) {
            $oldValues['hold_qty'] = $extra['hold_qty_before'];
        }

        return self::record([
            'event' => $action,
            'module' => 'stock',
            'auditable_type' => $stock->getMorphClass(),
            'auditable_id' => $stock->getKey(),
            'invoice_number' => $invoiceNumber,
            'old_values' => $oldValues,
            'new_values' => $values,
        ]);
    }
}
