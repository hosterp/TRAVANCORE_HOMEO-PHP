<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CashCreditTimerLog;
use App\Models\CustomerInvoice;
use App\Models\User;
use App\Services\Pharmacy\FlutterApiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeePerformanceController extends Controller
{
    public function __construct(private readonly FlutterApiService $flutterApi) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $workers = User::query()
            ->orderBy('name')
            ->orderBy('id')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->get(['id', 'name', 'email']);

        return view('pharmacy.employee-performance.index', [
            'workers' => $workers,
            'searchTerm' => $search,
        ]);
    }

    public function kpi(): View
    {
        $performance = $this->flutterApi->getEmployeePerformance([
            'section' => 'all',
            'get_all' => true,
        ]);

        $employees = collect($performance['employees'] ?? [])
            ->sortByDesc('total_amount')
            ->values();

        $chart = [
            'labels' => $employees->pluck('name')->values()->all(),
            'amounts' => $employees->pluck('total_amount')->map(fn ($v) => round((float) $v, 2))->values()->all(),
            'invoiceCounts' => $employees->pluck('invoice_count')->map(fn ($v) => (int) $v)->values()->all(),
        ];

        return view('pharmacy.employee-performance.kpi', [
            'kpi' => $performance['kpi'],
            'employees' => $employees->all(),
            'reportDate' => $performance['report_date'],
            'chart' => $chart,
        ]);
    }

    public function bills(Request $request, User $user): View
    {
        $today = now()->toDateString();
        $dateFrom = (string) $request->query('date_from', now()->subDays(30)->toDateString());
        $dateTo = (string) $request->query('date_to', $today);

        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $timerInvoiceIds = CashCreditTimerLog::query()
            ->where('status', 'done')
            ->whereNotNull('customer_invoice_id')
            ->where(function ($query) use ($user) {
                $query->where('worked_by_user_id', $user->id)
                    ->orWhere('started_by_user_id', $user->id)
                    ->orWhere('completed_by_user_id', $user->id);
            })
            ->whereDate('ended_at', '>=', $dateFrom)
            ->whereDate('ended_at', '<=', $dateTo)
            ->pluck('customer_invoice_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $invoices = CustomerInvoice::query()
            ->with(['customer:id,name,is_credit_customer'])
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->where('state', '!=', 'cancelled')
            ->where(function ($query) use ($user, $dateFrom, $dateTo, $timerInvoiceIds) {
                $query->where(function ($billed) use ($user, $dateFrom, $dateTo) {
                    $billed->where('billed_by', $user->id)
                        ->whereDate('invoice_date', '>=', $dateFrom)
                        ->whereDate('invoice_date', '<=', $dateTo);
                });
                if ($timerInvoiceIds !== []) {
                    $query->orWhereIn('id', $timerInvoiceIds);
                }
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        $workSecondsByInvoice = CashCreditTimerLog::query()
            ->whereIn('customer_invoice_id', $invoices->getCollection()->pluck('id')->all())
            ->where('status', 'done')
            ->where(function ($query) use ($user) {
                $query->where('worked_by_user_id', $user->id)
                    ->orWhere('started_by_user_id', $user->id)
                    ->orWhere('completed_by_user_id', $user->id);
            })
            ->get(['customer_invoice_id', 'work_duration_seconds'])
            ->groupBy('customer_invoice_id')
            ->map(fn ($rows) => (int) $rows->sum('work_duration_seconds'));

        $rows = $invoices->getCollection()->map(function (CustomerInvoice $invoice) use ($workSecondsByInvoice) {
            $seconds = (int) ($workSecondsByInvoice[$invoice->id] ?? 0);
            $state = strtolower((string) ($invoice->state ?? 'draft'));
            $paymentState = strtolower((string) ($invoice->payment_state ?? ''));
            $isPaid = $paymentState === 'paid' || (
                in_array($state, ['posted', 'paid'], true) && abs((float) ($invoice->balance ?? 0)) <= 0.009
            );

            if ($state === 'draft') {
                $status = 'draft';
                $statusLabel = 'Draft';
            } elseif ($isPaid) {
                $status = 'paid';
                $statusLabel = 'Paid';
            } else {
                $status = 'open';
                $statusLabel = 'Open';
            }

            return [
                'invoice' => $invoice,
                'work_hours' => $seconds > 0 ? CashCreditTimerLog::formatDuration($seconds) : '-',
                'status' => $status,
                'status_label' => $statusLabel,
                'is_credit' => (bool) ($invoice->is_credit_customer || $invoice->customer?->is_credit_customer),
                'view_url' => route('customer-invoices.edit', $invoice),
            ];
        });

        $invoices->setCollection($rows);

        return view('pharmacy.employee-performance.bills', [
            'worker' => $user,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'invoices' => $invoices,
            'heading' => $user->name ?: $user->email,
        ]);
    }
}
