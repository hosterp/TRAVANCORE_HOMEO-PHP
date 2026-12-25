<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\User;
use App\Support\Auditing\AuditNameResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Invoice-like modules whose removed empty drafts need a clearer label.
     *
     * @var list<string>
     */
    private const INVOICE_MODULES = [
        'customer_invoice',
        'b2b_invoice',
        'holding_invoice',
        'packing_slip',
        'quotation',
        'credit_note',
        'debit_note',
        'supplier_invoice',
    ];

    /**
     * Line item modules that are shown as added/changed/removed.
     *
     * @var list<string>
     */
    private const LINE_MODULES = [
        'customer_invoice_line',
        'supplier_invoice_line',
        'purchase_order_line',
        'partner_payment_line',
        'pharmacy_stock_in_line',
        'pharmacy_stock_transfer_line',
        'pharmacy_enquiry_line',
        'pharmacy_expense_book_line',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->isAdmin(), 403);

        $kolkata = 'Asia/Kolkata';
        $today = Carbon::now($kolkata)->toDateString();
        $auditEnabled = Audit::extraEnabled();

        $filters = [
            'from' => (string) ($request->query('from') ?: $today),
            'to' => (string) ($request->query('to') ?: $today),
            'user_id' => (string) $request->query('user_id', ''),
            'module' => (string) $request->query('module', ''),
            'action' => (string) $request->query('action', ''),
            'invoice_number' => trim((string) $request->query('invoice_number', '')),
            'result' => (string) $request->query('result', ''),
        ];

        $appTimezone = config('app.timezone', 'UTC');
        $start = Carbon::parse($filters['from'], $kolkata)->startOfDay()->setTimezone($appTimezone);
        $end = Carbon::parse($filters['to'], $kolkata)->endOfDay()->setTimezone($appTimezone);

        $applyFilters = function ($query, string $actionColumn) use ($filters, $start, $end) {
            return $query
                ->whereBetween('created_at', [$start, $end])
                ->when($filters['user_id'] !== '', fn ($q) => $q->where('user_id', (int) $filters['user_id']))
                ->when($filters['module'] !== '', fn ($q) => $q->where('module', $filters['module']))
                ->when($filters['action'] !== '', fn ($q) => $q->where($actionColumn, $filters['action']))
                ->when($filters['invoice_number'] !== '', fn ($q) => $q->where('invoice_number', 'like', '%'.$filters['invoice_number'].'%'))
                ->when($filters['result'] !== '', function ($q) use ($actionColumn, $filters) {
                    if ($actionColumn === 'event') {
                        $q->whereRaw('1 = 0');
                    } else {
                        $q->where('result', $filters['result']);
                    }
                });
        };

        $actionQuery = $applyFilters(
            DB::table('audit_actions')->select([
                'id',
                DB::raw("'action' as row_type"),
                'created_at',
                'user_id',
                'user_name',
                'user_email',
                DB::raw('action as action_key'),
                DB::raw('action_label as action_label'),
                'module',
                'invoice_number',
                'page',
                'button',
                'input_type',
                'shortcut_key',
                'result',
                'route_name',
                'url',
                'ip_address',
                'user_agent',
                'auditable_type',
                'auditable_id',
                'error_message',
                DB::raw('method as method'),
                DB::raw('source as source'),
                DB::raw('NULL as old_values'),
                DB::raw('NULL as new_values'),
            ]),
            'action'
        );

        $legacyQuery = $applyFilters(
            DB::table('audits')->select([
                'id',
                DB::raw("'legacy' as row_type"),
                'created_at',
                'user_id',
                'user_name',
                'user_email',
                DB::raw('event as action_key'),
                DB::raw('NULL as action_label'),
                'module',
                'invoice_number',
                DB::raw('NULL as page'),
                DB::raw('NULL as button'),
                DB::raw('NULL as input_type'),
                DB::raw('NULL as shortcut_key'),
                DB::raw('NULL as result'),
                DB::raw('NULL as route_name'),
                'url',
                'ip_address',
                'user_agent',
                'auditable_type',
                'auditable_id',
                DB::raw('NULL as error_message'),
                DB::raw('NULL as method'),
                DB::raw("'legacy' as source"),
                'old_values',
                'new_values',
            ])->whereNull('audit_action_id'),
            'event'
        );

        $logs = DB::query()
            ->fromSub($actionQuery->unionAll($legacyQuery), 'audit_log_rows')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $actionIds = collect($logs->items())
            ->where('row_type', 'action')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $children = $actionIds === []
            ? collect()
            : Audit::query()
                ->whereIn('audit_action_id', $actionIds)
                ->orderBy('id')
                ->get()
                ->groupBy(fn (Audit $audit) => (int) $audit->audit_action_id);

        $logs->getCollection()->transform(function ($row) use ($children, $kolkata) {
            $row->is_action = $row->row_type === 'action';
            $row->display_action_label = $row->is_action
                ? ($row->action_label ?: Audit::labelForEvent((string) $row->action_key))
                : Audit::labelForEvent((string) $row->action_key);
            $row->display_module_label = Audit::moduleLabel((string) ($row->module ?? ''));
            $row->display_result_label = $row->is_action
                ? match ((string) $row->result) {
                    'success' => 'Success',
                    'failed' => 'Failed',
                    'pending' => 'Pending',
                    default => '—',
                }
            : '—';
            $row->detail_key = $row->row_type.'-'.$row->id;
            $row->created_at_ist = $row->created_at
                ? Carbon::parse((string) $row->created_at, config('app.timezone', 'UTC'))->timezone($kolkata)
                : null;

            $old = $row->old_values;
            if (is_string($old)) {
                $decoded = json_decode($old, true);
                $old = is_array($decoded) ? $decoded : [];
            }
            $row->old_values_array = is_array($old) ? $old : [];

            $new = $row->new_values;
            if (is_string($new)) {
                $decoded = json_decode($new, true);
                $new = is_array($decoded) ? $decoded : [];
            }
            $row->new_values_array = is_array($new) ? $new : [];

            $row->children = $row->is_action
                ? $children->get((int) $row->id, collect())
                : collect();

            return $row;
        });

        $resolver = null;
        if ($auditEnabled) {
            $resolver = new AuditNameResolver;
            $allRows = [];
            foreach ($logs->items() as $row) {
                $allRows[] = $row;
                foreach ($row->children as $child) {
                    $allRows[] = $child;
                }
            }
            $resolver->preload($allRows);

            foreach ($logs->items() as $row) {
                $this->enhanceRow($row, $resolver);
            }
        }

        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        $moduleKeys = DB::table('audit_actions')->whereNotNull('module')->distinct()->pluck('module')
            ->merge(Audit::query()->whereNotNull('module')->distinct()->pluck('module'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $modules = $moduleKeys->mapWithKeys(fn ($module) => [
            $module => Audit::moduleLabel((string) $module),
        ]);

        $actions = [];
        foreach (DB::table('audit_actions')->select('action', 'action_label')->distinct()->get() as $row) {
            if ($row->action === 'click') {
                $actions['click'] = 'Button / Shortcut';

                continue;
            }
            $actions[$row->action] = $row->action_label ?: Audit::labelForEvent((string) $row->action);
        }
        foreach (Audit::query()->whereNull('audit_action_id')->whereNotNull('event')->distinct()->pluck('event') as $event) {
            if (! array_key_exists($event, $actions)) {
                $actions[$event] = Audit::labelForEvent((string) $event);
            }
        }
        asort($actions);

        return view('audit-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => $users,
            'modules' => $modules,
            'actions' => $actions,
            'kolkata' => $kolkata,
            'today' => $today,
            'auditEnabled' => $auditEnabled,
            'resolver' => $resolver,
        ]);
    }

    private function enhanceRow(object $row, AuditNameResolver $resolver): void
    {
        $row->display_user_label = $this->userLabel(
            isset($row->user_name) ? (string) $row->user_name : null,
            isset($row->user_email) ? (string) $row->user_email : null
        );

        $row->display_record_label = $resolver->recordLabel(
            ! empty($row->auditable_type) ? (string) $row->auditable_type : null,
            ! empty($row->auditable_id) ? (int) $row->auditable_id : null
        );

        if ($row->is_action) {
            $row->display_result_label = match ((string) $row->result) {
                'success' => 'Success',
                'failed' => 'Failed',
                'pending' => 'Pending',
                default => '-',
            };
        } else {
            $row->display_result_label = '-';
        }

        $label = $row->is_action
            ? ($row->action_label ?: Audit::labelForEvent((string) $row->action_key))
            : Audit::labelForEvent((string) $row->action_key);

        if ((string) $row->action_key === 'back' && $this->isBackWithRemovedDraft($row)) {
            $label = 'Back (empty draft removed)';
        } elseif (! $row->is_action && $this->isAutomaticEmptyDraftRemoval($row)) {
            $label = 'Empty draft removed automatically';
        }
        $row->display_action_label = $label;

        $row->stock_restored = $row->is_action
            ? $this->hasStockRestored($row->children)
            : false;

        $statusChanges = [];
        foreach ($row->children as $child) {
            $child->display_user_label = $this->userLabel(
                isset($child->user_name) ? (string) $child->user_name : null,
                isset($child->user_email) ? (string) $child->user_email : null
            );
            $child->display_record_label = $resolver->recordLabel(
                ! empty($child->auditable_type) ? (string) $child->auditable_type : null,
                ! empty($child->auditable_id) ? (int) $child->auditable_id : null
            );
            $child->display_child_label = $this->childActionLabel($child, (string) $row->action_key);
            $child->status_changes = $this->statusChanges(
                $this->arrayValue($child->old_values),
                $this->arrayValue($child->new_values),
                $child->display_user_label
            );
            foreach ($child->status_changes as $change) {
                $statusChanges[] = $change;
            }
        }

        if (! $row->is_action) {
            $statusChanges = $this->statusChanges(
                $row->old_values_array,
                $row->new_values_array,
                $row->display_user_label
            );
        }

        $row->status_changes = $statusChanges;
    }

    private function userLabel(?string $name, ?string $email): string
    {
        $name = trim((string) $name);
        if ($name !== '') {
            return $name;
        }

        $email = trim((string) $email);
        if ($email !== '') {
            return $email;
        }

        return 'System';
    }

    private function isAutomaticEmptyDraftRemoval(object $row): bool
    {
        if (($row->row_type ?? '') !== 'legacy' || (string) ($row->action_key ?? '') !== 'deleted') {
            return false;
        }

        if (! in_array((string) ($row->module ?? ''), self::INVOICE_MODULES, true)) {
            return false;
        }

        $old = $this->arrayValue($row->old_values_array ?? []);

        return array_key_exists('saved_at', $old)
            && $old['saved_at'] === null
            && strtolower((string) ($old['state'] ?? 'draft')) === 'draft'
            && strtolower((string) ($old['status'] ?? 'draft')) === 'draft';
    }

    private function isBackWithRemovedDraft(object $row): bool
    {
        if ((string) ($row->action_key ?? '') !== 'back') {
            return false;
        }

        if (str_contains((string) ($row->action_label ?? ''), 'empty draft removed')) {
            return true;
        }

        foreach ($row->children as $child) {
            if ((string) $child->event !== 'deleted') {
                continue;
            }

            if (! in_array((string) ($child->module ?? ''), self::INVOICE_MODULES, true)) {
                continue;
            }

            $old = $this->arrayValue($child->old_values);
            if (array_key_exists('saved_at', $old) && $old['saved_at'] === null) {
                return true;
            }
        }

        return false;
    }

    private function hasStockRestored(iterable $children): bool
    {
        foreach ($children as $child) {
            if ((string) ($child->module ?? '') !== 'stock') {
                continue;
            }

            $old = $this->arrayValue($child->old_values);
            $new = $this->arrayValue($child->new_values);
            $event = (string) $child->event;
            $reason = strtolower((string) ($new['reason'] ?? ''));

            $before = isset($new['qty_before']) ? (float) $new['qty_before'] : (float) ($old['qty_after'] ?? $old['stock'] ?? 0);
            $after = isset($new['qty_after']) ? (float) $new['qty_after'] : 0.0;

            if ($event === 'stock_in' && $after > $before) {
                return true;
            }

            if (
                $after > $before
                && (str_contains($reason, 'released') || str_contains($reason, 'restored') || str_contains($reason, 'returned'))
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{label: string, old: string, new: string, user: string}>
     */
    private function statusChanges(array $old, array $new, string $user): array
    {
        $changes = [];

        foreach (['state', 'status', 'payment_state'] as $field) {
            $oldValue = $old[$field] ?? null;
            $newValue = $new[$field] ?? null;

            if ($oldValue === null || $oldValue === '' || $newValue === null || $newValue === '') {
                continue;
            }

            if ((string) $oldValue === (string) $newValue) {
                continue;
            }

            $changes[] = [
                'label' => Audit::fieldLabel($field),
                'old' => $this->statusLabel((string) $oldValue),
                'new' => $this->statusLabel((string) $newValue),
                'user' => $user,
            ];
        }

        return $changes;
    }

    private function statusLabel(string $value): string
    {
        return ucwords(str_replace('_', ' ', strtolower($value)));
    }

    private function childActionLabel(Audit $child, string $parentAction): string
    {
        if ($parentAction === 'discard') {
            return 'Discarded record';
        }

        $module = (string) ($child->module ?? '');
        $event = (string) $child->event;

        if (in_array($module, self::LINE_MODULES, true)) {
            return match ($event) {
                'created' => 'Line added',
                'updated' => 'Line changed',
                'deleted' => 'Line removed',
                default => Audit::labelForEvent($event),
            };
        }

        return Audit::labelForEvent($event);
    }

    /**
     * @return array<string, mixed>
     */
    private function arrayValue(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
