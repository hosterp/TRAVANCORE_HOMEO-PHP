<?php

namespace App\Http\Controllers;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        ]);
    }

    public function lowStock(): View
    {
        $items = EntryStock::query()
            ->with('medicine')
            ->where('stock', '<', 50)
            ->orderBy('stock')
            ->paginate(50);

        return view('pharmacy.stock-alerts.index', [
            'title' => 'Count Of Low Stock (< 50)',
            'items' => $items,
        ]);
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
