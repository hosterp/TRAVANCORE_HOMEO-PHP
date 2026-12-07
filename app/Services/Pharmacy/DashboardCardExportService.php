<?php

namespace App\Services\Pharmacy;

use App\Models\ChequeEntry;
use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PartnerPayment;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Support\PharmacyOffice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Throwable;

class DashboardCardExportService
{
    public const MAX_ROWS = 2000;

    /**
     * @var list<string>
     */
    public const KEYS = [
        'net-amount',
        'net-amount-you-gave',
        'net-amount-you-got',
        'unpaid-dues',
        'cheque-clearance',
        'credit-payment',
        'payment-book',
        'payment-history',
        'employee-performance',
        'expiring',
        'nearest-expiry',
        'item-to-expire',
        'low-stock',
        'store1',
        'store2',
        'store3',
    ];

    public function __construct(
        private readonly DashboardCardService $dashboard,
        private readonly PaymentBookService $paymentBook,
    ) {}

    /**
     * @return array{
     *     key: string,
     *     title: string,
     *     subtitle: string,
     *     headers: list<string>,
     *     rows: list<list<string|int|float>>,
     *     filename: string
     * }
     */
    public function export(string $key): array
    {
        if (! in_array($key, self::KEYS, true)) {
            throw new InvalidArgumentException('Unknown dashboard card export key.');
        }

        return match ($key) {
            'net-amount' => $this->netAmountExport(),
            'net-amount-you-gave' => $this->netAmountExport('you_gave'),
            'net-amount-you-got' => $this->netAmountExport('you_got'),
            'unpaid-dues' => $this->unpaidDuesExport(),
            'cheque-clearance' => $this->chequeClearanceExport(),
            'credit-payment' => $this->creditPaymentExport(),
            'payment-book' => $this->paymentBookExport(),
            'payment-history' => $this->paymentHistoryExport(),
            'employee-performance' => $this->employeePerformanceExport(),
            'expiring' => $this->stockAlertExport(
                'expiring',
                'Count Of Expiring Items',
                EntryStock::query()
                    ->with('medicine')
                    ->whereNotNull('exp_date')
                    ->whereDate('exp_date', '<', now()->toDateString())
                    ->orderBy('exp_date'),
            ),
            'nearest-expiry' => $this->stockAlertExport(
                'nearest-expiry',
                'Nearest Expiry (within 40 days)',
                EntryStock::query()
                    ->with('medicine')
                    ->whereNotNull('exp_date')
                    ->whereDate('exp_date', '>=', now()->toDateString())
                    ->whereDate('exp_date', '<=', now()->addDays(40)->toDateString())
                    ->orderBy('exp_date'),
            ),
            'item-to-expire' => $this->stockAlertExport(
                'item-to-expire',
                'Item To Expire (60–120 days)',
                EntryStock::query()
                    ->with('medicine')
                    ->whereNotNull('exp_date')
                    ->whereDate('exp_date', '>=', now()->addDays(60)->toDateString())
                    ->whereDate('exp_date', '<=', now()->addDays(120)->toDateString())
                    ->orderBy('exp_date'),
            ),
            'low-stock' => $this->stockAlertExport(
                'low-stock',
                'Count Of Low Stock (< 50)',
                EntryStock::query()
                    ->with('medicine')
                    ->where('stock', '<', 50)
                    ->orderBy('stock')
                    ->orderBy('id'),
            ),
            'store1' => $this->storeExport('store1'),
            'store2' => $this->storeExport('store2'),
            'store3' => $this->storeExport('store3'),
        };
    }

    /**
     * @param  'you_gave'|'you_got'|null  $bucket
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function netAmountExport(?string $bucket = null): array
    {
        $date = Carbon::yesterday()->toDateString();
        $breakdown = $this->dashboard->netAmountYesterdayBreakdown($date);
        $includeGave = $bucket === null || $bucket === 'you_gave';
        $includeGot = $bucket === null || $bucket === 'you_got';

        if ($bucket === 'you_gave') {
            $headers = ['Invoice', 'Supplier', 'Date', 'Balance', 'Total', 'Status'];
            $rows = [];
            $title = 'You Gave (Not Paid)';
            $key = 'net-amount-you-gave';
        } elseif ($bucket === 'you_got') {
            $headers = ['Invoice', 'Customer', 'Date', 'Mode', 'Balance', 'Total', 'Status'];
            $rows = [];
            $title = 'You Got (Pending)';
            $key = 'net-amount-you-got';
        } else {
            $headers = ['Section', 'Invoice', 'Party', 'Date', 'Balance', 'Total'];
            $rows = [
                ['Paid Total', '', '', $date, '', number_format($breakdown['paid_total'], 2, '.', '')],
                ['You Gave (Not Paid)', '', '', $date, number_format($breakdown['you_gave'], 2, '.', ''), ''],
                ['You Got (Pending)', '', '', $date, number_format($breakdown['you_got'], 2, '.', ''), ''],
            ];
            $title = 'Net Amount (Yesterday)';
            $key = 'net-amount';
        }

        if ($includeGave) {
            $supplierInvoices = SupplierInvoice::query()
                ->with('supplier')
                ->whereDate('invoice_date', $date)
                ->where('state', 'posted')
                ->orderByDesc('id')
                ->limit(self::MAX_ROWS)
                ->get();

            foreach ($supplierInvoices as $invoice) {
                $number = method_exists($invoice, 'displayNumber')
                    ? $invoice->displayNumber()
                    : (string) ($invoice->supplier_invoice_no ?? $invoice->invoice_number ?? '#'.$invoice->id);

                if ($bucket === 'you_gave') {
                    $rows[] = [
                        $number,
                        (string) ($invoice->supplier?->name ?? ''),
                        optional($invoice->invoice_date)->format('d/m/Y') ?? $date,
                        number_format((float) $invoice->balance, 2, '.', ''),
                        number_format((float) $invoice->total, 2, '.', ''),
                        (string) ($invoice->state ?? ''),
                    ];
                } else {
                    $rows[] = [
                        'You Gave',
                        $number,
                        (string) ($invoice->supplier?->name ?? ''),
                        optional($invoice->invoice_date)->format('d/m/Y') ?? $date,
                        number_format((float) $invoice->balance, 2, '.', ''),
                        number_format((float) $invoice->total, 2, '.', ''),
                    ];
                }
            }
        }

        if ($includeGot) {
            $remaining = max(0, self::MAX_ROWS - count($rows));
            $customerInvoices = CustomerInvoice::query()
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
                })
                ->orderByDesc('id')
                ->limit($remaining)
                ->get();

            foreach ($customerInvoices as $invoice) {
                if ($bucket === 'you_got') {
                    $rows[] = [
                        $invoice->displayNumber(),
                        (string) ($invoice->customer?->name ?? 'Walk-in'),
                        optional($invoice->invoice_date)->format('d/m/Y') ?? $date,
                        (string) ($invoice->payment_mode ?? ''),
                        number_format((float) $invoice->balance, 2, '.', ''),
                        number_format((float) $invoice->total, 2, '.', ''),
                        (string) ($invoice->payment_state ?? $invoice->state ?? ''),
                    ];
                } else {
                    $rows[] = [
                        'You Got',
                        $invoice->displayNumber(),
                        (string) ($invoice->customer?->name ?? ''),
                        optional($invoice->invoice_date)->format('d/m/Y') ?? $date,
                        number_format((float) $invoice->balance, 2, '.', ''),
                        number_format((float) $invoice->total, 2, '.', ''),
                    ];
                }
            }
        }

        return $this->payload($key, $title, 'Report date '.$date, $headers, $rows);
    }

    /**
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function unpaidDuesExport(): array
    {
        $invoices = CustomerInvoice::query()
            ->with('customer')
            ->unpaidDues()
            ->orderByDesc('invoice_date')
            ->limit(self::MAX_ROWS)
            ->get();

        $rows = [];
        foreach ($invoices as $invoice) {
            $rows[] = [
                $invoice->displayNumber(),
                (string) ($invoice->customer?->name ?? ''),
                optional($invoice->invoice_date)->format('d/m/Y') ?? '',
                number_format((float) $invoice->balance, 2, '.', ''),
                number_format((float) $invoice->total, 2, '.', ''),
                (string) ($invoice->payment_state ?? ''),
            ];
        }

        return $this->payload(
            'unpaid-dues',
            'Unpaid Dues',
            'Outstanding customer balances',
            ['Invoice', 'Customer', 'Date', 'Balance', 'Total', 'Payment State'],
            $rows,
        );
    }

    /**
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function chequeClearanceExport(): array
    {
        $cheques = ChequeEntry::query()
            ->with(['customer', 'bankDetail'])
            ->whereDate('deposit_date', now()->toDateString())
            ->whereIn('state', ['posted', 'paid', 'cleared'])
            ->orderByDesc('id')
            ->limit(self::MAX_ROWS)
            ->get();

        $rows = [];
        foreach ($cheques as $cheque) {
            $rows[] = [
                (string) ($cheque->name ?? ''),
                (string) ($cheque->cheque_no ?? ''),
                (string) ($cheque->customer?->name ?? ''),
                number_format((float) $cheque->cheque_amount, 2, '.', ''),
                optional($cheque->cheque_date)->format('d/m/Y') ?? '',
                optional($cheque->deposit_date)->format('d/m/Y') ?? '',
                (string) ($cheque->bankDetail?->bank_name ?? ''),
                (string) ($cheque->state ?? ''),
            ];
        }

        return $this->payload(
            'cheque-clearance',
            'Today Cheque Clearance',
            'Deposit date '.now()->format('d/m/Y'),
            ['Reference', 'Cheque No', 'Customer', 'Amount', 'Cheque Date', 'Deposit Date', 'Bank', 'State'],
            $rows,
        );
    }

    /**
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function creditPaymentExport(): array
    {
        $payments = PartnerPayment::query()
            ->with(['customer', 'responsiblePerson'])
            ->where('state', 'confirmed')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(self::MAX_ROWS)
            ->get();

        $rows = [];
        foreach ($payments as $payment) {
            $rows[] = [
                (string) ($payment->name ?? ''),
                (string) ($payment->customer?->name ?? ''),
                optional($payment->date)->format('d/m/Y') ?? '',
                (string) ($payment->payment_mode ?? ''),
                number_format((float) $payment->received_amount, 2, '.', ''),
                (string) ($payment->responsiblePerson?->name ?? ''),
                (string) ($payment->state ?? ''),
            ];
        }

        return $this->payload(
            'credit-payment',
            'Credit Payment History',
            'Confirmed customer payments',
            ['Reference', 'Customer', 'Date', 'Mode', 'Amount', 'Responsible', 'State'],
            $rows,
        );
    }

    /**
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function paymentBookExport(): array
    {
        $today = now()->toDateString();
        $data = $this->paymentBook->getPaymentBook([
            'date_from' => $today,
            'date_to' => $today,
            'customer_type' => 'all',
        ]);

        $rows = [];
        foreach (array_slice($data['invoices'] ?? [], 0, self::MAX_ROWS) as $invoice) {
            $rows[] = [
                (string) ($invoice['invoice_number'] ?? ''),
                (string) ($invoice['customer_name'] ?? ''),
                (string) ($invoice['invoice_date'] ?? ''),
                number_format((float) ($invoice['balance'] ?? 0), 2, '.', ''),
                number_format((float) ($invoice['total'] ?? 0), 2, '.', ''),
                (string) ($invoice['payment_mode'] ?? ''),
                (string) ($invoice['payment_state'] ?? ''),
            ];
        }

        return $this->payload(
            'payment-book',
            'Payment Book',
            'Date '.$today,
            ['Invoice', 'Customer', 'Date', 'Balance', 'Total', 'Pay Mode', 'Payment State'],
            $rows,
        );
    }

    /**
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function paymentHistoryExport(): array
    {
        $invoices = CustomerInvoice::query()
            ->with('customer')
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->limit(self::MAX_ROWS)
            ->get();

        $rows = [];
        foreach ($invoices as $invoice) {
            $rows[] = [
                $invoice->displayNumber(),
                (string) ($invoice->customer?->name ?? ''),
                optional($invoice->invoice_date)->format('d/m/Y') ?? '',
                number_format((float) $invoice->balance, 2, '.', ''),
                number_format((float) $invoice->total, 2, '.', ''),
                (string) ($invoice->payment_mode ?? ''),
                (string) ($invoice->payment_state ?? ''),
                (string) ($invoice->state ?? ''),
            ];
        }

        return $this->payload(
            'payment-history',
            'Payment History',
            'Customer invoices including B2B',
            ['Invoice', 'Customer', 'Date', 'Balance', 'Total', 'Pay Mode', 'Payment State', 'State'],
            $rows,
        );
    }

    /**
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function employeePerformanceExport(): array
    {
        $today = now()->toDateString();
        $todayByBilledUser = CustomerInvoice::query()
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('state', 'posted')
            ->whereDate('invoice_date', $today)
            ->whereNotNull('billed_by')
            ->selectRaw('billed_by, COUNT(*) as invoice_count, COALESCE(SUM(total), 0) as total_amount')
            ->groupBy('billed_by')
            ->get()
            ->keyBy('billed_by');

        $workers = User::query()
            ->orderBy('name')
            ->orderBy('id')
            ->limit(self::MAX_ROWS)
            ->get(['id', 'name', 'email']);

        $rows = [];
        foreach ($workers as $user) {
            $todayRow = $todayByBilledUser->get($user->id);
            $rows[] = [
                (string) ($user->name ?: $user->email),
                (string) ($user->email ?? ''),
                (int) ($todayRow->invoice_count ?? 0),
                number_format((float) ($todayRow->total_amount ?? 0), 2, '.', ''),
            ];
        }

        return $this->payload(
            'employee-performance',
            'Employee Performance',
            'Posted bills for '.$today,
            ['Employee', 'Email', 'Today Bills', 'Today Amount'],
            $rows,
        );
    }

    /**
     * @param  Builder<EntryStock>  $query
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function stockAlertExport(string $key, string $title, $query): array
    {
        $items = $query->limit(self::MAX_ROWS)->get();
        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                (string) ($item->medicine?->name ?? '#'.$item->id),
                (string) ($item->batch ?? ''),
                number_format((float) $item->stock, 2, '.', ''),
                optional($item->exp_date)->format('d/m/Y') ?? '',
                number_format((float) $item->mrp, 2, '.', ''),
            ];
        }

        return $this->payload(
            $key,
            $title,
            'Dashboard stock alert',
            ['Medicine', 'Batch', 'Stock', 'Expiry', 'MRP'],
            $rows,
        );
    }

    /**
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function storeExport(string $key): array
    {
        $officeKey = match ($key) {
            'store1' => PharmacyOffice::mainKey(),
            'store2' => 'branch',
            'store3' => 'store3',
            default => PharmacyOffice::mainKey(),
        };
        $label = PharmacyOffice::label($officeKey);
        $office = PharmacyOffice::find($officeKey);

        $headers = ['Medicine', 'Batch', 'Stock', 'Hold Qty', 'Expiry', 'MRP'];
        $rows = [];

        if ($office === null) {
            return $this->payload($key, strtoupper($key), 'Office offline / not configured', $headers, $rows);
        }

        try {
            $items = EntryStock::on($office['connection'])
                ->with('medicine')
                ->whereRaw('(stock - hold_qty) > 0')
                ->orderBy('id')
                ->limit(self::MAX_ROWS)
                ->get();
        } catch (Throwable) {
            return $this->payload($key, $label, 'Office offline', $headers, $rows);
        }

        foreach ($items as $item) {
            $rows[] = [
                (string) ($item->medicine?->name ?? '#'.$item->id),
                (string) ($item->batch ?? ''),
                number_format((float) $item->stock, 2, '.', ''),
                number_format((float) $item->hold_qty, 2, '.', ''),
                optional($item->exp_date)->format('d/m/Y') ?? '',
                number_format((float) $item->mrp, 2, '.', ''),
            ];
        }

        return $this->payload($key, $label, 'In-stock batches', $headers, $rows);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float>>  $rows
     * @return array{key: string, title: string, subtitle: string, headers: list<string>, rows: list<list<string|int|float>>, filename: string}
     */
    private function payload(string $key, string $title, string $subtitle, array $headers, array $rows): array
    {
        return [
            'key' => $key,
            'title' => $title,
            'subtitle' => $subtitle,
            'headers' => $headers,
            'rows' => $rows,
            'filename' => str_replace(' ', '_', $title).'_'.now()->format('Y-m-d'),
        ];
    }
}
