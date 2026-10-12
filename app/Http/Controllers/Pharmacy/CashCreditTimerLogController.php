<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CashCreditTimerLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CashCreditTimerLogController extends Controller
{
    public function index(): View
    {
        $logs = CashCreditTimerLog::query()
            ->with('customerInvoice')
            ->orderByDesc('id')
            ->paginate(20);

        return view('pharmacy.timer-logs.index', [
            'logs' => $logs,
        ]);
    }

    public function show(CashCreditTimerLog $timer_log): View
    {
        $timer_log->load([
            'customerInvoice.customer',
            'userTimings',
            'breaks',
        ]);

        $billSessions = CashCreditTimerLog::query()
            ->when(
                $timer_log->customer_invoice_id,
                fn ($query) => $query->where('customer_invoice_id', $timer_log->customer_invoice_id),
                fn ($query) => $query->whereKey($timer_log->id)
            )
            ->orderByDesc('id')
            ->get();

        $navQuery = CashCreditTimerLog::query();
        $prev = (clone $navQuery)->where('id', '<', $timer_log->id)->orderByDesc('id')->first();
        $next = (clone $navQuery)->where('id', '>', $timer_log->id)->orderBy('id')->first();
        $position = CashCreditTimerLog::query()->where('id', '<=', $timer_log->id)->count();
        $total = CashCreditTimerLog::query()->count();

        return view('pharmacy.timer-logs.show', [
            'log' => $timer_log,
            'billSessions' => $billSessions,
            'prev' => $prev,
            'next' => $next,
            'position' => $position,
            'total' => $total,
            'activeTab' => request()->string('tab')->toString() ?: 'user-timings',
        ]);
    }

    public function openLatest(): RedirectResponse
    {
        $latest = CashCreditTimerLog::query()->orderByDesc('id')->first();

        if (! $latest) {
            return redirect()->route('invoices.timer-logs.index');
        }

        return redirect()->route('invoices.timer-logs.show', $latest);
    }
}
