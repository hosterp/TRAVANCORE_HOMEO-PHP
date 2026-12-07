<?php

namespace App\Services\Pharmacy;

use App\Models\ChequeEntry;
use App\Models\CustomerInvoice;
use App\Models\EntryStock;
use App\Models\PartnerPayment;
use App\Models\PharmacyHomeCard;
use App\Models\SupplierInvoice;
use App\Support\PharmacyOffice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Port of Odoo pharmacy.home KPI cards (counts + styling).
 */
class DashboardCardService
{
    private const KPI_CACHE_SECONDS = 45;

    private const STYLE_MAP = [
        'STORE' => ['icon' => 'fa-building', 'accent' => 'accent-store'],
        'NET AMOUNT' => ['icon' => 'fa-line-chart', 'accent' => 'accent-sales'],
        'CREDIT PAYMENT' => ['icon' => 'fa-credit-card', 'accent' => 'accent-payment'],
        'PAYMENT BOOK' => ['icon' => 'fa-book', 'accent' => 'accent-payment'],
        'PAYMENT HISTORY' => ['icon' => 'fa-file-text-o', 'accent' => 'accent-invoice'],
        'UNPAID DUES' => ['icon' => 'fa-exclamation-circle', 'accent' => 'accent-dues'],
        'LOW STOCK' => ['icon' => 'fa-cubes', 'accent' => 'accent-stock'],
        'EXPIRING' => ['icon' => 'fa-clock-o', 'accent' => 'accent-expiry'],
        'EXPIRY' => ['icon' => 'fa-calendar-times-o', 'accent' => 'accent-expiry'],
        'NEAREST EXPIRY' => ['icon' => 'fa-hourglass-start', 'accent' => 'accent-expiry'],
        'ITEM TO EXPIRE' => ['icon' => 'fa-hourglass-half', 'accent' => 'accent-expiry'],
        'CHEQUE CLEARANCE' => ['icon' => 'fa-university', 'accent' => 'accent-payment'],
        'EMPLOYEE PERFORMANCE' => ['icon' => 'fa-users', 'accent' => 'accent-payment'],
    ];

    public function getCards(): array
    {
        $cards = PharmacyHomeCard::orderBy('sequence')->orderBy('id')->get();

        if ($cards->isEmpty()) {
            $cards = collect($this->defaultCardDefinitions())->map(function (array $definition, int $index) {
                return new PharmacyHomeCard([
                    'id' => $index + 1,
                    'name' => $definition['name'],
                    'sequence' => $definition['sequence'],
                ]);
            });
        }

        return $cards
            ->map(function (PharmacyHomeCard $card) {
                $style = $this->resolveStyle($card->name);
                $count = $this->cachedKpi(
                    'count:'.md5(strtoupper($card->name)),
                    fn (): string => $this->computeCount($card->name),
                );

                return [
                    'id' => $card->id,
                    'name' => $card->name,
                    'sequence' => $card->sequence,
                    'icon' => $style['icon'],
                    'accent' => $style['accent'],
                    'count_display' => $count,
                    'secondary_lines' => $this->secondaryLines($card->name),
                    'detail_route' => $this->detailRoute($card->name),
                ];
            })
            ->all();
    }

    /**
     * @param  callable(): string  $callback
     */
    private function cachedKpi(string $key, callable $callback): string
    {
        if (app()->runningUnitTests()) {
            return $callback();
        }

        return (string) Cache::remember(
            'pharmacy.dashboard.kpi.'.$key,
            self::KPI_CACHE_SECONDS,
            $callback,
        );
    }

    /**
     * @return list<array{name: string, sequence: int}>
     */
    private function defaultCardDefinitions(): array
    {
        return [
            ['name' => 'Net Amount (Yesterday)', 'sequence' => 10],
            ['name' => 'Unpaid Dues', 'sequence' => 20],
            ['name' => 'Today Cheque Clearance', 'sequence' => 30],
            ['name' => 'Credit Payment History', 'sequence' => 40],
            ['name' => 'Payment Book', 'sequence' => 50],
            ['name' => 'Payment History', 'sequence' => 60],
            ['name' => 'Employee Performance', 'sequence' => 70],
            ['name' => 'Count Of Expiring Items', 'sequence' => 80],
            ['name' => 'Nearest Expiry', 'sequence' => 90],
            ['name' => 'Item To Expire', 'sequence' => 100],
            ['name' => 'Count Of Low Stock', 'sequence' => 110],
            ['name' => 'STORE1', 'sequence' => 120],
            ['name' => 'STORE2', 'sequence' => 130],
            ['name' => 'STORE3', 'sequence' => 140],
        ];
    }

    private function resolveStyle(string $name): array
    {
        $upper = strtoupper($name);
        foreach (self::STYLE_MAP as $keyword => $style) {
            if (str_contains($upper, $keyword)) {
                return $style;
            }
        }

        return ['icon' => 'fa-bar-chart', 'accent' => 'accent-default'];
    }

    /**
     * Customer paid invoice total for the report date (main Net Amount card value).
     */
    public function customerPaidTotalYesterday(?string $date = null): float
    {
        $date = $date ? Carbon::parse($date)->toDateString() : Carbon::yesterday()->toDateString();

        $resolve = function () use ($date): float {
            return round((float) $this->baseCustomerInvoices()
                ->whereDate('invoice_date', $date)
                ->where('payment_state', 'paid')
                ->sum('total'), 2);
        };

        if (app()->runningUnitTests()) {
            return $resolve();
        }

        return (float) Cache::remember(
            'pharmacy.dashboard.net_amount.paid.'.$date,
            self::KPI_CACHE_SECONDS,
            $resolve,
        );
    }

    /**
     * Report-date Sale Report totals:
     * - You Gave (Not Paid): unpaid supplier bill balances
     * - You Got (Pending): pending customer payment balances
     * Main Net Amount card uses customerPaidTotalYesterday() (customer paid total).
     *
     * @return array{report_date: string, you_got: float, you_gave: float, paid_total: float}
     */
    public function netAmountYesterdayBreakdown(?string $date = null): array
    {
        $date = $date ? Carbon::parse($date)->toDateString() : Carbon::yesterday()->toDateString();

        $resolve = function () use ($date): array {
            $youGave = SupplierInvoice::query()
                ->whereDate('invoice_date', $date)
                ->where('state', 'posted')
                ->sum('balance');

            $youGot = $this->baseCustomerInvoices()
                ->where('is_credit_note', false)
                ->where('is_debit_note', false)
                ->whereDate('invoice_date', $date)
                ->where(function ($q) {
                    $q->whereNull('payment_state')
                        ->orWhereNotIn('payment_state', ['paid', 'in_payment', 'reversed']);
                })
                ->sum('balance');

            return [
                'report_date' => $date,
                'you_got' => round((float) $youGot, 2),
                'you_gave' => round((float) $youGave, 2),
                'paid_total' => $this->customerPaidTotalYesterday($date),
            ];
        };

        if (app()->runningUnitTests()) {
            return $resolve();
        }

        /** @var array{report_date: string, you_got: float, you_gave: float, paid_total: float} $cached */
        $cached = Cache::remember(
            'pharmacy.dashboard.net_amount.'.$date,
            self::KPI_CACHE_SECONDS,
            $resolve,
        );

        return $cached;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function secondaryLines(string $name): array
    {
        $upper = strtoupper($name);

        if (str_contains($upper, 'NET AMOUNT')) {
            $breakdown = $this->netAmountYesterdayBreakdown();

            return [
                ['label' => 'You Gave', 'value' => '₹ '.number_format($breakdown['you_gave'], 2)],
                ['label' => 'You Got', 'value' => '₹ '.number_format($breakdown['you_got'], 2)],
            ];
        }

        $officeKey = $this->storeOfficeKey($name);
        if ($officeKey !== null) {
            return [
                [
                    'label' => 'Office',
                    'value' => PharmacyOffice::label($officeKey),
                ],
            ];
        }

        return [];
    }

    /**
     * Map dashboard STORE1 / STORE2 / STORE3 cards onto configured pharmacy offices.
     */
    private function storeOfficeKey(string $name): ?string
    {
        $compact = strtoupper((string) preg_replace('/\s+/', '', $name));

        if (preg_match('/^STORE0*1$/', $compact) === 1) {
            return PharmacyOffice::mainKey();
        }

        if (preg_match('/^STORE0*2$/', $compact) === 1) {
            return 'branch';
        }

        if (preg_match('/^STORE0*3$/', $compact) === 1) {
            return 'store3';
        }

        return null;
    }

    private function storeStockCount(string $officeKey): string
    {
        $office = PharmacyOffice::find($officeKey);
        if ($office === null) {
            return 'Offline';
        }

        try {
            return (string) EntryStock::on($office['connection'])
                ->whereRaw('(stock - hold_qty) > 0')
                ->count();
        } catch (Throwable) {
            return 'Offline';
        }
    }

    private function baseCustomerInvoices()
    {
        return CustomerInvoice::query()
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false);
    }

    private function computeCount(string $name): string
    {
        $upper = strtoupper($name);

        if (str_contains($upper, 'NET AMOUNT')) {
            return '₹ '.number_format($this->customerPaidTotalYesterday(), 2);
        }
        if (str_contains($upper, 'PAYMENT BOOK') || (str_contains($upper, 'PAYMENT HISTORY') && ! str_contains($upper, 'CREDIT'))) {
            return (string) $this->baseCustomerInvoices()->count();
        }
        if (str_contains($upper, 'UNPAID DUES')) {
            return (string) CustomerInvoice::query()->unpaidDues()->count();
        }
        if (str_contains($upper, 'CHEQUE CLEARANCE') || str_contains($upper, 'TODAY CHEQUE')) {
            return (string) ChequeEntry::query()
                ->whereDate('deposit_date', Carbon::today())
                ->whereIn('state', ['posted', 'paid'])
                ->count();
        }
        if (str_contains($upper, 'CREDIT PAYMENT')) {
            return (string) PartnerPayment::query()->where('state', 'confirmed')->count();
        }
        if (str_contains($upper, 'EMPLOYEE PERFORMANCE')) {
            return (string) $this->baseCustomerInvoices()
                ->where('state', 'posted')
                ->whereDate('invoice_date', Carbon::today())
                ->count();
        }
        if (str_contains($upper, 'COUNT OF EXPIRING') || (str_contains($upper, 'EXPIRING ITEMS') && ! str_contains($upper, 'NEAREST') && ! str_contains($upper, 'ITEM TO'))) {
            return (string) EntryStock::query()->whereDate('exp_date', '<', Carbon::today())->count();
        }
        if (str_contains($upper, 'NEAREST EXPIRY')) {
            return (string) EntryStock::query()
                ->whereBetween('exp_date', [Carbon::today(), Carbon::today()->addDays(40)])
                ->count();
        }
        if (str_contains($upper, 'ITEM TO EXPIRE')) {
            return (string) EntryStock::query()
                ->whereBetween('exp_date', [Carbon::today()->addDays(60), Carbon::today()->addDays(120)])
                ->count();
        }
        if (str_contains($upper, 'LOW STOCK')) {
            return (string) EntryStock::query()->where('stock', '<', 50)->count();
        }
        $storeOfficeKey = $this->storeOfficeKey($name);
        if ($storeOfficeKey !== null) {
            return $this->storeStockCount($storeOfficeKey);
        }

        return '0';
    }

    private function detailRoute(string $name): ?string
    {
        $upper = strtoupper($name);
        if (str_contains($upper, 'PAYMENT BOOK')) {
            return route('payment-book.index');
        }
        if (str_contains($upper, 'PAYMENT HISTORY') && ! str_contains($upper, 'CREDIT')) {
            // Include B2B tax invoices alongside cash/credit bills.
            return route('customer-invoices.index', ['include_b2b' => 1]);
        }
        if (str_contains($upper, 'NET AMOUNT')) {
            return route('reports.net-amount');
        }
        if (str_contains($upper, 'UNPAID DUES')) {
            return route('unpaid-dues.index');
        }
        if (str_contains($upper, 'CHEQUE')) {
            return route('cheque-entries.index', ['filter' => 'today_clearance']);
        }
        if (str_contains($upper, 'CREDIT PAYMENT')) {
            return route('partner-payments.index');
        }
        if (str_contains($upper, 'NEAREST EXPIRY')) {
            return route('stock-alerts.nearest');
        }
        if (str_contains($upper, 'ITEM TO EXPIRE')) {
            return route('stock-alerts.item-to-expire');
        }
        if (str_contains($upper, 'EXPIRING')) {
            return route('stock-alerts.expired');
        }
        if (str_contains($upper, 'LOW STOCK')) {
            return route('stock-alerts.low-stock');
        }
        if (str_contains($upper, 'EMPLOYEE')) {
            return route('employee-performance.index');
        }

        $storeOfficeKey = $this->storeOfficeKey($name);
        if ($storeOfficeKey !== null) {
            if (PharmacyOffice::find($storeOfficeKey) !== null) {
                return route('stock.entries.index', ['office' => $storeOfficeKey]);
            }

            // Branch office not configured yet — open location transfer so staff can still act.
            return route('stock.transfers.create');
        }

        return null;
    }
}
