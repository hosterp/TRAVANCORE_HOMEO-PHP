<?php

namespace App\Http\Middleware;

use App\Support\Auditing\AuditActionContext;
use App\Support\Auditing\AuditActionLogger;
use App\Support\Auditing\AuditActionMapper;
use App\Support\Auditing\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CaptureAuditAction
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('audit.extra_enabled', false)) {
            return $next($request);
        }

        $click = config('audit.click_enabled', false) && ! $request->is('api/*')
            ? self::readClickCookie($request)
            : null;
        $hadClickCookie = $click !== null || $request->cookies->has('pharmacy_audit_click');

        $action = null;
        try {
            $action = app(AuditActionMapper::class)->resolve($request);
        } catch (Throwable) {
            $action = null;
        }

        if ($action === null) {
            try {
                $action = app(AuditActionMapper::class)->resolveBack($request);
            } catch (Throwable) {
                $action = null;
            }
        }

        if ($action === null) {
            if ($click !== null) {
                $clickId = null;
                try {
                    $clickId = AuditActionLogger::recordClick($request, $click, 'pending');
                } catch (Throwable) {
                    $clickId = null;
                }

                if ($clickId !== null) {
                    try {
                        $response = $next($request);
                    } catch (Throwable $exception) {
                        try {
                            AuditActionLogger::fail($clickId, $exception);
                        } catch (Throwable) {
                            //
                        }

                        throw $exception;
                    }

                    try {
                        AuditActionLogger::finish($clickId, $request, $response);
                    } catch (Throwable) {
                        //
                    }

                    return self::clearClickCookie($response);
                }
            }

            $response = $next($request);

            return $hadClickCookie ? self::clearClickCookie($response) : $response;
        }

        if (! $request->is('api/*')) {
            try {
                if (! AuditLogger::resolveUser()) {
                    $response = $next($request);

                    return $hadClickCookie ? self::clearClickCookie($response) : $response;
                }
            } catch (Throwable) {
                $response = $next($request);

                return $hadClickCookie ? self::clearClickCookie($response) : $response;
            }
        }

        if ($click !== null) {
            $action['click_name'] = $click['name'];
            $action['input_type'] = $click['input_type'];
            $action['shortcut_key'] = $click['shortcut_key'];
        }

        $actionId = null;
        try {
            $actionId = AuditActionLogger::start($request, $action);
        } catch (Throwable) {
            $actionId = null;
        }

        if ($actionId === null) {
            $response = $next($request);

            return $hadClickCookie ? self::clearClickCookie($response) : $response;
        }

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            try {
                AuditActionLogger::fail($actionId, $exception);
            } catch (Throwable) {
                //
            }
            AuditActionContext::clear();

            throw $exception;
        }

        try {
            AuditActionLogger::finish($actionId, $request, $response);
            if (($action['action'] ?? '') === 'back' && config('audit.extra_enabled', false)) {
                self::markBackOutcome($actionId);
            }
        } catch (Throwable) {
            //
        }

        AuditActionContext::clear();

        return $hadClickCookie ? self::clearClickCookie($response) : $response;
    }

    /**
     * @return array{name: string, input_type: string, shortcut_key: ?string, page: string, route_name: ?string, invoice_number: ?string}|null
     */
    private static function readClickCookie(Request $request): ?array
    {
        $raw = $request->cookie('pharmacy_audit_click');
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);
        if (! is_array($data)) {
            return null;
        }

        $ts = isset($data['ts']) ? (int) $data['ts'] : 0;
        $nowMs = (int) floor(microtime(true) * 1000);
        if ($ts <= 0 || $nowMs - $ts > 120000 || $ts - $nowMs > 10000) {
            return null;
        }

        $inputType = (string) ($data['input_type'] ?? '');
        if (! in_array($inputType, ['Mouse', 'Touch', 'Keyboard'], true)) {
            return null;
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return null;
        }

        $pagePath = (string) (parse_url((string) ($data['page'] ?? ''), PHP_URL_PATH) ?: '');
        if ($pagePath === '' || $pagePath[0] !== '/') {
            return null;
        }

        $shortcutKey = trim((string) ($data['shortcut_key'] ?? ''));
        $routeName = isset($data['route_name']) ? trim((string) $data['route_name']) : '';
        $invoiceNumber = isset($data['invoice_number']) ? trim((string) $data['invoice_number']) : '';

        return [
            'name' => mb_substr($name, 0, 120),
            'input_type' => $inputType,
            'shortcut_key' => $shortcutKey !== '' ? mb_substr($shortcutKey, 0, 50) : null,
            'page' => mb_substr($pagePath, 0, 255),
            'route_name' => $routeName !== '' ? mb_substr($routeName, 0, 191) : null,
            'invoice_number' => $invoiceNumber !== '' ? mb_substr($invoiceNumber, 0, 100) : null,
        ];
    }

    private static function clearClickCookie(Response $response): Response
    {
        try {
            $response->headers->setCookie(new Cookie('pharmacy_audit_click', '', time() - 3600, '/'));
        } catch (Throwable) {
            //
        }

        return $response;
    }

    /**
     * Label a Back action when the list page removed an empty unsaved draft.
     */
    private static function markBackOutcome(int $actionId): void
    {
        try {
            $connection = config('audit.drivers.database.connection');
            $children = DB::connection($connection)->table('audits')
                ->where('audit_action_id', $actionId)
                ->where('event', 'deleted')
                ->get(['invoice_number', 'old_values']);

            foreach ($children as $child) {
                $old = $child->old_values;
                if (is_string($old)) {
                    $decoded = json_decode($old, true);
                    $old = is_array($decoded) ? $decoded : [];
                }

                $isFreshDraft = is_array($old)
                    && array_key_exists('saved_at', $old)
                    && $old['saved_at'] === null
                    && strtolower((string) ($old['state'] ?? 'draft')) === 'draft'
                    && strtolower((string) ($old['status'] ?? 'draft')) === 'draft';

                if (! $isFreshDraft) {
                    continue;
                }

                $update = [
                    'action_label' => 'Back (empty draft removed)',
                    'updated_at' => now(),
                ];
                if (! empty($child->invoice_number)) {
                    $update['invoice_number'] = $child->invoice_number;
                }

                DB::connection($connection)->table('audit_actions')
                    ->where('id', $actionId)
                    ->update($update);

                return;
            }
        } catch (Throwable) {
            // Logging must never change the request result.
        }
    }
}
