<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->isAdmin(), 403);

        $kolkata = 'Asia/Kolkata';
        $today = Carbon::now($kolkata)->toDateString();

        $filters = [
            'from' => (string) ($request->query('from') ?: $today),
            'to' => (string) ($request->query('to') ?: $today),
            'user_id' => (string) $request->query('user_id', ''),
            'module' => (string) $request->query('module', ''),
            'action' => (string) $request->query('action', ''),
            'invoice_number' => trim((string) $request->query('invoice_number', '')),
        ];

        $appTimezone = config('app.timezone', 'UTC');
        $start = Carbon::parse($filters['from'], $kolkata)->startOfDay()->setTimezone($appTimezone);
        $end = Carbon::parse($filters['to'], $kolkata)->endOfDay()->setTimezone($appTimezone);

        $audits = Audit::query()
            ->whereBetween('created_at', [$start, $end])
            ->when($filters['user_id'] !== '', fn ($query) => $query->where('user_id', (int) $filters['user_id']))
            ->when($filters['module'] !== '', fn ($query) => $query->where('module', $filters['module']))
            ->when($filters['action'] !== '', fn ($query) => $query->where('event', $filters['action']))
            ->when($filters['invoice_number'] !== '', fn ($query) => $query->where('invoice_number', 'like', '%'.$filters['invoice_number'].'%'))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        $modules = Audit::query()
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->mapWithKeys(fn ($module) => [
                $module => Audit::MODULE_LABELS[$module] ?? ucwords(str_replace('_', ' ', $module)),
            ]);

        $actions = Audit::query()
            ->whereNotNull('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        return view('audit-logs.index', [
            'audits' => $audits,
            'filters' => $filters,
            'users' => $users,
            'modules' => $modules,
            'actions' => $actions,
            'kolkata' => $kolkata,
            'today' => $today,
        ]);
    }
}
