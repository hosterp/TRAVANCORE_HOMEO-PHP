<?php

namespace App\Support\Auditing;

use Illuminate\Http\Request;

class AuditActionMapper
{
    /**
     * Resolve the business action for this request. Returns null for reads and
     * pages that are not business actions.
     *
     * @return array{action: string, label: string, module: string}|null
     */
    public function resolve(Request $request): ?array
    {
        if ($request->is('api/*')) {
            return $this->resolveApi($request);
        }

        $routeName = (string) ($request->route()?->getName() ?? '');

        if ($routeName === '' || $this->shouldSkipWebRoute($routeName)) {
            return null;
        }

        return $this->resolveWeb($request, $routeName);
    }

    /**
     * Resolve a Back navigation request from the referer and list route.
     * Returns null when the request is not a same-module Back navigation.
     *
     * @return array{action: string, label: string, module: string, button: string}|null
     */
    public function resolveBack(Request $request): ?array
    {
        if (! config('audit.extra_enabled', false) || $request->is('api/*') || ! $request->isMethod('GET')) {
            return null;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName === '' || str_starts_with($routeName, 'audit-logs.') || str_starts_with($routeName, 'audit-clicks.')) {
            return null;
        }

        if ($request->hasSession()) {
            try {
                $session = $request->session();
                if ($session->has('status') || $session->has('success') || $session->has('error') || $session->has('errors')) {
                    return null;
                }
            } catch (\Throwable) {
                // Ignore session read problems; keep the request untouched.
            }
        }

        $referer = (string) $request->headers->get('referer', '');
        if ($referer === '') {
            return null;
        }

        $refHost = parse_url($referer, PHP_URL_HOST);
        if (is_string($refHost) && $refHost !== '' && strcasecmp($refHost, $request->getHost()) !== 0) {
            return null;
        }

        if ($routeName === 'supplier-invoices.bill-details') {
            $basePath = 'supplier-invoices/bill-details';
            $module = 'supplier_invoice';
        } elseif (str_ends_with($routeName, '.index')) {
            $moduleKey = substr($routeName, 0, -6);
            $basePath = str_replace('.', '/', $moduleKey);
            $module = $this->moduleFor($routeName);
        } else {
            return null;
        }

        if (trim($request->path(), '/') !== $basePath) {
            return null;
        }

        $refPath = trim((string) (parse_url($referer, PHP_URL_PATH) ?: ''), '/');
        if (! str_starts_with($refPath, $basePath.'/')) {
            return null;
        }

        $rest = substr($refPath, strlen($basePath) + 1);
        if (preg_match('/^(create|[^\/]+(\/(edit|print|preview))?)$/', $rest) !== 1) {
            return null;
        }

        return [
            'action' => 'back',
            'label' => 'Back',
            'module' => $module,
            'button' => 'Back',
        ];
    }

    /**
     * @return array{action: string, label: string, module: string}|null
     */
    private function resolveWeb(Request $request, string $routeName): ?array
    {
        if (str_starts_with($routeName, 'audit-logs.') || str_starts_with($routeName, 'audit-clicks.')) {
            return null;
        }

        $module = $this->moduleFor($routeName);

        if (str_ends_with($routeName, '.discard')) {
            return $this->action('discard', 'Discard', $module);
        }

        if (str_ends_with($routeName, '.cancel')) {
            return $this->action('cancel', 'Cancel', $module);
        }

        if (str_ends_with($routeName, '.post')) {
            return $this->action('post', 'Post', $module);
        }

        if (str_ends_with($routeName, '.pay')) {
            return $this->action('pay', 'Pay', $module);
        }

        if (str_ends_with($routeName, '.hold')) {
            return $this->action('hold', 'Hold', $module);
        }

        if (str_ends_with($routeName, '.verify')) {
            return $this->action('verify', 'Verify', $module);
        }

        if (str_ends_with($routeName, '.rebill')) {
            return $this->action('rebill', 'Rebill', $module);
        }

        if (str_ends_with($routeName, '.lines.restock') || str_ends_with($routeName, '.destroy-line')) {
            return $this->action('delete_line', 'Delete Line', $module);
        }

        if (str_ends_with($routeName, '.lines.destroy')) {
            return $this->action('delete_line', 'Delete Line', $module);
        }

        if (str_ends_with($routeName, '.destroy')) {
            return $this->action('delete', 'Delete', $module);
        }

        if (str_ends_with($routeName, '.approve-all')) {
            return $this->action('approve_all', 'Approve All', $module);
        }

        if (str_ends_with($routeName, '.approve-line')) {
            return $this->action('approve', 'Approve', $module);
        }

        if (str_ends_with($routeName, '.confirm-save')) {
            return $this->action('save', 'Save', $module);
        }

        if (str_ends_with($routeName, '.import-to-invoice')) {
            return $this->action('import_to_invoice', 'Import to Invoice', $module);
        }

        if (str_ends_with($routeName, '.add-lines-from')) {
            return $this->action('add_lines', 'Add Lines', $module);
        }

        if (str_ends_with($routeName, '.copy-lines')) {
            return $this->action('copy_lines', 'Copy Lines', $module);
        }

        if (str_ends_with($routeName, '.group-discount')) {
            return $this->action('group_discount', 'Apply Group Discount', $module);
        }

        if (str_ends_with($routeName, '.mark-ready')) {
            return $this->action('mark_ready', 'Mark as Ready', $module);
        }

        if (str_ends_with($routeName, '.bounce')) {
            return $this->action('bounce', 'Bounce Cheque', $module);
        }

        if (str_ends_with($routeName, '.clear-cheque') || str_ends_with($routeName, '.clear')) {
            return $this->action('clear_cheque', 'Clear Cheque', $module);
        }

        if (str_ends_with($routeName, '.confirm')) {
            return $this->action('confirm', 'Confirm', $module);
        }

        if (str_ends_with($routeName, '.allocate')) {
            return $this->action('allocate', 'Allocate Payment', $module);
        }

        if (str_ends_with($routeName, '.purchase')) {
            return $this->action('purchase', 'Purchase', $module);
        }

        if (str_ends_with($routeName, 'enquiries.order')) {
            return $this->action('order', 'Mark as Order', $module);
        }

        if (str_ends_with($routeName, 'enquiries.purchased')) {
            return $this->action('purchased', 'Mark as Purchased', $module);
        }

        if (str_ends_with($routeName, '.quick-store')) {
            return $this->action('create', 'Create', $module);
        }

        if (str_ends_with($routeName, '.quick-update')) {
            return $this->action('update', 'Update', $module);
        }

        if (str_ends_with($routeName, '.store')) {
            return $this->isMasterRoute($routeName)
                ? $this->action('create', 'Create', $module)
                : $this->action('save', 'Save', $module);
        }

        if (str_ends_with($routeName, '.update')) {
            return $this->isMasterRoute($routeName)
                ? $this->action('update', 'Update', $module)
                : $this->action('save', 'Save', $module);
        }

        return $this->resolveReportAction($request, $routeName, $module);
    }

    /**
     * @return array{action: string, label: string, module: string}|null
     */
    private function resolveReportAction(Request $request, string $routeName, string $module): ?array
    {
        $isReportRoute = str_starts_with($routeName, 'reports.')
            || str_starts_with($routeName, 'monthly-attendance-report.')
            || str_starts_with($routeName, 'pharmacy.home.card.')
            || str_starts_with($routeName, 'employee-performance.');

        $isPrintRoute = in_array($routeName, [
            'customer-invoices.print',
            'credit-notes.print',
            'supplier-invoices.print',
            'supplier-invoices.preview',
            'supplier-invoices.qr',
            'partner-payments.print',
            'purchase-orders.print-pdf',
            'purchase-orders.print-excel',
            'enquiries.print-excel',
            'enquiries.print-pdf',
            'customer-invoices.e-way-report',
        ], true);

        if (! $isReportRoute && ! $isPrintRoute) {
            return null;
        }

        if ($routeName === 'customer-invoices.e-way-report') {
            return $this->action('view_report', 'View E-Way Report', 'reports');
        }

        if (str_ends_with($routeName, '.excel')
            || str_ends_with($routeName, '.csv')
            || str_ends_with($routeName, '.export')
            || str_ends_with($routeName, '.pdf')
            || $routeName === 'supplier-invoices.qr'
        ) {
            return $this->action('export', 'Export', 'reports');
        }

        if (str_ends_with($routeName, '.print')
            || str_ends_with($routeName, '.print-pdf')
            || str_ends_with($routeName, '.print-excel')
            || str_ends_with($routeName, '.preview')
        ) {
            return $this->action('print', 'Print (F10)', 'reports');
        }

        if ($request->isMethod('GET')) {
            return $this->action('view_report', 'View Report', 'reports');
        }

        return null;
    }

    /**
     * @return array{action: string, label: string, module: string}|null
     */
    private function resolveApi(Request $request): ?array
    {
        $path = trim($request->path(), '/');
        $path = preg_replace('#^api/#', '', $path) ?? $path;

        return match ($path) {
            'flutter/add_to_invoice' => $this->action('add_to_invoice', 'Add to Invoice', 'customer_invoice'),
            'flutter/add_to_packing_slip' => $this->action('add_to_packing_slip', 'Add to Packing Slip', 'packing_slip'),
            'flutter/add_to_supplier_invoice' => $this->action('add_to_supplier_invoice', 'Add to Supplier Invoice', 'supplier_invoice'),
            'flutter/create_customer_payment', 'flutter/save_customer_payment' => $this->action('save_payment', 'Save Payment', 'partner_payment'),
            'flutter/process_customer_payment', 'flutter/pay_bill' => $this->action('pay', 'Pay Bill', 'partner_payment'),
            'flutter/action_customer_payment', 'flutter/customer_payment_action' => $this->resolveApiPaymentAction($request),
            'pharmacy_mgmnt/reset_quantity' => $this->action('reset_quantity', 'Reset Quantity', 'stock'),
            default => null,
        };
    }

    /**
     * @return array{action: string, label: string, module: string}
     */
    private function resolveApiPaymentAction(Request $request): array
    {
        $value = strtolower(trim((string) ($request->input('action') ?? $request->input('action_name') ?? $request->input('payment_action') ?? '')));

        if (str_contains($value, 'cancel')) {
            return $this->action('cancel', 'Cancel Payment', 'partner_payment');
        }

        if (str_contains($value, 'bounce')) {
            return $this->action('bounce', 'Bounce Cheque', 'partner_payment');
        }

        if (str_contains($value, 'clear')) {
            return $this->action('clear_cheque', 'Clear Cheque', 'partner_payment');
        }

        if (str_contains($value, 'pay')) {
            return $this->action('pay', 'Pay Bill', 'partner_payment');
        }

        if (str_contains($value, 'confirm') || str_contains($value, 'approve')) {
            return $this->action('confirm', 'Confirm Payment', 'partner_payment');
        }

        return $this->action('payment_action', 'Payment Action', 'partner_payment');
    }

    /**
     * @return array{action: string, label: string, module: string}
     */
    private function action(string $action, string $label, string $module): array
    {
        return ['action' => $action, 'label' => $label, 'module' => $module];
    }

    private function shouldSkipWebRoute(string $routeName): bool
    {
        if (in_array($routeName, ['login', 'logout'], true)) {
            return true;
        }

        foreach ([
            '.open-search',
            '.options',
            '.previous-options',
            '.supplier-invoice-options',
            '.supplier-invoice-lines',
            '.customer-history',
            '.customer-history-fragment',
            '.credit-snapshot',
            '.load-employees',
            '.scan-qr',
            '.search',
            '.list',
            '.open',
            '.kpi',
            '.bills',
            '.index',
            '.create',
            '.show',
            '.edit',
        ] as $suffix) {
            if (str_ends_with($routeName, $suffix)) {
                return true;
            }
        }

        return in_array($routeName, [
            'product-search.show',
            'qr-code.show',
            'invoice-history.index',
            'stock.search',
            'stock.purchase-sales',
            'stock.purchase-sales.create',
            'stock.create-order',
            'stock.stock-in',
            'pharmacy.home',
            'payment-book.index',
            'payment-book.search',
            'unpaid-dues.index',
            'stock-alerts.index',
            'stock-alerts.expired',
            'stock-alerts.nearest',
            'stock-alerts.item-to-expire',
            'stock-alerts.low-stock',
        ], true);
    }

    private function isMasterRoute(string $routeName): bool
    {
        return str_starts_with($routeName, 'masters.')
            || str_starts_with($routeName, 'employees.');
    }

    public function moduleForPagePath(?string $routeName, string $path): string
    {
        if (is_string($routeName) && $routeName !== '') {
            return $this->moduleFor($routeName);
        }

        $clean = trim((string) (parse_url($path, PHP_URL_PATH) ?: ''), '/');
        $parts = $clean === '' ? [] : explode('/', $clean);
        $first = $parts[0] ?? '';

        if ($first === 'masters' && isset($parts[1]) && $parts[1] !== '') {
            return $this->moduleFor('masters.'.$parts[1]);
        }

        if ($first === 'stock' && isset($parts[1])) {
            $stockMap = [
                'stock-ins' => 'stock.stock-ins',
                'transfers' => 'stock.transfers',
                'entries' => 'stock.entries',
            ];
            if (isset($stockMap[$parts[1]])) {
                return $this->moduleFor($stockMap[$parts[1]]);
            }
        }

        if ($first !== '') {
            return $this->moduleFor($first);
        }

        return 'master';
    }

    public function moduleFor(string $routeName): string
    {
        $map = [
            'masters.customers' => 'pharmacy_customer',
            'masters.suppliers' => 'pharmacy_supplier',
            'masters.medicines' => 'pharmacy_medicine',
            'masters.potencies' => 'pharmacy_potency',
            'masters.packings' => 'pharmacy_packing',
            'masters.companies' => 'pharmacy_company',
            'masters.racks' => 'pharmacy_rack',
            'masters.groups' => 'pharmacy_group',
            'masters.stock-locations' => 'pharmacy_stock_location',
            'masters.responsibles' => 'pharmacy_responsible',
            'masters.doctors' => 'pharmacy_doctor',
            'masters.users' => 'user',
            'masters.bank-details' => 'bank_detail',
            'masters.customer-discounts' => 'customer_discount',
            'masters.customer-group-discounts' => 'customer_group_discount',
            'masters.supplier-discounts' => 'supplier_discount',
            'masters.supplier-additional-discounts' => 'supplier_additional_discount',
            'masters.fiscal-years' => 'fiscal_year',
            'masters.account-periods' => 'account_period',
            'masters.expense-types' => 'pharmacy_expense_type',
            'customer-invoices' => 'customer_invoice',
            'holding-invoices' => 'holding_invoice',
            'b2b-invoices' => 'b2b_invoice',
            'packing-slips' => 'packing_slip',
            'quotations' => 'quotation',
            'credit-notes' => 'credit_note',
            'debit-notes' => 'debit_note',
            'supplier-invoices' => 'supplier_invoice',
            'purchase-orders' => 'purchase_order',
            'partner-payments' => 'partner_payment',
            'cheque-entries' => 'cheque_entry',
            'enquiries' => 'pharmacy_enquiry',
            'stock.stock-ins' => 'pharmacy_stock_in',
            'stock.transfers' => 'pharmacy_stock_transfer',
            'stock.entries' => 'entry_stock',
            'attendance-marking' => 'employee_attendance',
            'monthly-attendance-report' => 'attendance',
            'expense-books' => 'pharmacy_expense_book',
            'employees' => 'employee',
            'reports' => 'reports',
        ];

        foreach ($map as $prefix => $module) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix.'.')) {
                return $module;
            }
        }

        if (str_starts_with($routeName, 'pharmacy.home.card.')) {
            return 'reports';
        }

        if (str_starts_with($routeName, 'employee-performance.')) {
            return 'employee';
        }

        return 'master';
    }
}
