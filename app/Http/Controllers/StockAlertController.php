<?php

namespace App\Http\Controllers;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class StockAlertController extends Controller
{
    public function expired(): View
    {
        $items = EntryStock::query()
            ->with('medicine')
            ->whereNotNull('exp_date')
            ->whereDate('exp_date', '<', now()->toDateString())
            ->orderBy('exp_date')
            ->paginate(50);

        return view('pharmacy.stock-alerts.index', [
            'title' => 'Count Of Expiring Items',
            'items' => $items,
            'exportKey' => 'expiring',
        ]);
    }

    public function nearest(Request $request): View
    {
        $defaultDays = 40;
        $expiryDays = $this->expiryWindowDays($request->input('days'));

        $items = EntryStock::query()
            ->with('medicine')
            ->whereNotNull('exp_date')
            ->whereDate('exp_date', '>=', now()->toDateString())
            ->whereDate('exp_date', '<=', now()->addDays($expiryDays ?? $defaultDays)->toDateString())
            ->orderBy('exp_date')
            ->paginate(50)
            ->withQueryString();

        return view('pharmacy.stock-alerts.index', [
            'title' => 'Nearest Expiry (within '.($expiryDays ?? $defaultDays).' days)',
            'items' => $items,
            'showExpiryRange' => true,
            'expiryDays' => $expiryDays,
            'expiryDayBuckets' => EntryStock::expiringDayBuckets(),
            'exportKey' => 'nearest-expiry',
        ]);
    }

    /**
     * Only the stock page's known expiry day buckets are accepted.
     */
    private function expiryWindowDays(mixed $value): ?int
    {
        $days = (int) $value;

        return in_array($days, EntryStock::expiringDayBuckets(), true) ? $days : null;
    }

    public function itemToExpire(): View
    {
        $items = EntryStock::query()
            ->with('medicine')
            ->whereNotNull('exp_date')
            ->whereDate('exp_date', '>=', now()->addDays(60)->toDateString())
            ->whereDate('exp_date', '<=', now()->addDays(120)->toDateString())
            ->orderBy('exp_date')
            ->paginate(50);

        return view('pharmacy.stock-alerts.index', [
            'title' => 'Item To Expire (60–120 days)',
            'items' => $items,
            'exportKey' => 'item-to-expire',
        ]);
    }

    public function lowStock(Request $request): View
    {
        $sort = $request->string('sort')->lower()->toString() === 'desc' ? 'desc' : 'asc';
        $maxStock = $this->lowStockThreshold($request->input('stock_qty'));
        $from = $this->filterDate($request->input('from'));
        $to = $this->filterDate($request->input('to'));

        if ($from && $to && $from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $items = EntryStock::query()
            ->with('medicine')
            ->where('stock', '<', $maxStock)
            ->when($from, fn ($query) => $query->whereDate('exp_date', '>=', $from->toDateString()))
            ->when($to, fn ($query) => $query->whereDate('exp_date', '<=', $to->toDateString()))
            ->orderBy('stock', $sort)
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('pharmacy.stock-alerts.index', [
            'title' => 'Count Of Low Stock (< '.(float) $maxStock.')',
            'items' => $items,
            'showLowStockFilters' => true,
            'lowStockSort' => $sort,
            'lowStockThreshold' => $maxStock,
            'lowStockFrom' => $from?->toDateString(),
            'lowStockTo' => $to?->toDateString(),
            'exportKey' => 'low-stock',
        ]);
    }

    /**
     * User-entered stock quantity to search below; defaults to the dashboard's 50.
     */
    private function lowStockThreshold(mixed $value): float
    {
        if (! is_numeric($value) || (float) $value <= 0) {
            return 50.0;
        }

        return (float) $value;
    }

    /**
     * Accepts the report-style DD/MM/YYYY fields and ISO dates from older links.
     */
    private function filterDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                continue;
            }

            if ($date && $date->format($format) === $value) {
                return $date;
            }
        }

        return null;
    }

    public function unpaidDues(): View
    {
        $invoices = CustomerInvoice::query()
            ->with('customer')
            ->unpaidDues()
            ->orderByDesc('invoice_date')
            ->paginate(50);

        return view('pharmacy.unpaid-dues', [
            'invoices' => $invoices,
        ]);
    }
}
