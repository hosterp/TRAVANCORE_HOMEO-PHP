<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CustomerInvoice;
use App\Models\SupplierInvoice;
use App\Support\Exports\B2cHsnTaxReportXlsxWriter;
use App\Support\Exports\BtobTaxReportXlsxWriter;
use App\Support\Exports\BtocTaxReportXlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GstTaxReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        return view('pharmacy.reports.gst-tax-wizard', [
            'filters' => $filters,
            'title' => ($filters['report_type'] ?? 'sales') === 'purchase'
                ? 'Purchase Tax Report'
                : 'Sales Tax Report',
        ]);
    }

    public function purchase(Request $request): View
    {
        $request->merge(['report_type' => $request->input('report_type', 'purchase')]);

        return $this->index($request);
    }

    public function pdf(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $mode = $this->activeMode($filters);
        $rows = $this->buildRows($filters);

        $isPurchase = ($filters['report_type'] ?? 'sales') === 'purchase';
        $title = $isPurchase ? 'Purchase Tax Report' : 'Sales Tax Report';
        if (! $isPurchase) {
            if ($mode === 'b2c') {
                $title = 'ATHURASRAMAM BTOC TAX REPORT';
            } elseif ($mode === 'b2b') {
                $title = 'ATHURASRAMAM BTOB TAX REPORT BY BILL';
            } elseif ($mode === 'b2b_hsn_bill') {
                $title = 'Sales BtoB HSN Report by Bill ('.$this->typeLabel($filters, upper: false).')';
            } elseif ($mode === 'b2c_hsn_code') {
                $title = 'SALES REPORT BY B2C HSN BILL ('.$this->typeLabel($filters).')';
            }
        } elseif ($mode === 'b2b_hsn_bill') {
            $title = 'Purchase BtoB HSN Report by Bill';
        }

        return view('pharmacy.reports.gst-tax-print', [
            'filters' => $filters,
            'rows' => $rows,
            'mode' => $mode,
            'title' => $title,
            'dateRangeLabel' => $this->dateRangeLabel($filters),
            'hsnDateRangeLabel' => $this->hsnDateRangeLabel($filters),
            'companyName' => 'ATHURASRAMAM HOMOEO MEDICALS',
            'companyGstin' => '32AGKPJ1493Q1ZX',
        ]);
    }

    public function excel(Request $request): StreamedResponse|Response
    {
        $filters = $this->validatedFilters($request);
        $rows = $this->buildRows($filters);
        $mode = $this->activeMode($filters);
        $reportLabel = ($filters['report_type'] ?? 'sales') === 'purchase' ? 'Purchase' : 'Sales';

        if (in_array($mode, ['b2c', 'b2b', 'b2c_hsn_code'], true) && ($filters['report_type'] ?? 'sales') === 'sales') {
            $from = filled($filters['date_from'] ?? null)
                ? Carbon::parse($filters['date_from'])->format('Y-m-d')
                : 'all';
            $to = filled($filters['date_to'] ?? null)
                ? Carbon::parse($filters['date_to'])->format('Y-m-d')
                : 'all';
            $filename = 'Tax_Report_'.$from.'_to_'.$to.'.xlsx';

            $binary = match ($mode) {
                'b2b' => (new BtobTaxReportXlsxWriter)->build($rows),
                'b2c_hsn_code' => (new B2cHsnTaxReportXlsxWriter)->build(
                    $rows,
                    filled($filters['date_from'] ?? null) ? Carbon::parse($filters['date_from'])->format('d-m-Y') : '—',
                    filled($filters['date_to'] ?? null) ? Carbon::parse($filters['date_to'])->format('d-m-Y') : '—',
                ),
                default => (new BtocTaxReportXlsxWriter)->build($rows),
            };

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $filename = 'GST_'.$reportLabel.'_Tax_Report_'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows, $filters, $mode, $reportLabel): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['TRAVANCORE HOMEO MEDICALS']);
            fputcsv($handle, ['GST TAX REPORT — '.$reportLabel]);
            fputcsv($handle, ['From', $filters['date_from'] ?: '—']);
            fputcsv($handle, ['To', $filters['date_to'] ?: '—']);
            fputcsv($handle, ['Type', ucfirst((string) ($filters['type'] ?? 'all'))]);
            fputcsv($handle, ['Section', strtoupper(str_replace('_', ' ', $mode))]);
            fputcsv($handle, []);

            if (in_array($mode, ['b2c_hsn_code', 'b2b_hsn_code'], true)) {
                fputcsv($handle, ['SI No', 'HSN', 'Qty', 'Tax %', 'Tax Amt', 'Total']);
                foreach ($rows as $i => $row) {
                    fputcsv($handle, [
                        $i + 1,
                        $row['hsn'],
                        number_format((float) $row['qty'], 2, '.', ''),
                        number_format((float) $row['tax'], 2, '.', ''),
                        number_format((float) $row['tax_amt'], 2, '.', ''),
                        number_format((float) $row['total'], 2, '.', ''),
                    ]);
                }
            } elseif ($mode === 'b2b_hsn_bill') {
                fputcsv($handle, ['SI No', 'Customer/Supplier', 'GSTIN', 'Bill No', 'Date', 'HSN', 'Qty', 'Tax %', 'Tax Amt', 'Total']);
                foreach ($rows as $row) {
                    foreach ($row['lines'] as $line) {
                        fputcsv($handle, [
                            $row['si_no'],
                            $row['partner'],
                            $row['gstin'],
                            $row['bill_no'],
                            $row['date'],
                            $line['hsn'],
                            number_format((float) $line['qty'], 2, '.', ''),
                            number_format((float) $line['tax'], 2, '.', ''),
                            number_format((float) $line['tax_amt'], 2, '.', ''),
                            number_format((float) $line['total'], 2, '.', ''),
                        ]);
                    }
                }
            } else {
                fputcsv($handle, ['SI No', 'Bill Date', 'Bill No', 'Customer/Supplier', 'GST NO', 'Tax', 'Bill Amount']);
                foreach ($rows as $i => $row) {
                    fputcsv($handle, [
                        $i + 1,
                        $row['date'],
                        $row['bill_no'],
                        $row['partner'],
                        $row['gstin'],
                        number_format((float) $row['tax'], 2, '.', ''),
                        number_format((float) $row['total'], 2, '.', ''),
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'report_type' => ['nullable', 'in:sales,purchase'],
            'type' => ['nullable', 'in:all,local,interstate'],
            'section' => ['nullable', 'in:b2c,b2b,b2b_hsn_bill,b2c_hsn_code,b2b_hsn_code'],
            'is_b2c' => ['nullable'],
            'is_b2b' => ['nullable'],
            'is_b2b_hsn_bill' => ['nullable'],
            'is_b2c_hsn_code' => ['nullable'],
            'is_b2b_hsn_code' => ['nullable'],
        ]);

        $section = $data['section'] ?? null;
        if (! $section) {
            foreach (['is_b2c' => 'b2c', 'is_b2b' => 'b2b', 'is_b2b_hsn_bill' => 'b2b_hsn_bill', 'is_b2c_hsn_code' => 'b2c_hsn_code', 'is_b2b_hsn_code' => 'b2b_hsn_code'] as $key => $value) {
                if ($request->boolean($key)) {
                    $section = $value;
                    break;
                }
            }
        }

        $dateFrom = $data['date_from'] ?? null;
        $dateTo = $data['date_to'] ?? null;
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'report_type' => $data['report_type'] ?? 'sales',
            'type' => $data['type'] ?? 'all',
            'section' => $section ?: 'b2c',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function activeMode(array $filters): string
    {
        return (string) ($filters['section'] ?? 'b2c');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    protected function buildRows(array $filters): Collection
    {
        $isPurchase = ($filters['report_type'] ?? 'sales') === 'purchase';
        $mode = $this->activeMode($filters);
        $invoices = $isPurchase
            ? $this->purchaseInvoices($filters)
            : $this->salesInvoices($filters);

        if (in_array($mode, ['b2c_hsn_code', 'b2b_hsn_code'], true)) {
            return $this->hsnCodeRows($invoices, $isPurchase, aggregate: $mode === 'b2c_hsn_code');
        }

        if ($mode === 'b2b_hsn_bill') {
            return $this->hsnBillRows($invoices, $isPurchase);
        }

        if ($mode === 'b2c' && ! $isPurchase) {
            return $this->dateWiseB2cRows($invoices);
        }

        return $invoices->values()->map(function ($invoice, int $index) use ($isPurchase) {
            $lineData = $this->emptyTaxSlabRow(
                optional($invoice->invoice_date)->format('d-m-Y') ?: '',
                $isPurchase
                    ? ($invoice->supplier_invoice_no ?: $invoice->displayNumber())
                    : $invoice->displayNumber(),
                (float) ($invoice->total ?? 0),
                $isPurchase
                    ? ($invoice->supplier?->name ?: '—')
                    : ($invoice->customer?->name ?: 'Walk-in'),
                $isPurchase
                    ? ($invoice->supplier?->gst_no ?: '—')
                    : ($invoice->customer?->gst_no ?: '—'),
            );
            $this->accumulateInvoiceTaxSlabs($lineData, $invoice);
            $lineData['si_no'] = $index + 1;
            $lineData['tax'] = (float) ($isPurchase ? ($invoice->tax ?? 0) : ($invoice->tax_total ?? 0));
            $lineData['total'] = (float) ($invoice->total ?? 0);
            $lineData['partner'] = $lineData['customer'];
            $lineData['gstin'] = $lineData['gstin'];

            return $lineData;
        });
    }

    /**
     * @param  Collection<int, CustomerInvoice>  $invoices
     * @return Collection<int, array<string, mixed>>
     */
    protected function dateWiseB2cRows(Collection $invoices): Collection
    {
        $grouped = $invoices->groupBy(fn (CustomerInvoice $invoice) => optional($invoice->invoice_date)->toDateString() ?: 'unknown');

        $rows = [];
        $si = 1;
        foreach ($grouped->sortKeys() as $dateKey => $dayInvoices) {
            $billNos = $dayInvoices
                ->map(fn (CustomerInvoice $invoice) => $invoice->displayNumber())
                ->filter()
                ->unique()
                ->sort(function (string $a, string $b): int {
                    return $this->billNoSortKey($a) <=> $this->billNoSortKey($b);
                })
                ->values();

            $first = $billNos->first() ?: '';
            $last = $billNos->last() ?: $first;
            $billNoDisplay = $first === '' ? '' : ($first === $last ? $first.'-'.$first : $first.'-'.$last);

            $lineData = $this->emptyTaxSlabRow(
                $dateKey !== 'unknown' ? Carbon::parse($dateKey)->format('d-m-Y') : '',
                $billNoDisplay,
                (float) $dayInvoices->sum('total'),
            );

            foreach ($dayInvoices as $invoice) {
                $this->accumulateInvoiceTaxSlabs($lineData, $invoice);
            }

            $lineData['si_no'] = $si++;
            $rows[] = $lineData;
        }

        return collect($rows);
    }

    /**
     * @return array{
     *     date: string,
     *     bill_no: string,
     *     customer: string,
     *     gstin: string,
     *     total_amount: float,
     *     sales_5: float,
     *     cgst_5: float,
     *     sgst_5: float,
     *     sales_12: float,
     *     cgst_12: float,
     *     sgst_12: float,
     *     sales_18: float,
     *     cgst_18: float,
     *     sgst_18: float
     * }
     */
    protected function emptyTaxSlabRow(string $date, string $billNo, float $totalAmount, string $customer = '', string $gstin = ''): array
    {
        return [
            'date' => $date,
            'bill_no' => $billNo,
            'customer' => $customer,
            'gstin' => $gstin,
            'total_amount' => $totalAmount,
            'sales_5' => 0.0,
            'cgst_5' => 0.0,
            'sgst_5' => 0.0,
            'sales_12' => 0.0,
            'cgst_12' => 0.0,
            'sgst_12' => 0.0,
            'sales_18' => 0.0,
            'cgst_18' => 0.0,
            'sgst_18' => 0.0,
        ];
    }

    protected function accumulateInvoiceTaxSlabs(array &$lineData, CustomerInvoice|SupplierInvoice $invoice): void
    {
        foreach ($invoice->lines as $line) {
            [$taxable, $taxRate, $taxAmt] = $this->lineTaxableValues($line);
            if ($taxable <= 0 || $taxRate <= 0) {
                continue;
            }
            if ($taxAmt <= 0) {
                $taxAmt = $taxable * $taxRate / 100.0;
            }

            if (abs($taxRate - 5.0) < 0.01) {
                $lineData['sales_5'] += $taxable;
                $lineData['cgst_5'] += $taxAmt / 2.0;
                $lineData['sgst_5'] += $taxAmt / 2.0;
            } elseif (abs($taxRate - 12.0) < 0.01) {
                $lineData['sales_12'] += $taxable;
                $lineData['cgst_12'] += $taxAmt / 2.0;
                $lineData['sgst_12'] += $taxAmt / 2.0;
            } elseif (abs($taxRate - 18.0) < 0.01) {
                $lineData['sales_18'] += $taxable;
                $lineData['cgst_18'] += $taxAmt / 2.0;
                $lineData['sgst_18'] += $taxAmt / 2.0;
            }
        }
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    protected function lineTaxableValues(object $line): array
    {
        $taxRate = (float) ($line->tax_percent ?? $line->tax ?? 0);
        $total = (float) ($line->total ?? $line->grand_total ?? 0);
        $taxAmt = (float) ($line->tax_amt ?? 0);

        if ($taxAmt > 0 && $total > 0) {
            return [max(0.0, $total - $taxAmt), $taxRate, $taxAmt];
        }

        if ($taxRate > 0 && $total > 0) {
            $taxable = $total / (1 + ($taxRate / 100));

            return [$taxable, $taxRate, $total - $taxable];
        }

        return [max(0.0, $total), $taxRate, 0.0];
    }

    /**
     * @return array{0: int|string, 1: string}
     */
    protected function billNoSortKey(string $billNo): array
    {
        $billNo = trim($billNo);
        if ($billNo === '') {
            return [0, $billNo];
        }
        $numberPart = explode('/', $billNo, 2)[0];
        $digits = preg_replace('/\D+/', '', $numberPart) ?: '0';

        return [(int) $digits, $billNo];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function dateRangeLabel(array $filters): string
    {
        $from = filled($filters['date_from'] ?? null)
            ? Carbon::parse($filters['date_from'])->format('d/m/Y')
            : '—';
        $to = filled($filters['date_to'] ?? null)
            ? Carbon::parse($filters['date_to'])->format('d/m/Y')
            : '—';

        return '('.$from.' To '.$to.')';
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function hsnDateRangeLabel(array $filters): string
    {
        $from = filled($filters['date_from'] ?? null)
            ? Carbon::parse($filters['date_from'])->format('d/m/Y')
            : '—';
        $to = filled($filters['date_to'] ?? null)
            ? Carbon::parse($filters['date_to'])->format('d/m/Y')
            : '—';

        return '( '.$from.' to '.$to.' )';
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function typeLabel(array $filters, bool $upper = true): string
    {
        $label = match ((string) ($filters['type'] ?? 'all')) {
            'local' => 'Local',
            'interstate' => 'Interstate',
            default => 'All',
        };

        return $upper ? strtoupper($label) : $label;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, CustomerInvoice>
     */
    protected function salesInvoices(array $filters): Collection
    {
        $mode = $this->activeMode($filters);

        $query = CustomerInvoice::query()
            ->with(['customer', 'lines'])
            ->where('state', 'posted')
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->when(filled($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
            ->when(filled($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']))
            ->orderBy('invoice_date')
            ->orderBy('id');

        if (in_array($mode, ['b2b', 'b2b_hsn_bill', 'b2b_hsn_code'], true)) {
            $query->where(function ($q): void {
                $q->where('is_b2b_invoice', true)
                    ->orWhereHas('customer', fn ($c) => $c->where('is_b2b', true));
            });
        } elseif (in_array($mode, ['b2c', 'b2c_hsn_code'], true)) {
            $query->where('is_b2b_invoice', false)
                ->where(function ($q): void {
                    $q->whereDoesntHave('customer')
                        ->orWhereHas('customer', fn ($c) => $c->where('is_b2b', false));
                });
        }

        return $query->limit(1000)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, SupplierInvoice>
     */
    protected function purchaseInvoices(array $filters): Collection
    {
        return SupplierInvoice::query()
            ->with(['supplier', 'lines'])
            ->whereIn('state', ['posted', 'paid'])
            ->when(filled($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
            ->when(filled($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']))
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->limit(1000)
            ->get();
    }

    /**
     * @param  Collection<int, CustomerInvoice|SupplierInvoice>  $invoices
     * @return Collection<int, array<string, mixed>>
     */
    protected function hsnCodeRows(Collection $invoices, bool $isPurchase, bool $aggregate): Collection
    {
        $map = [];
        $flat = [];
        $si = 1;

        foreach ($invoices as $invoice) {
            foreach ($invoice->lines as $line) {
                [$hsn, $tax, $qty, $taxAmt, $total] = $this->lineTaxValues($line);

                if ($aggregate) {
                    $key = $hsn.'|'.$tax;
                    if (! isset($map[$key])) {
                        $map[$key] = [
                            'hsn' => $hsn,
                            'item_descri' => $hsn,
                            'tax' => $tax,
                            'qty' => 0.0,
                            'tax_amt' => 0.0,
                            'total' => 0.0,
                        ];
                    }
                    $map[$key]['qty'] += $qty;
                    $map[$key]['tax_amt'] += $taxAmt;
                    $map[$key]['total'] += $total;
                } else {
                    $flat[] = [
                        'si_no' => $si++,
                        'hsn' => $hsn,
                        'item_descri' => $hsn,
                        'qty' => $qty,
                        'tax' => $tax,
                        'tax_amt' => $taxAmt,
                        'total' => $total,
                    ];
                }
            }
        }

        if ($aggregate) {
            ksort($map);

            return collect(array_values($map));
        }

        return collect($flat);
    }

    /**
     * @param  Collection<int, CustomerInvoice|SupplierInvoice>  $invoices
     * @return Collection<int, array<string, mixed>>
     */
    protected function hsnBillRows(Collection $invoices, bool $isPurchase): Collection
    {
        $rows = [];
        $si = 1;
        foreach ($invoices as $invoice) {
            $lines = [];
            foreach ($invoice->lines as $line) {
                [$hsn, $tax, $qty, $taxAmt, $total] = $this->lineTaxValues($line);
                $lines[] = [
                    'hsn' => $hsn,
                    'qty' => $qty,
                    'tax' => $tax,
                    'tax_amt' => $taxAmt,
                    'total' => $total,
                ];
            }
            $rows[] = [
                'si_no' => $si++,
                'partner' => $isPurchase
                    ? ($invoice->supplier?->name ?: '—')
                    : ($invoice->customer?->name ?: 'Walk-in'),
                'gstin' => $isPurchase
                    ? ($invoice->supplier?->gst_no ?: '')
                    : ($invoice->customer?->gst_no ?: ''),
                'bill_no' => $isPurchase
                    ? ($invoice->supplier_invoice_no ?: $invoice->displayNumber())
                    : $invoice->displayNumber(),
                'date' => optional($invoice->invoice_date)->format('d/m/Y') ?: '—',
                'lines' => $lines,
                'tax_amt_total' => collect($lines)->sum('tax_amt'),
                'bill_total' => collect($lines)->sum('total'),
            ];
        }

        return collect($rows);
    }

    /**
     * @return array{0: string, 1: float, 2: float, 3: float, 4: float}
     */
    protected function lineTaxValues(object $line): array
    {
        $hsn = trim((string) ($line->hsn ?? ''));
        $tax = (float) ($line->tax_percent ?? $line->tax ?? 0);
        $qty = (float) ($line->qty ?? $line->quantity ?? 0);
        $taxAmt = (float) ($line->tax_amt ?? 0);
        $total = (float) ($line->total ?? $line->grand_total ?? 0);
        if ($taxAmt <= 0 && $tax > 0 && $total > 0) {
            $base = $total / (1 + ($tax / 100));
            $taxAmt = round($base * $tax / 100, 2);
        }

        return [$hsn, $tax, $qty, $taxAmt, $total];
    }
}
