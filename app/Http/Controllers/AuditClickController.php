<?php

namespace App\Http\Controllers;

use App\Support\Auditing\AuditActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AuditClickController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        if (! config('audit.click_enabled', false)) {
            return response()->json(['status' => 'disabled']);
        }

        $user = $request->user();
        abort_unless($user, 403);

        $raw = json_decode((string) $request->getContent(), true);
        $input = is_array($raw) ? array_merge($request->all(), $raw) : $request->all();

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'input_type' => ['required', 'string', 'in:Mouse,Touch,Keyboard'],
            'shortcut_key' => ['nullable', 'string', 'max:50'],
            'page' => ['nullable', 'string', 'max:2000'],
            'route_name' => ['nullable', 'string', 'max:191'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'result' => ['nullable', 'string', 'in:success,failed'],
        ])->validate();

        $name = trim(strip_tags((string) $data['name']));
        if ($name === '') {
            return response()->json(['status' => 'ignored']);
        }

        $pagePath = (string) (parse_url((string) ($data['page'] ?? '/'), PHP_URL_PATH) ?: '/');
        if ($pagePath === '' || $pagePath[0] !== '/') {
            $pagePath = '/'.ltrim($pagePath, '/');
        }

        $shortcutKey = trim((string) ($data['shortcut_key'] ?? ''));
        $invoiceNumber = trim((string) ($data['invoice_number'] ?? ''));
        $routeName = trim((string) ($data['route_name'] ?? ''));
        $result = in_array((string) ($data['result'] ?? ''), ['success', 'failed'], true)
            ? (string) $data['result']
            : 'success';

        $id = AuditActionLogger::recordClick($request, [
            'name' => mb_substr($name, 0, 120),
            'input_type' => (string) $data['input_type'],
            'shortcut_key' => $shortcutKey !== '' ? mb_substr($shortcutKey, 0, 50) : null,
            'page' => mb_substr($pagePath, 0, 255),
            'route_name' => $routeName !== '' ? mb_substr($routeName, 0, 191) : null,
            'invoice_number' => $invoiceNumber !== '' ? mb_substr($invoiceNumber, 0, 100) : null,
            'result' => $result,
        ], $result);

        return response()->json(['status' => $id ? 'ok' : 'failed', 'id' => $id], $id ? 201 : 200);
    }
}
