<?php

namespace App\Http\Controllers;

use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Services\Pharmacy\FlutterApiService;
use Illuminate\View\View;

class StockAlertController extends Controller
{
    public function __construct(private readonly FlutterApiService $flutterApi) {}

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

    public function nearest(): View
    {
        $items = EntryStock::query()
            ->with('medicine')
            ->whereNotNull('exp_date')
            ->whereDate('exp_date', '>=', now()->toDateString())
            ->whereDate('exp_date', '<=', now()->addDays(40)->toDateString())
            ->orderBy('exp_date')
            ->paginate(50);

        return view('pharmacy.stock-alerts.index', [
            'title' => 'Nearest Expiry (within 40 days)',
            'items' => $items,
        ]);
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

    public function employeePerformance(): View
    {
        $invoices = CustomerInvoice::query()
            ->with(['customer', 'responsiblePerson'])
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('state', 'posted')
            ->whereDate('invoice_date', now()->toDateString())
            ->orderByDesc('id')
            ->paginate(50);

        $performance = $this->flutterApi->getEmployeePerformance([
            'section' => 'all',
            'get_all' => true,
        ]);

        return view('pharmacy.employee-performance', [
            'invoices' => $invoices,
            'kpi' => $performance['kpi'],
            'employees' => $performance['employees'],
            'reportDate' => $performance['report_date'],
        ]);
    }
}
