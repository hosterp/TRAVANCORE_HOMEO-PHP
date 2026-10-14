<?php

namespace App\Http\Controllers;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function tax(Request $request): View
    {
        $dateFrom = $request->input('from', $request->input('date_from', now()->startOfMonth()->toDateString()));
        $dateTo = $request->input('to', $request->input('date_to', now()->toDateString()));

        $sales = CustomerInvoice::query()
            ->with('customer')
            ->where('state', 'posted')
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->orderBy('invoice_date')
            ->get();

        $purchases = SupplierInvoice::query()
            ->with('supplier')
            ->whereIn('state', ['posted', 'paid'])
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->orderBy('invoice_date')
            ->get();

        return view('pharmacy.reports.tax', [
            'sales' => $sales,
            'purchases' => $purchases,
            'from' => $dateFrom,
            'to' => $dateTo,
            'rows' => $sales,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function taxExport(Request $request): StreamedResponse
    {
        $request->merge(['export' => 'csv']);

        return $this->taxReport($request);
    }

    public function taxReport(Request $request): View|StreamedResponse
    {
        $dateFrom = $request->input('date_from', $request->input('from', now()->startOfMonth()->toDateString()));
        $dateTo = $request->input('date_to', $request->input('to', now()->toDateString()));

        $rows = CustomerInvoice::query()
            ->with('customer')
            ->where('state', 'posted')
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->orderBy('invoice_date')
            ->get();

        if ($request->input('export') === 'csv') {
            return $this->exportTaxCsv($rows, $dateFrom, $dateTo);
        }

        return view('pharmacy.reports.tax', [
            'rows' => $rows,
            'sales' => $rows,
            'purchases' => collect(),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'from' => $dateFrom,
            'to' => $dateTo,
        ]);
    }

    public function cashbook(Request $request): View
    {
        $dateFrom = $request->input('from', $request->input('date_from', now()->toDateString()));
        $dateTo = $request->input('to', $request->input('date_to', now()->toDateString()));
        $paymentMode = $request->has('payment_mode')
            ? (string) $request->input('payment_mode')
            : 'cash';
        $userId = $request->filled('user_id') ? $request->integer('user_id') : null;

        $query = CustomerInvoice::query()
            ->with(['customer', 'billedByUser', 'verifiedByUser'])
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where(function ($builder): void {
                $builder->whereIn('state', ['posted', 'paid'])
                    ->orWhereIn('payment_state', ['paid', 'in_payment', 'partial']);
            })
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo);

        if ($paymentMode !== '' && $paymentMode !== 'credit') {
            $query->whereIn('payment_state', ['paid', 'in_payment', 'partial']);
        }
        if ($paymentMode !== '') {
            $query->where('payment_mode', $paymentMode);
        }
        if ($userId) {
            $query->where(function ($builder) use ($userId): void {
                $builder->where('billed_by', $userId)
                    ->orWhere('verified_by', $userId);
            });
        }

        $rows = $query->orderBy('invoice_date')->orderBy('invoice_number')->get();
        $total = (float) $rows->sum('total');

        return view('pharmacy.reports.cashbook', [
            'rows' => $rows,
            'total' => $total,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'from' => $dateFrom,
            'to' => $dateTo,
            'paymentMode' => $paymentMode,
            'userId' => $userId,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'print' => $request->boolean('print'),
        ]);
    }

    public function customerPayments(Request $request): View
    {
        $dateFrom = $request->input('from', $request->input('date_from', now()->startOfMonth()->toDateString()));
        $dateTo = $request->input('to', $request->input('date_to', now()->toDateString()));
        $customerId = $request->filled('pharmacy_customer_id') ? $request->integer('pharmacy_customer_id') : null;
        $receiptNumber = trim((string) $request->input('receipt_number', ''));
        $userId = $request->filled('user_id') ? $request->integer('user_id') : null;
        $userName = $userId
            ? User::query()->whereKey($userId)->value('name')
            : null;

        $query = PartnerPayment::query()
            ->with(['customer', 'lines'])
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->where('state', '!=', 'cancelled');

        if ($customerId) {
            $query->where('pharmacy_customer_id', $customerId);
        }
        if ($receiptNumber !== '') {
            $query->where('name', 'like', '%'.$receiptNumber.'%');
        }
        if ($userName) {
            $query->where('validated_by', $userName);
        }

        $rows = $query->orderBy('date')->orderBy('name')->get();
        $total = (float) $rows->sum('received_amount');

        return view('pharmacy.reports.customer-payments', [
            'rows' => $rows,
            'total' => $total,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'from' => $dateFrom,
            'to' => $dateTo,
            'customerId' => $customerId,
            'receiptNumber' => $receiptNumber,
            'userId' => $userId,
            'customers' => PharmacyCustomer::query()->orderBy('name')->get(['id', 'name', 'place']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'print' => $request->boolean('print'),
        ]);
    }

    /**
     * Placeholder Excel/CSV export for Tax/GST report.
     *
     * @param  Collection<int, CustomerInvoice>  $rows
     */
    private function exportTaxCsv($rows, string $dateFrom, string $dateTo): StreamedResponse
    {
        $filename = "tax-gst-report-{$dateFrom}-{$dateTo}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice', 'Date', 'Customer', 'Total', 'CGST', 'SGST', 'Tax Total', 'Payment Mode']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->invoice_number,
                    $row->invoice_date?->toDateString(),
                    $row->customer?->name,
                    $row->total,
                    $row->cgst ?? 0,
                    $row->sgst ?? 0,
                    $row->tax_total ?? 0,
                    $row->payment_mode,
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
