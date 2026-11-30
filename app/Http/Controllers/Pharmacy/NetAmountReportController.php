<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CustomerInvoice;
use App\Models\SupplierInvoice;
use App\Services\Pharmacy\DashboardCardService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class NetAmountReportController extends Controller
{
    public function __construct(
        private readonly DashboardCardService $dashboard,
    ) {}

    public function index(Request $request): View
    {
        $date = $this->resolveDate($request);
        $breakdown = $this->dashboard->netAmountYesterdayBreakdown($date);

        return view('pharmacy.reports.net-amount', [
            'reportDate' => $breakdown['report_date'],
            'youGave' => $breakdown['you_gave'],
            'youGot' => $breakdown['you_got'],
            'youGaveUrl' => route('reports.net-amount.details', ['bucket' => 'you_gave', 'date' => $date]),
            'youGotUrl' => route('reports.net-amount.details', ['bucket' => 'you_got', 'date' => $date]),
        ]);
    }

    public function details(Request $request, string $bucket): View
    {
        $bucket = strtolower($bucket);
        abort_unless(in_array($bucket, ['you_gave', 'you_got'], true), 404);

        $date = $this->resolveDate($request);
        $invoices = $this->bucketQuery($bucket, $date)
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $breakdown = $this->dashboard->netAmountYesterdayBreakdown($date);
        $title = $bucket === 'you_gave' ? 'You Gave (Not Paid)' : 'You Got (Pending)';
        $amount = $bucket === 'you_gave' ? $breakdown['you_gave'] : $breakdown['you_got'];

        return view('pharmacy.reports.net-amount-details', [
            'title' => $title,
            'bucket' => $bucket,
            'reportDate' => $date,
            'amount' => $amount,
            'invoices' => $invoices,
            'summaryUrl' => route('reports.net-amount', ['date' => $date]),
        ]);
    }

    private function resolveDate(Request $request): string
    {
        $raw = $request->query('date');
        if (is_string($raw) && $raw !== '') {
            return Carbon::parse($raw)->toDateString();
        }

        return Carbon::yesterday()->toDateString();
    }

    /**
     * @return Builder<SupplierInvoice>|Builder<CustomerInvoice>
     */
    private function bucketQuery(string $bucket, string $date): Builder
    {
        if ($bucket === 'you_gave') {
            return SupplierInvoice::query()
                ->with('supplier')
                ->whereDate('invoice_date', $date)
                ->where('state', 'posted');
        }

        return CustomerInvoice::query()
            ->with('customer')
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->whereDate('invoice_date', $date)
            ->where(function ($query) {
                $query->whereNull('payment_state')
                    ->orWhereNotIn('payment_state', ['paid', 'in_payment', 'reversed']);
            });
    }
}
