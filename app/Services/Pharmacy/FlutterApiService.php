<?php

namespace App\Services\Pharmacy;

use App\Models\ChequeEntry;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\EntryStock;
use App\Models\PartnerPayment;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyRack;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use App\Support\Auditing\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Port of Odoo pharmacy_mgmnt Flutter / JSON API helpers.
 */
class FlutterApiService
{
    public function __construct(
        private readonly CustomerInvoiceService $customerInvoices,
        private readonly SupplierInvoiceService $supplierInvoices,
        private readonly PaymentAllocationService $payments,
        private readonly PaymentBookService $paymentBook,
        private readonly DashboardCardService $dashboard,
        private readonly ChequePaymentSyncService $chequeSync,
    ) {}

    public function parseQrUid(?string $qrData): string
    {
        $uid = trim((string) $qrData);
        if ($uid === '') {
            return '';
        }

        if (str_contains($uid, 'UID:')) {
            foreach (preg_split('/\R/', $uid) ?: [] as $part) {
                $part = trim($part);
                if (str_starts_with($part, 'UID:')) {
                    $uid = trim(substr($part, 4));
                    break;
                }
            }
        }

        foreach (['SUPPLIER:', 'PACKING:', 'CUSTOMER:'] as $prefix) {
            if (str_starts_with($uid, $prefix)) {
                $uid = substr($uid, strlen($prefix));
            }
        }

        return trim($uid);
    }

    /**
     * @return array{status: string, message?: string, data?: array<string, mixed>}
     */
    public function fetchLineDetailsByUid(string $uid): array
    {
        $uid = $this->parseQrUid($uid);
        if ($uid === '') {
            return ['status' => 'error', 'message' => 'Missing uid'];
        }

        $supplierLine = $this->resolveSupplierReferenceLine($uid);
        if ($supplierLine) {
            return ['status' => 'success', 'data' => $this->serializeSupplierLineDetails($supplierLine, $uid)];
        }

        $stock = EntryStock::query()
            ->with(['medicine', 'potency', 'packing', 'company', 'group', 'rack'])
            ->where('line_uid', $uid)
            ->first();

        if (! $stock) {
            return ['status' => 'error', 'message' => "Item with UID {$uid} not found"];
        }

        return ['status' => 'success', 'data' => $this->serializeStockDetails($stock, $uid)];
    }

    /**
     * Resolve live entry stock for a product QR / barcode scan on cash-credit invoices.
     */
    public function resolveEntryStockForQr(?string $qrData): ?EntryStock
    {
        $qrData = trim((string) $qrData);
        if ($qrData === '') {
            return null;
        }

        $supplierLine = $this->resolveSupplierReferenceLine($qrData);

        return $this->resolveStockForScan($qrData, $supplierLine);
    }

    public function resolveSupplierReferenceLine(?string $qrData): ?SupplierInvoiceLine
    {
        $qrData = trim((string) $qrData);
        if ($qrData === '') {
            return null;
        }

        if (str_starts_with($qrData, 'BK_')) {
            $parts = explode('_', substr($qrData, 3));
            if (count($parts) >= 4) {
                $medicineId = (int) ($parts[0] ?? 0);
                $potencyId = (int) ($parts[1] ?? 0);
                $packId = (int) ($parts[2] ?? 0);
                $companyId = (int) ($parts[3] ?? 0);
                if ($medicineId > 0) {
                    $query = SupplierInvoiceLine::query()->where('medicine_id', $medicineId);
                    if ($potencyId > 0) {
                        $query->where('potency_id', $potencyId);
                    }
                    if ($packId > 0) {
                        $query->where('packing_id', $packId);
                    }
                    if ($companyId > 0) {
                        $query->where('company_id', $companyId);
                    }

                    return $query->orderByDesc('id')->first();
                }
            }
        }

        $uid = $this->parseQrUid($qrData);
        if ($uid === '') {
            return null;
        }

        return SupplierInvoiceLine::query()->where('line_uid', $uid)->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getStockList(array $filters): array
    {
        $query = EntryStock::query()->with(['medicine', 'potency', 'packing', 'company', 'group', 'rack']);

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('batch', 'like', "%{$search}%")
                    ->orWhere('line_uid', 'like', "%{$search}%")
                    ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%{$search}%"));
            });
        }
        foreach (['medicine_id', 'potency_id'] as $key) {
            if (! empty($filters[$key])) {
                $query->where($key, (int) $filters[$key]);
            }
        }
        if (! empty($filters['packing_id'])) {
            $query->where('packing_id', (int) $filters['packing_id']);
        }
        if (! empty($filters['pharmacy_company_id'] ?? $filters['company_id'] ?? null)) {
            $query->where('company_id', (int) ($filters['pharmacy_company_id'] ?? $filters['company_id']));
        }
        if (! empty($filters['pharmacy_group_id'] ?? $filters['group_id'] ?? null)) {
            $query->where('group_id', (int) ($filters['pharmacy_group_id'] ?? $filters['group_id']));
        }
        if (! empty($filters['rack_id'])) {
            $query->where('rack_id', (int) $filters['rack_id']);
        }
        if (! empty($filters['batch'])) {
            $query->where('batch', $filters['batch']);
        }
        if ($from = $filters['stock_date_from'] ?? $filters['date_from'] ?? null) {
            $query->whereDate('stock_date', '>=', $from);
        }
        if ($to = $filters['stock_date_to'] ?? $filters['date_to'] ?? null) {
            $query->whereDate('stock_date', '<=', $to);
        }
        if (filter_var($filters['only_available'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->whereRaw('(stock - hold_qty) > 0');
        }

        $getAll = filter_var($filters['get_all'] ?? $filters['full_list'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $limit = $getAll ? 5000 : min(max((int) ($filters['limit'] ?? 100), 1), 500);
        $offset = max((int) ($filters['offset'] ?? 0), 0);
        $total = (clone $query)->count();

        $items = $query->orderByDesc('id')->offset($offset)->limit($limit)->get()
            ->map(fn (EntryStock $row) => [
                'id' => $row->id,
                'medicine_id' => $row->medicine_id,
                'medicine_name' => $row->medicine?->name,
                'potency' => $row->potency?->name,
                'packing' => $row->packing?->name,
                'company' => $row->company?->name,
                'group' => $row->group?->name,
                'rack' => $row->rack?->name,
                'batch' => $row->batch,
                'stock' => (float) $row->stock,
                'hold_qty' => (float) $row->hold_qty,
                'available_qty' => $row->availableQty(),
                'mrp' => (float) $row->mrp,
                'unit_price' => (float) $row->unit_price,
                'exp_date' => $this->formatFlexibleDate($row->exp_date),
                'mfd_date' => $this->formatFlexibleDate($row->mfd_date),
                'hsn_code' => $row->hsn_code,
                'line_uid' => $row->line_uid,
                'stock_date' => $this->formatFlexibleDate($row->stock_date),
            ])->values()->all();

        return [
            'count' => count($items),
            'total_count' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'items' => $items,
            'stock_list' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getCustomerInvoiceList(array $filters): array
    {
        $query = $this->baseCustomerInvoiceQuery($filters);
        $limit = min(max((int) ($filters['limit'] ?? 200), 1), 500);
        $rows = $query->orderByDesc('invoice_date')->orderByDesc('id')->limit($limit)->get();

        $invoiceList = $rows->map(function (CustomerInvoice $inv) {
            $created = $this->createDateTime($inv);

            return [
                'id' => $inv->id,
                'invoice_id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'invoice_date' => $inv->invoice_date?->toDateString(),
                'create_date' => $created,
                'created_at' => $created,
                'create_datetime' => $created,
                'create_date_display' => $this->createDateTimeDisplay($inv),
                'customer_id' => $inv->pharmacy_customer_id,
                'customer_name' => $inv->customer?->name,
                'state' => $inv->state,
                'payment_state' => $inv->payment_state,
                'total' => (float) $inv->total,
                'balance' => (float) $inv->balance,
                'is_packing_invoice' => (bool) $inv->is_packing_invoice,
            ];
        })->values()->all();

        return [
            'invoice_list' => $invoiceList,
            'invoice_numbers' => array_values(array_filter(array_column($invoiceList, 'invoice_number'))),
            'count' => count($invoiceList),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getCustomerInvoicePageList(array $filters): array
    {
        $query = $this->baseCustomerInvoiceQuery($filters);
        $getAll = filter_var($filters['get_all'] ?? $filters['full_list'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $limit = $getAll ? 5000 : min(max((int) ($filters['limit'] ?? 100), 1), 500);
        $offset = max((int) ($filters['offset'] ?? 0), 0);
        $total = (clone $query)->count();

        $invoices = $query->orderByDesc('invoice_date')->orderByDesc('id')
            ->offset($offset)->limit($limit)->get()
            ->map(fn (CustomerInvoice $inv) => $this->serializeCustomerInvoiceSummary($inv))
            ->values()->all();

        return [
            'invoices' => $invoices,
            'invoice_list' => $invoices,
            'count' => count($invoices),
            'total_count' => $total,
            'limit' => $limit,
            'offset' => $offset,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCustomerInvoiceDetail(int|string|null $invoiceId): array
    {
        $invoice = CustomerInvoice::query()
            ->with([
                'customer',
                'lines.medicine',
                'lines.potency',
                'lines.packing',
                'lines.company',
                'lines.group',
                'lines.rack',
                'lines.entryStock',
            ])
            ->find($invoiceId);

        if (! $invoice) {
            throw new InvalidArgumentException('Invoice not found');
        }

        return $this->serializeCustomerInvoiceDetail($invoice);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getSupplierInvoiceList(array $filters): array
    {
        $query = SupplierInvoice::query()->with('supplier');

        if (! empty($filters['partner_id'])) {
            $query->where('pharmacy_supplier_id', (int) $filters['partner_id']);
        }
        if (! empty($filters['state'])) {
            $query->where('state', $filters['state']);
        }

        $limit = min(max((int) ($filters['limit'] ?? 200), 1), 500);
        $rows = $query->orderByDesc('invoice_date')->orderByDesc('id')->limit($limit)->get();

        $invoiceList = $rows->map(fn (SupplierInvoice $inv) => [
            'id' => $inv->id,
            'invoice_id' => $inv->id,
            'invoice_number' => $inv->pharmacy_inv_no ?: $inv->supplier_invoice_no,
            'pharmacy_inv_no' => $inv->pharmacy_inv_no,
            'supplier_invoice_no' => $inv->supplier_invoice_no,
            'invoice_date' => $inv->invoice_date?->toDateString(),
            'supplier_id' => $inv->pharmacy_supplier_id,
            'supplier_name' => $inv->supplier?->name,
            'state' => $inv->state,
            'total' => (float) $inv->total,
            'balance' => (float) $inv->balance,
        ])->values()->all();

        return [
            'invoice_list' => $invoiceList,
            'invoice_numbers' => array_values(array_filter(array_column($invoiceList, 'invoice_number'))),
            'count' => count($invoiceList),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getNetAmountYesterday(array $filters): array
    {
        $reportDate = $filters['report_date'] ?? $filters['date'] ?? null;
        $date = $reportDate
            ? Carbon::parse((string) $reportDate)->toDateString()
            : now()->subDay()->toDateString();

        $section = strtolower(trim((string) ($filters['section'] ?? $filters['type'] ?? 'all')));
        $includeDetails = filter_var($filters['include_details'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $breakdown = $this->dashboard->netAmountYesterdayBreakdown($date);
        $youGaveAmount = $breakdown['you_gave'];
        $youGotAmount = $breakdown['you_got'];
        $paidTotal = $breakdown['paid_total'];

        $card = collect($this->dashboard->getCards())
            ->first(fn ($c) => str_contains(strtoupper((string) ($c['name'] ?? '')), 'NET AMOUNT'));

        $summary = [
            'card_name' => 'Net Amount (Yesterday)',
            'report_date' => $date,
            'net_amount' => $paidTotal,
            'amount_display' => $card['count_display'] ?? ('₹ '.number_format($paidTotal, 2)),
            'you_got_paid' => $youGotAmount,
            'you_gave_paid' => $youGaveAmount,
            'you_got_paid_total' => $paidTotal,
            'you_gave_paid_total' => $youGaveAmount,
        ];

        if ($section === 'summary') {
            return $summary;
        }

        $youGot = CustomerInvoice::query()
            ->with('customer:id,name')
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->whereDate('invoice_date', $date)
            ->where(function ($q) {
                $q->whereNull('payment_state')
                    ->orWhereNotIn('payment_state', ['paid', 'in_payment', 'reversed']);
            })
            ->get();

        $youGave = SupplierInvoice::query()
            ->with('supplier:id,name')
            ->whereDate('invoice_date', $date)
            ->where('state', 'posted')
            ->get();

        $mapCustomerInvoice = fn (CustomerInvoice $inv) => [
            'id' => $inv->id,
            'invoice_number' => $inv->invoice_number,
            'customer_name' => $inv->customer?->name,
            'invoice_date' => $inv->invoice_date?->toDateString(),
            'total' => (float) $inv->total,
            'balance' => (float) $inv->balance,
            'payment_state' => $inv->payment_state,
        ];

        $mapSupplierBill = fn (SupplierInvoice $inv) => [
            'id' => $inv->id,
            'invoice_number' => $inv->displayNumber(),
            'supplier_name' => $inv->supplier?->name,
            'invoice_date' => $inv->invoice_date?->toDateString(),
            'total' => (float) $inv->total,
            'balance' => (float) ($inv->balance ?? $inv->total ?? 0),
            'state' => $inv->state,
        ];

        $details = [
            'you_got_invoices' => $includeDetails ? $youGot->map($mapCustomerInvoice)->values()->all() : [],
            'you_gave_bills' => $includeDetails ? $youGave->map($mapSupplierBill)->values()->all() : [],
        ];

        if ($section === 'you_got') {
            return array_merge($summary, ['you_got_invoices' => $details['you_got_invoices']]);
        }
        if ($section === 'you_gave') {
            return array_merge($summary, ['you_gave_bills' => $details['you_gave_bills']]);
        }

        return array_merge($summary, $details);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getPaymentHistory(array $filters): array
    {
        $data = $this->paymentBook->getPaymentBook(array_merge($filters, ['section' => 'list']));
        $data['invoice_list'] = $data['invoices'] ?? [];

        return $data;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getChequeClearance(array $filters): array
    {
        $date = $filters['clearance_date'] ?? $filters['deposit_date'] ?? $filters['date'] ?? now()->toDateString();
        $state = $filters['state'] ?? 'paid';
        $section = strtolower(trim((string) ($filters['section'] ?? $filters['type'] ?? 'all')));
        $includeInvoices = filter_var($filters['include_invoices'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $query = ChequeEntry::query()->with('customer:id,name');

        if ($state !== 'all') {
            $query->where('state', $state);
        }
        $query->whereDate('deposit_date', $date);

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('cheque_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }
        if ($partnerId = $filters['partner_id'] ?? $filters['customer_id'] ?? $filters['pharmacy_customer_id'] ?? null) {
            $query->where('pharmacy_customer_id', (int) $partnerId);
        }
        if (! empty($filters['bank_id'])) {
            $query->where('bank_detail_id', (int) $filters['bank_id']);
        }

        $getAll = filter_var($filters['get_all'] ?? $filters['full_list'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $limit = $getAll ? 5000 : min(max((int) ($filters['limit'] ?? 100), 1), 500);
        $offset = max((int) ($filters['offset'] ?? 0), 0);
        $total = (clone $query)->count();

        $cheques = $query->orderByDesc('deposit_date')->orderByDesc('id')
            ->offset($offset)->limit($limit)->get()
            ->map(function (ChequeEntry $c) use ($includeInvoices) {
                $row = [
                    'id' => $c->id,
                    'cheque_no' => $c->cheque_no,
                    'customer_id' => $c->pharmacy_customer_id,
                    'customer_name' => $c->customer?->name,
                    'cheque_amount' => (float) $c->cheque_amount,
                    'cheque_date' => $c->cheque_date?->toDateString(),
                    'deposit_date' => $c->deposit_date?->toDateString(),
                    'state' => $c->state,
                ];
                if ($includeInvoices && $c->partner_payment_id) {
                    $row['payment_id'] = $c->partner_payment_id;
                }

                return $row;
            })->values()->all();

        $summary = [
            'card_name' => 'Today Cheque Clearance',
            'clearance_date' => $date,
            'home_count' => $total,
            'count' => count($cheques),
            'total_count' => $total,
            'total_amount' => round(array_sum(array_column($cheques, 'cheque_amount')), 2),
        ];

        if ($section === 'summary') {
            return $summary;
        }

        $list = [
            'cheques' => $cheques,
            'cheque_list' => $cheques,
            'limit' => $limit,
            'offset' => $offset,
        ];

        if ($section === 'list') {
            return array_merge($list, [
                'clearance_date' => $date,
                'count' => $summary['count'],
                'total_count' => $summary['total_count'],
            ]);
        }

        return array_merge($summary, $list);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getEmployeePerformance(array $filters): array
    {
        $section = strtolower(trim((string) ($filters['section'] ?? $filters['type'] ?? 'all')));
        $today = now()->toDateString();

        $query = CustomerInvoice::query()
            ->with(['customer:id,name', 'responsiblePerson:id,name', 'billedByUser:id,name'])
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->where('state', '!=', 'cancelled')
            ->whereDate('invoice_date', $today);

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('responsiblePerson', fn ($r) => $r->where('name', 'like', "%{$search}%"));
            });
        }
        if (! empty($filters['employee_id'] ?? $filters['worker_id'] ?? $filters['user_id'] ?? null)) {
            $query->where('responsible_person_id', (int) ($filters['employee_id'] ?? $filters['worker_id'] ?? $filters['user_id']));
        }

        $getAll = filter_var($filters['get_all'] ?? $filters['full_list'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $limit = $getAll ? 5000 : min(max((int) ($filters['limit'] ?? 100), 1), 500);
        $offset = max((int) ($filters['offset'] ?? 0), 0);

        $invoices = (clone $query)->orderByDesc('id')->offset($offset)->limit($limit)->get();
        $workers = $invoices->groupBy(fn (CustomerInvoice $inv) => self::employeeGroupKey($inv))
            ->map(function ($group, $workerKey) {
                /** @var Collection<int, CustomerInvoice> $group */
                $first = $group->first();
                $responsibleId = (int) ($first?->responsible_person_id ?? 0);
                $billedById = (int) ($first?->billed_by ?? 0);

                return [
                    'employee_id' => $responsibleId,
                    'worker_id' => $responsibleId,
                    'user_id' => $billedById,
                    'worker_key' => $workerKey,
                    'name' => self::employeeGroupName($first),
                    'invoice_count' => $group->count(),
                    'total_amount' => round((float) $group->sum('total'), 2),
                ];
            })->sortByDesc('total_amount')->values()->all();

        $summary = [
            'card_name' => 'Employee Performance',
            'home_count' => (clone $query)->count(),
            'report_date' => $today,
            'kpi' => [
                'invoice_count' => (clone $query)->count(),
                'total_amount' => round((float) (clone $query)->sum('total'), 2),
                'worker_count' => collect($workers)->where('worker_key', '!=', '0')->count(),
            ],
        ];

        if ($section === 'summary' || $section === 'kpi') {
            return $section === 'kpi'
                ? ['kpi' => $summary['kpi'], 'report_date' => $today]
                : $summary;
        }

        $list = [
            'employees' => $workers,
            'workers' => $workers,
            'invoices' => $invoices->map(fn (CustomerInvoice $inv) => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'customer_name' => $inv->customer?->name,
                'responsible_person' => self::employeeGroupName($inv),
                'total' => (float) $inv->total,
            ])->values()->all(),
            'count' => count($workers),
            'limit' => $limit,
            'offset' => $offset,
        ];

        if ($section === 'employees') {
            return $list;
        }

        return array_merge($summary, $list);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getEmployeePerformanceList(array $filters): array
    {
        return $this->getEmployeePerformance(array_merge($filters, ['section' => 'employees']));
    }

    /**
     * Group today's invoices by the employee who worked on them: the responsible
     * person when set, otherwise the user who billed the invoice.
     */
    private static function employeeGroupKey(CustomerInvoice $invoice): string
    {
        if ($invoice->responsible_person_id) {
            return 'r'.$invoice->responsible_person_id;
        }

        if ($invoice->billed_by) {
            return 'u'.$invoice->billed_by;
        }

        return '0';
    }

    private static function employeeGroupName(?CustomerInvoice $invoice): string
    {
        if (! $invoice) {
            return 'Unassigned';
        }

        return $invoice->responsiblePerson?->name
            ?: $invoice->billedByUser?->name
            ?: 'Unassigned';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function addToInvoice(array $payload): array
    {
        $qrData = trim((string) ($payload['qr_data'] ?? $payload['uid'] ?? ''));
        $supplierLine = $this->resolveSupplierReferenceLine($qrData);
        $stock = $this->resolveStockForScan($qrData, $supplierLine);

        if (! $stock) {
            throw new InvalidArgumentException('Item not found');
        }

        $quantity = (float) ($payload['quantity'] ?? 1.0);
        if ($quantity <= 0) {
            $quantity = 1.0;
        }
        if ($stock->availableQty() < $quantity) {
            return [
                'status' => 'error',
                'message' => 'Insufficient stock',
                'available_stock' => $stock->availableQty(),
            ];
        }

        $invoice = $this->resolveOrCreateCustomerInvoice($payload, packing: false);

        return DB::transaction(function () use ($invoice, $stock, $quantity, $supplierLine) {
            $existing = CustomerInvoiceLine::query()
                ->where('customer_invoice_id', $invoice->id)
                ->where('entry_stock_id', $stock->id)
                ->first();

            if ($existing) {
                $existing->qty = (float) $existing->qty + $quantity;
                $existing->stock_in_hand = $stock->availableQty();
                $existing->save();
                $line = $existing;
            } else {
                $line = CustomerInvoiceLine::query()->create([
                    'customer_invoice_id' => $invoice->id,
                    'medicine_id' => $stock->medicine_id,
                    'potency_id' => $stock->potency_id,
                    'company_id' => $stock->company_id,
                    'packing_id' => $stock->packing_id,
                    'group_id' => $stock->group_id,
                    'rack_id' => $stock->rack_id,
                    'entry_stock_id' => $stock->id,
                    'stock_in_hand' => $stock->availableQty(),
                    'batch' => $stock->batch,
                    'mfg' => $this->formatFlexibleDate($stock->mfd_date),
                    'exp' => $stock->exp_date,
                    'mrp' => $stock->mrp,
                    'qty' => $quantity,
                    'discount_percent' => 0,
                    'unit_p' => $stock->mrp ?: $stock->unit_price,
                    'tax_percent' => $stock->gst_percent,
                    'hsn' => $stock->hsn_code,
                ]);
            }

            $locked = EntryStock::query()->lockForUpdate()->find($stock->id);
            if (! $locked || $locked->availableQty() < $quantity) {
                throw ValidationException::withMessages([
                    'stock' => 'Insufficient stock',
                ]);
            }
            $stockBefore = (float) $locked->stock;
            $locked->stock = round($stockBefore - $quantity, 2);
            $locked->save();
            AuditLogger::stock($locked, 'stock_out', $stockBefore, (float) $locked->stock, 'Flutter API: added to invoice', $invoice->displayNumber());

            $freshInvoice = $invoice->fresh('lines') ?? $invoice;
            $this->customerInvoices->recalculate($freshInvoice);
            $this->customerInvoices->syncCustomerCreditFromInvoice($freshInvoice->fresh() ?? $freshInvoice);

            $creditWarning = null;
            try {
                $this->customerInvoices->assertCreditLimit($invoice->fresh());
            } catch (ValidationException $e) {
                $creditWarning = collect($e->errors())->flatten()->first();
            }

            $response = [
                'status' => 'success',
                'invoice_id' => $invoice->id,
                'invoice_name' => $invoice->invoice_number,
                'line_id' => $line->id,
                'product_barcode' => $supplierLine?->line_uid ?: $stock->line_uid,
                'quantity_added' => $quantity,
            ];
            if ($creditWarning) {
                $response['credit_warning'] = $creditWarning;
            }

            return $response;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function addToPackingSlip(array $payload): array
    {
        $uid = $this->parseQrUid($payload['qr_data'] ?? $payload['uid'] ?? '');
        if ($uid === '') {
            throw new InvalidArgumentException('Missing qr_data or uid');
        }

        $supplierLine = $this->resolveSupplierReferenceLine($uid);
        $stock = $this->resolveStockForScan($uid, $supplierLine);
        if (! $stock && ! $supplierLine) {
            throw new InvalidArgumentException('Item not found');
        }

        $quantity = (float) ($payload['quantity'] ?? ($supplierLine?->qty ?: 1.0));
        $invoice = $this->resolveOrCreateCustomerInvoice($payload, packing: true);

        return DB::transaction(function () use ($invoice, $stock, $supplierLine, $quantity) {
            $medicineId = $stock?->medicine_id ?: $supplierLine?->medicine_id;
            $batch = $stock?->batch ?: ($supplierLine?->batch ?: '');

            $existing = CustomerInvoiceLine::query()
                ->where('customer_invoice_id', $invoice->id)
                ->where('medicine_id', $medicineId)
                ->where('batch', $batch)
                ->when($stock, fn ($q) => $q->where('entry_stock_id', $stock->id))
                ->first();

            if ($existing) {
                $existing->qty = (float) $existing->qty + $quantity;
                $existing->save();
                $line = $existing;
            } else {
                $line = CustomerInvoiceLine::query()->create([
                    'customer_invoice_id' => $invoice->id,
                    'medicine_id' => $medicineId,
                    'potency_id' => $stock?->potency_id ?: $supplierLine?->potency_id,
                    'company_id' => $stock?->company_id ?: $supplierLine?->company_id,
                    'packing_id' => $stock?->packing_id ?: $supplierLine?->packing_id,
                    'group_id' => $stock?->group_id ?: $supplierLine?->group_id,
                    'rack_id' => $stock?->rack_id ?: $supplierLine?->rack_id,
                    'entry_stock_id' => $stock?->id,
                    'stock_in_hand' => $stock?->availableQty() ?? 0,
                    'batch' => $batch,
                    'mfg' => $this->formatFlexibleDate($stock?->mfd_date) ?: $supplierLine?->mfd,
                    'exp' => $stock?->exp_date ?: $supplierLine?->exp,
                    'mrp' => $stock?->mrp ?: $supplierLine?->mrp,
                    'qty' => $quantity,
                    'discount_percent' => (float) ($supplierLine?->discount_percent ?? 0),
                    'unit_p' => $stock?->mrp ?: ($supplierLine?->mrp ?: $supplierLine?->u_price),
                    'tax_percent' => $stock?->gst_percent ?: $supplierLine?->tax_percent,
                    'hsn' => $stock?->hsn_code ?: $supplierLine?->hsn,
                ]);
            }

            $this->customerInvoices->recalculate($invoice->fresh('lines'));

            return [
                'status' => 'success',
                'invoice_id' => $invoice->id,
                'invoice_name' => $invoice->invoice_number,
                'line_id' => $line->id,
                'line_uid' => $stock?->line_uid ?: $supplierLine?->line_uid,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function addToSupplierInvoice(array $payload): array
    {
        $qrData = trim((string) ($payload['qr_data'] ?? ''));
        [$itemsToProcess, $qrMeta] = $this->parseSupplierQrPayload($qrData, $payload);

        $invoice = null;
        if (! empty($payload['invoice_id'])) {
            $invoice = SupplierInvoice::query()->find((int) $payload['invoice_id']);
        } elseif (! empty($payload['invoice_number'])) {
            $invoice = SupplierInvoice::query()
                ->where('pharmacy_inv_no', $payload['invoice_number'])
                ->orWhere('supplier_invoice_no', $payload['invoice_number'])
                ->first();
        }

        $processedLines = [];
        $skippedItems = [];
        $duplicateItems = [];

        foreach ($itemsToProcess as $item) {
            $iUid = trim((string) ($item[0] ?? ''));
            $iMed = trim((string) ($item[1] ?? ''));
            $iQty = $item[2] ?? null;
            $iBat = $item[3] ?? null;
            $iMrp = $item[4] ?? null;
            $iUpr = $item[5] ?? null;
            $iTax = $item[6] ?? null;
            $iHsn = $item[7] ?? null;
            $iMfd = $item[8] ?? null;
            $iExp = $item[9] ?? null;
            $iCom = $item[10] ?? null;
            $iPot = $item[11] ?? null;
            $iPac = $item[12] ?? null;
            $iGrp = $item[13] ?? null;
            $iRck = $item[14] ?? null;

            $sourceLine = $iUid !== ''
                ? SupplierInvoiceLine::query()->where('line_uid', $iUid)->first()
                : null;

            $medicine = $sourceLine?->medicine;
            if (! $medicine && $iMed !== '') {
                $medicine = PharmacyMedicine::query()
                    ->whereRaw('LOWER(name) = ?', [strtolower($iMed)])
                    ->first();
            }
            if (! $medicine && $iMed !== '') {
                $medicine = PharmacyMedicine::query()->create([
                    'name' => $iMed,
                    'is_available' => true,
                    'can_be_sold' => true,
                    'can_be_purchased' => true,
                ]);
            }
            if (! $medicine) {
                $skippedItems[] = $iMed ?: $iUid;

                continue;
            }

            $targetLineUid = $sourceLine
                ? $iUid.'_BULK'
                : 'BK_'.Str::lower(Str::random(8));

            if (! $invoice) {
                $targetSupplierId = $payload['partner_id']
                    ?? $sourceLine?->invoice?->pharmacy_supplier_id
                    ?? null;
                if (! $targetSupplierId) {
                    throw new InvalidArgumentException('Target invoice not found and partner_id missing');
                }
                $supplier = PharmacySupplier::query()->find((int) $targetSupplierId);
                if (! $supplier) {
                    throw new InvalidArgumentException('Supplier partner not found');
                }
                $invoice = SupplierInvoice::query()->create([
                    'pharmacy_supplier_id' => $supplier->id,
                    'invoice_date' => now()->toDateString(),
                    'pharmacy_inv_no' => $payload['invoice_number'] ?? null,
                    'state' => 'draft',
                ]);
            }

            $existing = SupplierInvoiceLine::query()
                ->where('supplier_invoice_id', $invoice->id)
                ->where('line_uid', $targetLineUid)
                ->first();
            if ($existing) {
                $processedLines[] = $existing->id;
                $duplicateItems[] = $iMed ?: $iUid ?: $targetLineUid;

                continue;
            }

            $qty = (float) ($payload['quantity'] ?? $iQty ?? $sourceLine?->qty ?? 1.0);
            $mrp = (float) ($payload['mrp'] ?? $iMrp ?? $sourceLine?->mrp ?? 0);
            $uPrice = (float) ($payload['uprice'] ?? $iUpr ?? $sourceLine?->u_price ?? 0);
            $discount = (float) ($qrMeta['DIS'] ?? $payload['discount'] ?? $sourceLine?->discount_percent ?? 0);
            $tax = (float) ($payload['tax'] ?? $iTax ?? $sourceLine?->tax_percent ?? 0);

            $line = SupplierInvoiceLine::query()->create([
                'supplier_invoice_id' => $invoice->id,
                'medicine_id' => $medicine->id,
                'potency_id' => $this->resolveMasterId('pharmacy.potency', $payload['potency'] ?? $iPot, $sourceLine?->potency_id),
                'packing_id' => $this->resolveMasterId('pharmacy.packing', $payload['packing'] ?? $iPac, $sourceLine?->packing_id),
                'company_id' => $this->resolveMasterId('pharmacy.company', $payload['company'] ?? $iCom, $sourceLine?->company_id),
                'group_id' => $this->resolveMasterId('pharmacy.group', $payload['group'] ?? $iGrp, $sourceLine?->group_id),
                'rack_id' => $this->resolveMasterId('pharmacy.rack', $payload['rack'] ?? $iRck, $sourceLine?->rack_id),
                'batch' => (string) ($payload['batch'] ?? $iBat ?? $sourceLine?->batch ?? 'SCAN'),
                'mfd' => $payload['mfd'] ?? $iMfd ?? $sourceLine?->mfd,
                'exp' => $payload['exp'] ?? $iExp ?? $sourceLine?->exp,
                'mrp' => $mrp,
                'ordered_qty' => $qty,
                'received_qty' => $qty,
                'qty' => $qty,
                'u_price' => $uPrice,
                'discount_percent' => $discount,
                'tax_percent' => $tax,
                'hsn' => $payload['hsn'] ?? $iHsn ?? $sourceLine?->hsn,
                'line_uid' => $targetLineUid,
                'qr_payload' => 'SUPPLIER:'.$targetLineUid,
            ]);
            $processedLines[] = $line->id;
        }

        if ($invoice && $processedLines !== []) {
            try {
                $this->supplierInvoices->recomputeTotals($invoice->fresh('lines'));
                if ($invoice->pharmacy_supplier_id) {
                    $this->supplierInvoices->syncStockFromInvoice($invoice->fresh('lines'));
                }
            } catch (\Throwable) {
                // Match Odoo: do not fail API after lines saved.
            }
        }

        $messageParts = [];
        if ($duplicateItems !== []) {
            $messageParts[] = 'Already on invoice (skipped duplicate): '.implode(', ', $duplicateItems);
        }
        if ($skippedItems !== []) {
            $messageParts[] = 'Skipped: '.implode(', ', $skippedItems);
        }
        if ($messageParts === []) {
            $messageParts[] = 'All items added successfully';
        }

        return [
            'status' => $processedLines !== [] ? 'success' : 'error',
            'invoice_id' => $invoice?->id,
            'items_added' => count($processedLines),
            'line_ids' => $processedLines,
            'skipped_medicines' => $skippedItems,
            'duplicate_items' => $duplicateItems,
            'message' => implode('. ', $messageParts),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getCustomerPaymentList(array $filters): array
    {
        $query = PartnerPayment::query()->with(['customer', 'lines']);

        if ($partnerId = $filters['partner_id'] ?? $filters['customer_id'] ?? $filters['pharmacy_customer_id'] ?? null) {
            $query->where('pharmacy_customer_id', (int) $partnerId);
        }
        if (! empty($filters['state']) && $filters['state'] !== 'all') {
            $query->where('state', $filters['state']);
        }
        if (! empty($filters['payment_mode'])) {
            $query->where('payment_mode', $filters['payment_mode']);
        }
        if ($from = $filters['date_from'] ?? $filters['date'] ?? null) {
            $query->whereDate('date', '>=', $from);
        }
        if ($to = $filters['date_to'] ?? null) {
            $query->whereDate('date', '<=', $to);
        }
        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('cheque_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $getAll = filter_var($filters['get_all'] ?? $filters['full_list'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $includeLines = filter_var($filters['include_lines'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $limit = $getAll ? 5000 : min(max((int) ($filters['limit'] ?? 100), 1), 500);
        $offset = max((int) ($filters['offset'] ?? 0), 0);
        $total = (clone $query)->count();

        $payments = $query->orderByDesc('date')->orderByDesc('id')
            ->offset($offset)->limit($limit)->get()
            ->map(fn (PartnerPayment $p) => $this->serializePayment($p, $includeLines))
            ->values()->all();

        return [
            'payments' => $payments,
            'payment_list' => $payments,
            'count' => count($payments),
            'total_count' => $total,
            'limit' => $limit,
            'offset' => $offset,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCustomerPaymentDetail(int|string|null $paymentId): array
    {
        $payment = PartnerPayment::query()->with(['customer', 'lines.invoice', 'bankDetail', 'responsiblePerson'])->find($paymentId);
        if (! $payment) {
            throw new InvalidArgumentException('Payment not found');
        }

        return $this->serializePayment($payment, true);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getCustomerOpenBills(array $filters): array
    {
        $customerId = (int) ($filters['partner_id'] ?? $filters['customer_id'] ?? $filters['pharmacy_customer_id'] ?? 0);
        if ($customerId <= 0) {
            throw new InvalidArgumentException('partner_id / customer_id required');
        }

        $invoices = $this->payments->openCreditInvoicesForCustomer($customerId);
        if (! empty($filters['responsible_person_id'])) {
            $invoices = $invoices->where('responsible_person_id', (int) $filters['responsible_person_id'])->values();
        }

        $bills = $invoices->map(fn (CustomerInvoice $inv) => [
            'id' => $inv->id,
            'invoice_id' => $inv->id,
            'invoice_number' => $inv->invoice_number,
            'invoice_date' => $inv->invoice_date?->toDateString(),
            'total' => (float) $inv->total,
            'balance' => (float) $inv->balance,
            'balance_due' => (float) $inv->balance,
            'responsible_person_id' => $inv->responsible_person_id,
            'responsible_person' => $inv->responsiblePerson?->name,
        ])->values()->all();

        return [
            'customer_id' => $customerId,
            'bills' => $bills,
            'open_bills' => $bills,
            'count' => count($bills),
            'total_balance' => round(array_sum(array_column($bills, 'balance')), 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createCustomerPayment(array $payload): array
    {
        $customerId = (int) ($payload['partner_id'] ?? $payload['customer_id'] ?? $payload['pharmacy_customer_id'] ?? 0);
        if ($customerId <= 0) {
            throw new InvalidArgumentException('partner_id / customer_id required');
        }

        $customer = PharmacyCustomer::query()->findOrFail($customerId);
        $next = (int) PartnerPayment::query()->count() + 1;

        $payment = PartnerPayment::query()->create([
            'name' => $payload['name'] ?? ('PAY/'.str_pad((string) $next, 5, '0', STR_PAD_LEFT)),
            'date' => $payload['date'] ?? now()->toDateString(),
            'pharmacy_customer_id' => $customer->id,
            'responsible_person_id' => $payload['responsible_person_id'] ?? null,
            'payment_mode' => $payload['payment_mode'] ?? 'cash',
            'received_amount' => (float) ($payload['received_amount'] ?? 0),
            'old_balance' => (float) ($customer->old_balance ?? 0),
            'use_advance' => filter_var($payload['use_customer_advance'] ?? $payload['use_advance'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'paid_old_balance' => filter_var($payload['pay_old_balance'] ?? $payload['paid_old_balance'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'remarks' => $payload['remarks'] ?? null,
            'cheque_no' => $payload['cheque_no'] ?? null,
            'cheque_bank' => $payload['cheque_bank'] ?? null,
            'cheque_branch' => $payload['cheque_branch'] ?? null,
            'cheque_ifsc' => $payload['cheque_ifsc'] ?? null,
            'cheque_date' => $payload['cheque_date'] ?? null,
            'deposit_date' => $payload['deposit_date'] ?? null,
            'bank_detail_id' => $payload['credited_bank_id'] ?? $payload['bank_detail_id'] ?? null,
            'state' => 'draft',
            'validated_by' => User::query()->value('name'),
        ]);

        $lines = $payload['lines'] ?? $payload['payment_line_ids'] ?? [];
        if (is_array($lines) && $lines !== []) {
            foreach ($lines as $line) {
                if (! is_array($line)) {
                    continue;
                }
                $invoiceId = (int) ($line['invoice_id'] ?? $line['customer_invoice_id'] ?? 0);
                if ($invoiceId <= 0) {
                    continue;
                }
                $invoice = CustomerInvoice::query()->find($invoiceId);
                if (! $invoice) {
                    continue;
                }
                $amount = (float) ($line['amount_to_pay'] ?? 0);
                $selected = filter_var($line['select'] ?? $line['selected'] ?? ($amount > 0), FILTER_VALIDATE_BOOLEAN);
                $payment->lines()->create([
                    'customer_invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'total' => (float) $invoice->total,
                    'balance_due' => (float) $invoice->balance,
                    'amount_to_pay' => $amount,
                    'balance_after' => round(max(0, (float) $invoice->balance - $amount), 2),
                    'selected' => $selected,
                ]);
            }
        } else {
            $this->payments->allocateFifo($payment->fresh());
        }

        $autoProcess = filter_var($payload['auto_process'] ?? $payload['pay_now'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($autoProcess) {
            $payment = $this->payments->markPaid($payment->fresh());
            $this->chequeSync->syncFromPartnerPayment($payment);
        }

        return $this->serializePayment($payment->fresh(['customer', 'lines']), true);
    }

    /**
     * @return array<string, mixed>
     */
    public function processCustomerPayment(int|string|null $paymentId): array
    {
        $payment = PartnerPayment::query()->find($paymentId);
        if (! $payment) {
            throw new InvalidArgumentException('Payment not found');
        }

        $payment = $this->payments->markPaid($payment);
        $this->chequeSync->syncFromPartnerPayment($payment);

        return $this->serializePayment($payment->fresh(['customer', 'lines']), true);
    }

    /**
     * @return array<string, mixed>
     */
    public function actionCustomerPayment(int|string|null $paymentId, ?string $actionName): array
    {
        $payment = PartnerPayment::query()->find($paymentId);
        if (! $payment) {
            throw new InvalidArgumentException('Payment not found');
        }

        $action = strtolower(trim((string) $actionName));
        $payment = match ($action) {
            'confirm' => $this->payments->confirm($payment),
            'cancel' => $this->payments->cancel($payment),
            'pay_bill', 'process' => $this->payments->markPaid($payment),
            'bounce_cheque', 'bounce' => $this->bouncePayment($payment),
            'clear_cheque', 'clear' => $this->clearChequePayment($payment),
            default => throw new InvalidArgumentException("Unknown action: {$actionName}"),
        };

        $this->chequeSync->syncFromPartnerPayment($payment->fresh());

        return $this->serializePayment($payment->fresh(['customer', 'lines']), true);
    }

    private function bouncePayment(PartnerPayment $payment): PartnerPayment
    {
        if (! $payment->isCheque()) {
            throw new InvalidArgumentException('Only cheque payments can be bounced.');
        }
        $payment->state = 'bounced';
        $payment->save();

        return $payment;
    }

    private function clearChequePayment(PartnerPayment $payment): PartnerPayment
    {
        if (! $payment->isCheque()) {
            throw new InvalidArgumentException('Only cheque payments can be cleared.');
        }
        if ($payment->isDraft()) {
            $payment = $this->payments->confirm($payment);
        }
        $payment->deposit_date = $payment->deposit_date ?: now()->toDateString();
        $payment->state = 'confirmed';
        $payment->save();

        return $payment;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseCustomerInvoiceQuery(array $filters)
    {
        $query = CustomerInvoice::query()
            ->with('customer:id,name')
            ->where('is_holding_invoice', false)
            ->where('is_quotation_invoice', false);

        if (array_key_exists('is_packing_invoice', $filters)) {
            $query->where('is_packing_invoice', filter_var($filters['is_packing_invoice'], FILTER_VALIDATE_BOOLEAN));
        } else {
            $query->where('is_packing_invoice', false);
        }

        if ($customerId = $filters['pharmacy_customer_id'] ?? $filters['customer_id'] ?? $filters['partner_id'] ?? null) {
            $query->where('pharmacy_customer_id', (int) $customerId);
        }
        if (! empty($filters['state'])) {
            $query->where('state', $filters['state']);
        }
        if (! empty($filters['payment_state'])) {
            $query->where('payment_state', $filters['payment_state']);
        }
        if ($from = $filters['date_from'] ?? $filters['invoice_date_from'] ?? null) {
            $query->whereDate('invoice_date', '>=', $from);
        }
        if ($to = $filters['date_to'] ?? $filters['invoice_date_to'] ?? null) {
            $query->whereDate('invoice_date', '<=', $to);
        }
        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveOrCreateCustomerInvoice(array $payload, bool $packing): CustomerInvoice
    {
        $invoice = null;
        if (! empty($payload['invoice_id'])) {
            $invoice = CustomerInvoice::query()->find((int) $payload['invoice_id']);
            if ($invoice && $packing && ! $invoice->is_packing_invoice) {
                throw new InvalidArgumentException('Selected document is not a packing slip');
            }
            if ($invoice && ! $packing && $invoice->is_packing_invoice) {
                throw new InvalidArgumentException('Selected document is a packing slip');
            }
        } elseif (! empty($payload['invoice_number'] ?? $payload['number2'] ?? null)) {
            $number = $payload['invoice_number'] ?? $payload['number2'];
            $invoice = CustomerInvoice::query()
                ->where('invoice_number', $number)
                ->where('is_packing_invoice', $packing)
                ->where('is_holding_invoice', false)
                ->where('is_quotation_invoice', false)
                ->first();
        }

        if ($invoice) {
            return $invoice;
        }

        $customerId = $payload['pharmacy_customer_id'] ?? null;
        if (! $customerId && ! empty($payload['partner_id'])) {
            $customerId = (int) $payload['partner_id'];
        }
        if (! $customerId) {
            $customerId = PharmacyCustomer::query()->orderBy('id')->value('id');
        }
        if (! $customerId && ! $packing) {
            throw new InvalidArgumentException('partner_id required');
        }
        if (! $customerId && $packing) {
            throw new InvalidArgumentException('partner_id or pharmacy_customer_id required');
        }

        return CustomerInvoice::query()->create([
            'pharmacy_customer_id' => (int) $customerId,
            'invoice_date' => now()->toDateString(),
            'payment_mode' => 'cash',
            'gst_type' => 'minus',
            'state' => 'draft',
            'status' => 'draft',
            'is_packing_invoice' => $packing,
            'invoice_number' => $payload['invoice_number'] ?? $payload['number2'] ?? null,
        ]);
    }

    private function resolveStockForScan(string $qrData, ?SupplierInvoiceLine $supplierLine): ?EntryStock
    {
        $uid = $this->parseQrUid($qrData);
        if ($uid !== '') {
            $stock = EntryStock::query()->where('line_uid', $uid)->first();
            if ($stock) {
                return $stock;
            }
            if ($supplierLine?->line_uid) {
                $stock = EntryStock::query()->where('line_uid', $supplierLine->line_uid)->first();
                if ($stock) {
                    return $stock;
                }
            }
        }

        if (! $supplierLine) {
            return null;
        }

        return EntryStock::query()
            ->where('medicine_id', $supplierLine->medicine_id)
            ->when($supplierLine->potency_id, fn ($q) => $q->where('potency_id', $supplierLine->potency_id))
            ->when($supplierLine->packing_id, fn ($q) => $q->where('packing_id', $supplierLine->packing_id))
            ->when($supplierLine->company_id, fn ($q) => $q->where('company_id', $supplierLine->company_id))
            ->when($supplierLine->batch, fn ($q) => $q->where('batch', $supplierLine->batch))
            ->whereRaw('(stock - hold_qty) > 0')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array{0: list<list<string>>, 1: array<string, string>}
     */
    private function parseSupplierQrPayload(string $qrData, array $payload): array
    {
        $itemsToProcess = [];
        $qrMeta = [];
        $rows = preg_split('/\R/', $qrData) ?: [];

        foreach ($rows as $row) {
            $row = trim($row);
            if ($row === '') {
                continue;
            }
            if (str_starts_with(strtoupper($row), 'ITEM:')) {
                $itemsToProcess[] = explode('|', substr($row, 5));

                continue;
            }
            if (str_contains($row, ':')) {
                [$key, $val] = explode(':', $row, 2);
                $qrMeta[strtoupper(trim($key))] = trim($val);
            }
        }

        if ($itemsToProcess === []) {
            $uid = $qrMeta['UID'] ?? $qrData;
            if (str_starts_with($uid, 'SUPPLIER:')) {
                $uid = substr($uid, strlen('SUPPLIER:'));
            }
            $itemsToProcess[] = [
                $uid,
                $qrMeta['MED'] ?? '',
                $qrMeta['QTY'] ?? ($payload['quantity'] ?? 0),
                $qrMeta['BATCH'] ?? '',
            ];
        }

        return [$itemsToProcess, $qrMeta];
    }

    private function resolveMasterId(string $modelKey, mixed $value, mixed $fallback): mixed
    {
        if ($value === null || $value === '' || $value === false) {
            return $fallback ?: null;
        }
        if (is_numeric($value)) {
            return (int) $value;
        }
        if (! is_string($value)) {
            return $fallback ?: null;
        }

        $model = match ($modelKey) {
            'pharmacy.potency' => PharmacyPotency::class,
            'pharmacy.packing' => PharmacyPacking::class,
            'pharmacy.company' => PharmacyCompany::class,
            'pharmacy.group' => PharmacyGroup::class,
            'pharmacy.rack' => PharmacyRack::class,
            default => null,
        };
        if (! $model) {
            return $fallback ?: null;
        }

        $found = $model::query()->whereRaw('LOWER(name) = ?', [strtolower($value)])->first();

        return $found?->id ?: ($fallback ?: null);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSupplierLineDetails(SupplierInvoiceLine $line, string $uid): array
    {
        $line->loadMissing([
            'medicine', 'potency', 'packing', 'company', 'group', 'rack', 'invoice.supplier',
        ]);
        $move = $line->invoice;
        $stock = EntryStock::query()->where('line_uid', $line->line_uid)->first();
        $entryQty = $stock?->availableQty() ?? 0.0;
        $totalStock = EntryStock::query()
            ->where('medicine_id', $line->medicine_id)
            ->when($line->potency_id, fn ($q) => $q->where('potency_id', $line->potency_id))
            ->when($line->packing_id, fn ($q) => $q->where('packing_id', $line->packing_id))
            ->when($line->company_id, fn ($q) => $q->where('company_id', $line->company_id))
            ->get()
            ->sum(fn (EntryStock $s) => $s->availableQty());

        $invoiceList = SupplierInvoice::query()
            ->whereHas('lines', function ($q) use ($line) {
                $q->where('medicine_id', $line->medicine_id)
                    ->when($line->potency_id, fn ($qq) => $qq->where('potency_id', $line->potency_id))
                    ->when($line->packing_id, fn ($qq) => $qq->where('packing_id', $line->packing_id))
                    ->when($line->company_id, fn ($qq) => $qq->where('company_id', $line->company_id));
            })
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (SupplierInvoice $inv) => [
                'invoice_id' => $inv->id,
                'invoice_number' => $inv->pharmacy_inv_no ?: $inv->supplier_invoice_no,
            ])->values()->all();

        $qty = (float) ($line->qty ?: $line->received_qty ?: 0);
        $mrp = (float) $line->mrp;
        $discountPct = (float) $line->discount_percent;
        $uPrice = (float) $line->u_price;
        $taxPct = (float) $line->tax_percent;
        $base = $uPrice * $qty;
        $taxAmt = (float) $line->tax_amt;
        $grand = (float) ($line->grand_total ?: ($base + $taxAmt));

        return [
            'uid' => $uid,
            'line_uid' => $line->line_uid ?: $uid,
            'product_barcode' => $line->line_uid ?: $uid,
            'qr_data_product' => $line->line_uid ?: $uid,
            'document_type' => 'supplier',
            'is_packing_invoice' => false,
            'product_name' => $line->medicine?->name ?? '',
            'potency' => $line->potency?->name ?? '',
            'packing' => $line->packing?->name ?? '',
            'company' => $line->company?->name ?? '',
            'group' => $line->group?->name ?? '',
            'batch' => $line->batch ?? '',
            'mfd' => $line->mfd ?? '',
            'expiry' => $line->exp?->toDateString() ?? '',
            'mrp' => $mrp,
            'quantity' => $qty,
            'discount_percent' => $discountPct,
            'discount_amount' => round(max(0, ($mrp * $qty) - $base), 2),
            'base_amount' => round($base, 2),
            'tax_percent' => $taxPct,
            'tax_amt' => $taxAmt,
            'hsn' => $line->hsn ?? '',
            'dis2_percent' => 0.0,
            'scheme_dis' => 0.0,
            'u_price' => $uPrice,
            'unit_tp' => $qty > 0 ? round($base / $qty, 2) : 0.0,
            'unit_p' => $mrp ?: $uPrice,
            'grand_total' => $grand,
            'price_subtotal' => round($base, 2),
            'line_total' => $grand,
            'rack' => $line->rack?->name ?? '',
            'stock_qty' => (float) $totalStock,
            'entry_stock_qty' => (float) $entryQty,
            'batch_stock_qty' => (float) $entryQty,
            'total_stock_qty' => (float) $totalStock,
            'product_stock_qty' => (float) $totalStock,
            'invoice_numbers' => array_values(array_filter(array_column($invoiceList, 'invoice_number'))),
            'invoice_list' => $invoiceList,
            'stock_invoices' => $invoiceList,
            'invoice_no' => $move?->pharmacy_inv_no ?: ($move?->supplier_invoice_no ?: ''),
            'invoice_date' => $move?->invoice_date?->toDateString() ?? '',
            'customer_name' => '',
            'supplier_name' => $move?->supplier?->name ?? '',
            'invoice_total' => (float) ($move?->total ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeStockDetails(EntryStock $stock, string $uid): array
    {
        $totalStock = EntryStock::query()
            ->where('medicine_id', $stock->medicine_id)
            ->when($stock->potency_id, fn ($q) => $q->where('potency_id', $stock->potency_id))
            ->when($stock->packing_id, fn ($q) => $q->where('packing_id', $stock->packing_id))
            ->when($stock->company_id, fn ($q) => $q->where('company_id', $stock->company_id))
            ->get()
            ->sum(fn (EntryStock $s) => $s->availableQty());

        return [
            'uid' => $uid,
            'line_uid' => $stock->line_uid ?: $uid,
            'product_barcode' => $stock->line_uid ?: $uid,
            'qr_data_product' => $stock->line_uid ?: $uid,
            'document_type' => 'stock',
            'is_packing_invoice' => false,
            'product_name' => $stock->medicine?->name ?? '',
            'potency' => $stock->potency?->name ?? '',
            'packing' => $stock->packing?->name ?? '',
            'company' => $stock->company?->name ?? '',
            'group' => $stock->group?->name ?? '',
            'batch' => $stock->batch ?? '',
            'mfd' => $this->formatFlexibleDate($stock->mfd_date) ?? '',
            'expiry' => $this->formatFlexibleDate($stock->exp_date) ?? '',
            'mrp' => (float) $stock->mrp,
            'quantity' => (float) $stock->stock,
            'discount_percent' => 0.0,
            'discount_amount' => 0.0,
            'base_amount' => round((float) $stock->unit_price * (float) $stock->stock, 2),
            'tax_percent' => (float) $stock->gst_percent,
            'tax_amt' => 0.0,
            'hsn' => $stock->hsn_code ?? '',
            'dis2_percent' => 0.0,
            'scheme_dis' => 0.0,
            'u_price' => (float) $stock->unit_price,
            'unit_tp' => (float) $stock->unit_price,
            'unit_p' => (float) ($stock->mrp ?: $stock->unit_price),
            'grand_total' => 0.0,
            'price_subtotal' => 0.0,
            'line_total' => 0.0,
            'rack' => $stock->rack?->name ?? '',
            'stock_qty' => (float) $totalStock,
            'entry_stock_qty' => $stock->availableQty(),
            'batch_stock_qty' => $stock->availableQty(),
            'total_stock_qty' => (float) $totalStock,
            'product_stock_qty' => (float) $totalStock,
            'invoice_numbers' => [],
            'invoice_list' => [],
            'stock_invoices' => [],
            'invoice_no' => '',
            'invoice_date' => $stock->stock_date?->toDateString() ?? '',
            'customer_name' => '',
            'supplier_name' => '',
            'invoice_total' => 0.0,
        ];
    }

    /**
     * Cash Book creation timestamp with clock time, rendered in Asia/Kolkata (IST).
     *
     * Timestamps are stored in the app timezone (UTC here); a fixed Asia/Kolkata
     * conversion keeps the website, the API and every phone showing the same
     * clock time. Uses created_at (first save / posting), never updated_at, so
     * editing remarks cannot reshuffle the Cash Book. Date-only business fields
     * (invoice_date / payment date) are left untouched.
     */
    private function createDateTime(CustomerInvoice|PartnerPayment $model): ?string
    {
        $created = $model->created_at;

        return $created
            ? Carbon::parse($created)->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s')
            : null;
    }

    /**
     * Same Cash Book timestamp rendered for display as dd/mm/yyyy HH:MM:SS (IST).
     */
    private function createDateTimeDisplay(CustomerInvoice|PartnerPayment $model): ?string
    {
        $created = $model->created_at;

        return $created
            ? Carbon::parse($created)->setTimezone('Asia/Kolkata')->format('d/m/Y H:i:s')
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCustomerInvoiceSummary(CustomerInvoice $inv): array
    {
        $created = $this->createDateTime($inv);

        return [
            'id' => $inv->id,
            'invoice_id' => $inv->id,
            'invoice_number' => $inv->invoice_number,
            'invoice_date' => $inv->invoice_date?->toDateString(),
            'create_date' => $created,
            'created_at' => $created,
            'create_datetime' => $created,
            'create_date_display' => $this->createDateTimeDisplay($inv),
            'customer_id' => $inv->pharmacy_customer_id,
            'customer_name' => $inv->customer?->name,
            'state' => $inv->state,
            'payment_state' => $inv->payment_state,
            'payment_mode' => $inv->payment_mode,
            'subtotal' => (float) $inv->subtotal,
            'tax_total' => (float) $inv->tax_total,
            'total' => (float) $inv->total,
            'balance' => (float) $inv->balance,
            'is_packing_invoice' => (bool) $inv->is_packing_invoice,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCustomerInvoiceDetail(CustomerInvoice $invoice): array
    {
        $summary = $this->serializeCustomerInvoiceSummary($invoice);
        $summary['lines'] = $invoice->lines->map(fn (CustomerInvoiceLine $line) => [
            'id' => $line->id,
            'medicine_id' => $line->medicine_id,
            'product_name' => $line->medicine?->name,
            'potency' => $line->potency?->name,
            'packing' => $line->packing?->name,
            'company' => $line->company?->name,
            'group' => $line->group?->name,
            'rack' => $line->rack?->name,
            'batch' => $line->batch,
            'mfg' => $line->mfg,
            'exp' => $line->exp?->toDateString(),
            'mrp' => (float) $line->mrp,
            'qty' => (float) $line->qty,
            'discount_percent' => (float) $line->discount_percent,
            'unit_tp' => (float) $line->unit_tp,
            'unit_p' => (float) $line->unit_p,
            'tax_percent' => (float) $line->tax_percent,
            'tax_amt' => (float) $line->tax_amt,
            'total' => (float) $line->total,
            'hsn' => $line->hsn,
            'entry_stock_id' => $line->entry_stock_id,
            'stock_in_hand' => (float) $line->stock_in_hand,
            'line_uid' => $line->entryStock?->line_uid,
        ])->values()->all();

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePayment(PartnerPayment $payment, bool $includeLines = false): array
    {
        $created = $this->createDateTime($payment);

        $row = [
            'id' => $payment->id,
            'payment_id' => $payment->id,
            'name' => $payment->name,
            'date' => $payment->date?->toDateString(),
            'create_date' => $created,
            'created_at' => $created,
            'datetime' => $created,
            'payment_datetime' => $created,
            'create_date_display' => $this->createDateTimeDisplay($payment),
            'customer_id' => $payment->pharmacy_customer_id,
            'customer_name' => $payment->customer?->name,
            'payment_mode' => $payment->payment_mode,
            'received_amount' => (float) $payment->received_amount,
            'old_balance' => (float) $payment->old_balance,
            'advance_amt' => (float) $payment->advance_amt,
            'advance_used' => (float) $payment->advance_used,
            'use_advance' => (bool) $payment->use_advance,
            'paid_old_balance' => (bool) $payment->paid_old_balance,
            'state' => $payment->state,
            'remarks' => $payment->remarks,
            'cheque_no' => $payment->cheque_no,
            'cheque_bank' => $payment->cheque_bank,
            'deposit_date' => $payment->deposit_date?->toDateString(),
        ];

        if ($includeLines) {
            $payment->loadMissing('lines');
            $row['lines'] = $payment->lines->map(fn ($line) => [
                'id' => $line->id,
                'invoice_id' => $line->customer_invoice_id,
                'invoice_number' => $line->invoice_number,
                'total' => (float) $line->total,
                'balance_due' => (float) $line->balance_due,
                'amount_to_pay' => (float) $line->amount_to_pay,
                'balance_after' => (float) $line->balance_after,
                'selected' => (bool) $line->selected,
            ])->values()->all();
        }

        return $row;
    }

    /**
     * Format Carbon/date casts or raw DB strings (mfd often stored as MM/YYYY text).
     */
    private function formatFlexibleDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::parse($value)->toDateString();
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return null;
            }

            // Already a display month/year or free-text MFD — pass through.
            if (! preg_match('/^\d{4}-\d{2}-\d{2}/', $trimmed)) {
                return $trimmed;
            }

            try {
                return Carbon::parse($trimmed)->toDateString();
            } catch (\Throwable) {
                return $trimmed;
            }
        }

        return null;
    }
}
