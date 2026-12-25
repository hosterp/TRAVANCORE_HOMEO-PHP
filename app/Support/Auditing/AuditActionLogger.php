<?php

namespace App\Support\Auditing;

use App\Models\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditActionLogger
{
    /**
     * Create the action row before the controller runs. The insert is outside
     * the controller transaction, so a rolled-back action still keeps its row.
     *
     * @param  array{action: string, label: string, module: string, button?: string|null, click_name?: string|null, input_type?: string|null, shortcut_key?: string|null}  $action
     */
    public static function start(Request $request, array $action): ?int
    {
        try {
            $source = $request->is('api/*') ? 'api' : 'web';
            $user = AuditLogger::resolveUser();
            $actorName = $user?->name;
            if ($source === 'api' && ! $user) {
                $actorName = 'Unverified Flutter';
            }

            $actionKey = (string) $action['action'];
            $actionLabel = (string) $action['label'];
            $button = $action['button'] ?? null;
            $inputType = $action['input_type'] ?? null;
            $shortcutKey = $action['shortcut_key'] ?? null;
            $clickName = isset($action['click_name']) ? trim((string) $action['click_name']) : '';

            if ($clickName !== '') {
                $button = mb_substr($clickName, 0, 120);
                $actionLabel = mb_substr($clickName, 0, 120);
                $mapped = self::clickActionKey($clickName);
                if ($mapped !== null) {
                    $actionKey = $mapped;
                }
            }

            [$auditableType, $auditableId, $invoiceNumber] = self::resolveRecord($request);

            $now = now();
            $connection = config('audit.drivers.database.connection');
            $id = DB::connection($connection)->table('audit_actions')->insertGetId([
                'user_type' => $user?->getMorphClass(),
                'user_id' => $user?->getAuthIdentifier(),
                'user_name' => $actorName,
                'user_email' => $user?->email,
                'source' => $source,
                'action' => $actionKey,
                'action_label' => $actionLabel,
                'module' => $action['module'],
                'page' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
                'route_name' => $request->route()?->getName(),
                'method' => $request->method(),
                'button' => $button,
                'input_type' => $inputType,
                'shortcut_key' => $shortcutKey,
                'invoice_number' => $invoiceNumber,
                'auditable_type' => $auditableType,
                'auditable_id' => $auditableId,
                'result' => 'pending',
                'url' => mb_substr($request->url(), 0, 65000),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1023),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            AuditActionContext::start(
                (int) $id,
                $actorName,
                $user?->email,
                $user ? (int) $user->getAuthIdentifier() : null,
                $user?->getMorphClass(),
            );

            return (int) $id;
        } catch (Throwable) {
            return null;
        }
    }

    public static function finish(int $actionId, Request $request, Response $response): void
    {
        try {
            $status = $response->getStatusCode();
            $failed = $status >= 400 || self::hasValidationErrors($request);
            $errorMessage = null;

            if (! $failed && $response instanceof JsonResponse) {
                try {
                    $payload = $response->getData(true);
                    $apiStatus = is_array($payload) ? strtolower((string) ($payload['status'] ?? '')) : '';
                    if (in_array($apiStatus, ['error', 'failed', 'fail'], true)) {
                        $failed = true;
                        $errorMessage = 'Request failed';
                    }
                } catch (Throwable) {
                    // Keep the HTTP result when the response cannot be read.
                }
            }

            if ($failed && $errorMessage === null) {
                $errorMessage = self::hasValidationErrors($request)
                    ? 'Validation failed'
                    : ($status >= 500 ? 'Server error' : 'HTTP '.$status);
            }

            $linked = Audit::query()
                ->where('audit_action_id', $actionId)
                ->orderBy('id')
                ->first(['auditable_type', 'auditable_id', 'invoice_number']);

            $update = [
                'result' => $failed ? 'failed' : 'success',
                'error_message' => $errorMessage,
                'updated_at' => now(),
            ];

            if ($linked && ! empty($linked->invoice_number)) {
                $update['invoice_number'] = $linked->invoice_number;
            }

            if ($linked && ! empty($linked->auditable_type)) {
                $update['auditable_type'] = $linked->auditable_type;
                $update['auditable_id'] = $linked->auditable_id;
            }

            $connection = config('audit.drivers.database.connection');
            DB::connection($connection)->table('audit_actions')->where('id', $actionId)->update($update);
        } catch (Throwable) {
            // Logging must never change the action result.
        }
    }

    /**
     * Insert a click-only audit row for a button or shortcut that has no business action.
     *
     * @param  array{name: string, input_type?: string|null, shortcut_key?: string|null, page?: string|null, route_name?: string|null, invoice_number?: string|null}  $click
     */
    public static function recordClick(Request $request, array $click, string $result = 'success'): ?int
    {
        try {
            $name = trim((string) ($click['name'] ?? ''));
            if ($name === '') {
                return null;
            }

            $user = AuditLogger::resolveUser();
            $pagePath = (string) (parse_url((string) ($click['page'] ?? '/'), PHP_URL_PATH) ?: '/');
            if ($pagePath === '' || $pagePath[0] !== '/') {
                $pagePath = '/'.ltrim($pagePath, '/');
            }

            $routeName = isset($click['route_name']) ? trim((string) $click['route_name']) : '';
            $module = app(AuditActionMapper::class)->moduleForPagePath($routeName !== '' ? $routeName : null, $pagePath);
            $inputType = (string) ($click['input_type'] ?? 'Mouse');
            if (! in_array($inputType, ['Mouse', 'Touch', 'Keyboard'], true)) {
                $inputType = 'Mouse';
            }
            $shortcutKey = trim((string) ($click['shortcut_key'] ?? ''));
            $invoiceNumber = trim((string) ($click['invoice_number'] ?? ''));
            $now = now();
            $connection = config('audit.drivers.database.connection');

            $id = DB::connection($connection)->table('audit_actions')->insertGetId([
                'user_type' => $user?->getMorphClass(),
                'user_id' => $user?->getAuthIdentifier(),
                'user_name' => $user?->name,
                'user_email' => $user?->email,
                'source' => 'web',
                'action' => 'click',
                'action_label' => mb_substr($name, 0, 120),
                'module' => $module,
                'page' => mb_substr($pagePath, 0, 255),
                'route_name' => $routeName !== '' ? mb_substr($routeName, 0, 191) : null,
                'method' => null,
                'button' => mb_substr($name, 0, 120),
                'input_type' => $inputType,
                'shortcut_key' => $shortcutKey !== '' ? mb_substr($shortcutKey, 0, 50) : null,
                'invoice_number' => $invoiceNumber !== '' ? mb_substr($invoiceNumber, 0, 100) : null,
                'auditable_type' => null,
                'auditable_id' => null,
                'result' => $result,
                'error_message' => null,
                'url' => mb_substr($pagePath, 0, 65000),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1023),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return (int) $id;
        } catch (Throwable) {
            return null;
        }
    }

    public static function fail(int $actionId, Throwable $exception): void
    {
        try {
            $connection = config('audit.drivers.database.connection');
            DB::connection($connection)->table('audit_actions')->where('id', $actionId)->update([
                'result' => 'failed',
                'error_message' => 'Action failed: '.class_basename($exception),
                'updated_at' => now(),
            ]);
        } catch (Throwable) {
            // Logging must never replace or hide the original exception.
        }
    }

    private static function hasValidationErrors(Request $request): bool
    {
        try {
            if (! $request->hasSession()) {
                return false;
            }

            $errors = $request->session()->get('errors');

            return $errors && method_exists($errors, 'isNotEmpty') && $errors->isNotEmpty();
        } catch (Throwable) {
            return false;
        }
    }

    public static function resolvePageInvoiceNumber(Request $request): ?string
    {
        return self::resolveRecord($request)[2];
    }

    private static function clickActionKey(string $name): ?string
    {
        $normalized = strtolower(trim((string) preg_replace('/\s*\(F\d+\)\s*$/i', '', $name)));
        $normalized = (string) preg_replace('/\s+/', ' ', $normalized);

        return match ($normalized) {
            'save' => 'save',
            'pay' => 'pay',
            'credit pay' => 'credit_pay',
            'hold', 'save as holding invoice', 'save as hold bill' => 'hold',
            'discard', 'discard changes' => 'discard',
            'cancel', 'cancel invoice' => 'cancel',
            'verify' => 'verify',
            'print', 'print invoice' => 'print',
            'back' => 'back',
            default => null,
        };
    }

    /**
     * @return array{0: ?string, 1: ?int, 2: ?string}
     */
    private static function resolveRecord(Request $request): array
    {
        try {
            $parameters = $request->route()?->parameters() ?? [];
        } catch (Throwable) {
            $parameters = [];
        }

        foreach ($parameters as $parameter) {
            if (! $parameter instanceof Model) {
                continue;
            }

            $invoice = null;
            if (method_exists($parameter, 'displayNumber')) {
                try {
                    $invoice = $parameter->displayNumber();
                } catch (Throwable) {
                    $invoice = null;
                }
            }

            if (! is_string($invoice) || trim($invoice) === '') {
                foreach (['invoice_number', 'pharmacy_inv_no', 'supplier_invoice_no', 'name'] as $attribute) {
                    $value = $parameter->getAttribute($attribute);
                    if (is_string($value) && trim($value) !== '') {
                        $invoice = $value;
                        break;
                    }
                }
            }

            return [
                $parameter->getMorphClass(),
                (int) $parameter->getKey(),
                is_string($invoice) && trim($invoice) !== '' ? $invoice : null,
            ];
        }

        return [null, null, null];
    }
}
