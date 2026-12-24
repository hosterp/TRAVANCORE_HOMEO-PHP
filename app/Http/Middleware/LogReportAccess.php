<?php

namespace App\Http\Middleware;

use App\Support\Auditing\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogReportAccess
{
    /**
     * Route names that always count as a report, print or export.
     *
     * @var list<string>
     */
    private const ROUTE_NAMES = [
        'customer-invoices.print',
        'customer-invoices.e-way-report',
        'credit-notes.print',
        'supplier-invoices.print',
        'supplier-invoices.preview',
        'supplier-invoices.qr',
        'partner-payments.print',
        'purchase-orders.print-pdf',
        'purchase-orders.print-excel',
        'enquiries.print-excel',
        'enquiries.print-pdf',
    ];

    /**
     * @var list<string>
     */
    private const ROUTE_PREFIXES = [
        'reports.',
        'monthly-attendance-report.',
        'pharmacy.home.card.',
        'employee-performance.',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || ! $request->user()) {
            return $response;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName === '' || ! $this->shouldLog($routeName) || $response->getStatusCode() >= 400) {
            return $response;
        }

        $filters = $request->query();
        unset($filters['_token'], $filters['password'], $filters['staff_password']);

        AuditLogger::report($this->actionFor($routeName), $this->reportName($routeName), $filters);

        return $response;
    }

    private function shouldLog(string $routeName): bool
    {
        if (in_array($routeName, self::ROUTE_NAMES, true)) {
            return true;
        }

        foreach (self::ROUTE_PREFIXES as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function actionFor(string $routeName): string
    {
        if (str_ends_with($routeName, '.excel')
            || str_ends_with($routeName, '.csv')
            || str_ends_with($routeName, '.export')
            || str_ends_with($routeName, '.pdf')
            || $routeName === 'supplier-invoices.qr'
            || str_starts_with($routeName, 'pharmacy.home.card.')
        ) {
            return 'export_report';
        }

        if (str_contains($routeName, 'print') || str_contains($routeName, 'preview')) {
            return 'print_report';
        }

        return 'view_report';
    }

    private function reportName(string $routeName): string
    {
        $names = [
            'reports.tax' => 'GST Tax Report (Sales)',
            'reports.purchase-tax' => 'GST Tax Report (Purchase)',
            'reports.sales' => 'Sales Report',
            'reports.net-amount' => 'Net Amount Report',
            'reports.expense-book' => 'Expense Book Report',
            'reports.expense-types' => 'Expense Types Report',
            'reports.customer-invoices' => 'Customer Invoice Report',
            'reports.supplier-invoices' => 'Supplier Invoice Report',
            'reports.customer-pending-invoices' => 'Customer Pending Invoice Report',
            'reports.purchase' => 'Purchase Report',
            'reports.cashbook' => 'Cash Book',
            'reports.customer-payments' => 'Customer Payment Report',
            'monthly-attendance-report.index' => 'Monthly Attendance Report',
            'monthly-attendance-report.view' => 'Monthly Attendance Report',
            'monthly-attendance-report.print' => 'Monthly Attendance Report',
            'customer-invoices.e-way-report' => 'E-Way Report',
            'customer-invoices.print' => 'Customer Invoice Print',
            'credit-notes.print' => 'Credit Note Print',
            'supplier-invoices.print' => 'Supplier Invoice Print',
            'supplier-invoices.preview' => 'Supplier Invoice Preview',
            'partner-payments.print' => 'Customer Payment Print',
            'purchase-orders.print-pdf' => 'Purchase Order PDF',
            'purchase-orders.print-excel' => 'Purchase Order Excel',
            'enquiries.print-excel' => 'Enquiry Excel',
            'enquiries.print-pdf' => 'Enquiry PDF',
            'pharmacy.home.card.excel' => 'Dashboard Card Excel',
            'pharmacy.home.card.pdf' => 'Dashboard Card PDF',
        ];

        if (isset($names[$routeName])) {
            return $names[$routeName];
        }

        $base = preg_replace('/\.(pdf|excel|csv|export|print)$/', '', $routeName) ?? $routeName;

        if (isset($names[(string) $base])) {
            return $names[(string) $base];
        }

        $formatted = ucwords(str_replace(['reports.', '.', '-'], ['', ' ', ' '], (string) $base));

        return str_contains($routeName, 'print')
            ? $formatted.' Print'
            : (str_contains($routeName, '.excel') || str_contains($routeName, '.csv') || str_contains($routeName, '.pdf')
                ? $formatted.' Export'
                : $formatted);
    }
}
