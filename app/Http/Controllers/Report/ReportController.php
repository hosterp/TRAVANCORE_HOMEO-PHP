<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\CustomerInvoice;
use App\Models\SupplierInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function tax(Request $request): View
    {
        $from = $request->date('from') ?: Carbon::now()->startOfMonth();
        $to = $request->date('to') ?: Carbon::today();

        $sales = CustomerInvoice::query()
            ->where('state', 'posted')
            ->whereBetween('invoice_date', [$from, $to])
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->with('customer')
            ->get();

        $purchases = SupplierInvoice::query()
            ->whereIn('state', ['posted', 'paid'])
            ->whereBetween('invoice_date', [$from, $to])
            ->with('supplier')
            ->get();

        return view('pharmacy.reports.tax', compact('sales', 'purchases', 'from', 'to'));
    }

    public function taxExport(Request $request): StreamedResponse
    {
        $from = $request->date('from') ?: Carbon::now()->startOfMonth();
        $to = $request->date('to') ?: Carbon::today();
        $sales = CustomerInvoice::query()->where('state', 'posted')->whereBetween('invoice_date', [$from, $to])->with('customer')->get();

        return response()->streamDownload(function () use ($sales) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Sheet', 'Invoice', 'Customer', 'Date', 'Total', 'Tax', 'Mode']);
            foreach ($sales as $row) {
                fputcsv($out, [
                    $row->is_b2b_invoice ? 'B2B' : 'B2C',
                    $row->invoice_number,
                    $row->customer?->name,
                    optional($row->invoice_date)->toDateString(),
                    $row->total,
                    $row->tax_total,
                    $row->payment_mode,
                ]);
            }
            fclose($out);
        }, 'gst-tax-report.csv', ['Content-Type' => 'text/csv']);
    }

    public function cashbook(Request $request): View
    {
        $from = $request->date('from') ?: Carbon::today();
        $to = $request->date('to') ?: Carbon::today();

        $cashSales = CustomerInvoice::query()
            ->where('state', 'posted')
            ->where('payment_mode', 'cash')
            ->whereBetween('invoice_date', [$from, $to])
            ->get();

        $supplierCash = SupplierInvoice::query()
            ->where('state', 'paid')
            ->whereBetween('invoice_date', [$from, $to])
            ->get();

        return view('pharmacy.reports.cashbook', [
            'from' => Carbon::parse($from)->toDateString(),
            'to' => Carbon::parse($to)->toDateString(),
            'cashSales' => $cashSales,
            'supplierCash' => $supplierCash,
            'salesTotal' => $cashSales->sum('total'),
            'purchaseTotal' => $supplierCash->sum('total'),
        ]);
    }
}
