<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ParsesReportFilterInput;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\PartnerPayment;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyResponsible;
use App\Models\PharmacySupplier;
use App\Models\SupplierInvoiceLine;
use App\Models\User;
use App\Services\Pharmacy\WkhtmlToPdf;
use App\Support\Exports\PurchaseReportXlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use RuntimeException;

class ReportController extends Controller
{
    use ParsesReportFilterInput;

    public function __construct(
        private readonly WkhtmlToPdf $wkhtmlToPdf,
    ) {}

    public function expenseBook(): RedirectResponse
    {
        return redirect()->route('expense-books.index');
    }

    public function expenseTypes(): RedirectResponse
    {
        return redirect()->route('masters.expense-types.index');
    }

    public function customerInvoices(Request $request): View
    {
        return view('pharmacy.reports.customer-invoice-wizard', [
            'filters' => $this->customerInvoiceFilters($request),
            ...$this->customerInvoiceMasterOptions(),
        ]);
    }

    public function customerInvoicesPrint(Request $request): View|Response
    {
        $filters = $this->customerInvoiceFilters($request);
        $rows = $this->customerInvoiceRows($filters);

        if ($request->boolean('html') || $request->boolean('noprint')) {
            return view('pharmacy.reports.customer-invoice-print', [
                'filters' => $filters,
                'rows' => $rows,
                'pdfMode' => false,
            ]);
        }

        return $this->pdfReportResponse('pharmacy.reports.customer-invoice-print', [
            'filters' => $filters,
            'rows' => $rows,
        ], [
            'page_size' => 'A4',
            'orientation' => 'Landscape',
            'margin_top' => '8mm',
            'margin_bottom' => '8mm',
            'margin_left' => '8mm',
            'margin_right' => '8mm',
            'smart_shrinking' => true,
            // A4 landscape at ~96dpi so the table scales onto one page width.
            'viewport_size' => '1123x794',
        ], 'Customer Invoice Detailed Report.pdf');
    }

    public function supplierInvoices(Request $request): View
    {
        return view('pharmacy.reports.supplier-invoice-wizard', [
            'filters' => $this->supplierInvoiceFilters($request),
            'suppliers' => PharmacySupplier::query()->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    public function supplierInvoicesPrint(Request $request): View|Response
    {
        $filters = $this->supplierInvoiceFilters($request);
        $rows = $this->supplierInvoiceRows($filters);

        if ($request->boolean('html') || $request->boolean('noprint')) {
            return view('pharmacy.reports.supplier-invoice-print', [
                'filters' => $filters,
                'rows' => $rows,
                'pdfMode' => false,
            ]);
        }

        return $this->pdfReportResponse('pharmacy.reports.supplier-invoice-print', [
            'filters' => $filters,
            'rows' => $rows,
        ], [
            'page_size' => 'A4',
            'orientation' => 'Portrait',
            'margin_top' => '12mm',
            'margin_bottom' => '12mm',
            'margin_left' => '10mm',
            'margin_right' => '10mm',
            'smart_shrinking' => true,
            // A4 portrait at ~96dpi.
            'viewport_size' => '794x1123',
        ], 'Supplier Invoice Detailed Report.pdf');
    }

    public function customerPendingInvoices(Request $request): View
    {
        return view('pharmacy.reports.customer-pending-invoice-wizard', [
            'filters' => $this->customerPendingInvoiceFilters($request),
            ...$this->customerPendingInvoiceMasterOptions(),
        ]);
    }

    public function customerPendingInvoicesView(Request $request): View
    {
        $filters = $this->customerPendingInvoiceFilters($request);

        return view('pharmacy.reports.customer-pending-invoice-print', [
            'filters' => $filters,
            'rows' => $this->customerPendingInvoiceRows($filters),
            'pdfMode' => false,
        ]);
    }

    public function customerPendingInvoicesPrint(Request $request): View|Response
    {
        $filters = $this->customerPendingInvoiceFilters($request);
        $rows = $this->customerPendingInvoiceRows($filters);

        if ($request->boolean('html') || $request->boolean('noprint')) {
            return view('pharmacy.reports.customer-pending-invoice-print', [
                'filters' => $filters,
                'rows' => $rows,
                'pdfMode' => false,
            ]);
        }

        return $this->pdfReportResponse('pharmacy.reports.customer-pending-invoice-print', [
            'filters' => $filters,
            'rows' => $rows,
        ], [
            'page_size' => 'A4',
            'orientation' => 'Portrait',
            'margin_top' => '12mm',
            'margin_bottom' => '12mm',
            'margin_left' => '10mm',
            'margin_right' => '10mm',
            'smart_shrinking' => true,
            'viewport_size' => '794x1123',
        ], 'Customer Pending Invoice Report.pdf');
    }

    public function purchase(Request $request): View
    {
        return view('pharmacy.reports.purchase-wizard', [
            'filters' => $this->purchaseFilters($request),
            ...$this->purchaseMasterOptions(),
        ]);
    }

    public function purchaseView(Request $request): View
    {
        $filters = $this->purchaseFilters($request);

        return view('pharmacy.reports.purchase-view', [
            'filters' => $filters,
            'rows' => $this->purchaseRows($filters),
            ...$this->purchaseMasterOptions(),
        ]);
    }

    public function purchasePrint(Request $request): View|Response
    {
        $filters = $this->purchaseFilters($request);
        $rows = $this->purchaseRows($filters);

        if ($request->boolean('html') || $request->boolean('noprint')) {
            return view('pharmacy.reports.purchase-print', [
                'filters' => $filters,
                'rows' => $rows,
                'pdfMode' => false,
            ]);
        }

        return $this->pdfReportResponse('pharmacy.reports.purchase-print', [
            'filters' => $filters,
            'rows' => $rows,
        ], [
            'page_size' => 'A4',
            'orientation' => 'Landscape',
            'margin_top' => '10mm',
            'margin_bottom' => '10mm',
            'margin_left' => '8mm',
            'margin_right' => '8mm',
            'smart_shrinking' => true,
            'viewport_size' => '1123x794',
        ], 'Purchase Report.pdf');
    }

    public function purchaseExcel(Request $request): Response
    {
        $filters = $this->purchaseFilters($request);
        $rows = $this->purchaseRows($filters);
        $filename = 'Purchase_Report_'.now()->format('Y-m-d').'.xlsx';
        $binary = (new PurchaseReportXlsxWriter)->build($rows);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Render a report blade to PDF; falls back to the printable HTML view when wkhtmltopdf fails.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $pdfOptions
     */
    protected function pdfReportResponse(string $view, array $data, array $pdfOptions, string $filename): View|Response
    {
        $html = view($view, [...$data, 'pdfMode' => true])->render();

        try {
            $pdf = $this->wkhtmlToPdf->fromHtml($html, $pdfOptions);
        } catch (RuntimeException $e) {
            report($e);

            return view($view, [...$data, 'pdfMode' => false]);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    protected function placeholder(string $title, string $subtitle): View
    {
        return view('pharmacy.invoices.placeholder', [
            'title' => $title,
            'subtitle' => $subtitle,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function purchaseFilters(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'string', 'max:20'],
            'date_to' => ['nullable', 'string', 'max:20'],
            'medicine_id' => ['nullable'],
            'packing_id' => ['nullable'],
            'potency_id' => ['nullable'],
            'company_id' => ['nullable'],
            'group_id' => ['nullable'],
        ]);

        $this->normalizeReportDates($data, ['date_from', 'date_to']);

        if (! empty($data['date_from']) && ! empty($data['date_to']) && $data['date_from'] > $data['date_to']) {
            [$data['date_from'], $data['date_to']] = [$data['date_to'], $data['date_from']];
        }

        return [
            'date_from' => $data['date_from'] ?? null,
            'date_to' => $data['date_to'] ?? null,
            'medicine_id' => $this->resolveMasterId($data['medicine_id'] ?? null, PharmacyMedicine::class),
            'packing_id' => $this->resolveMasterId($data['packing_id'] ?? null, PharmacyPacking::class),
            'potency_id' => $this->resolveMasterId($data['potency_id'] ?? null, PharmacyPotency::class),
            'company_id' => $this->resolveMasterId($data['company_id'] ?? null, PharmacyCompany::class),
            'group_id' => $this->resolveMasterId($data['group_id'] ?? null, PharmacyGroup::class),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function purchaseMasterOptions(): array
    {
        return [
            'medicines' => PharmacyMedicine::query()->orderBy('name')->limit(500)->get(['id', 'name']),
            'companies' => PharmacyCompany::query()->orderBy('name')->get(['id', 'name']),
            'groups' => PharmacyGroup::query()->orderBy('name')->get(['id', 'name']),
            'potencies' => PharmacyPotency::query()->orderBy('name')->get(['id', 'name']),
            'packings' => PharmacyPacking::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    protected function purchaseRows(array $filters): Collection
    {
        $purchaseBills = SupplierInvoiceLine::query()
            ->with(['invoice', 'medicine', 'rack'])
            ->whereHas('invoice', function ($invoice) use ($filters): void {
                $invoice->where('state', '!=', 'cancelled')
                    ->when(filled($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
                    ->when(filled($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']));
            })
            ->when(filled($filters['medicine_id']), fn ($q) => $q->where('medicine_id', $filters['medicine_id']))
            ->when(filled($filters['packing_id']), fn ($q) => $q->where('packing_id', $filters['packing_id']))
            ->when(filled($filters['potency_id']), fn ($q) => $q->where('potency_id', $filters['potency_id']))
            ->when(filled($filters['company_id']), fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when(filled($filters['group_id']), fn ($q) => $q->where('group_id', $filters['group_id']))
            ->limit(4000)
            ->get()
            ->map(function (SupplierInvoiceLine $line) {
                return $this->mapPurchaseReportRow(
                    date: optional($line->invoice?->invoice_date)->format('d/m/Y') ?: '',
                    sortDate: optional($line->invoice?->invoice_date)?->toDateString() ?: '',
                    billNo: $line->invoice?->displayNumber() ?: '',
                    type: 'Purchase Bill',
                    product: $line->medicine?->name ?: '',
                    batch: (string) ($line->batch ?: ''),
                    expiry: $this->formatPurchaseExpiry($line->exp),
                    rack: $line->rack?->name ?: '',
                    qty: (float) ($line->received_qty ?: $line->qty ?: $line->ordered_qty ?: 0),
                    sortId: (int) $line->id,
                );
            });

        $noteLines = CustomerInvoiceLine::query()
            ->with(['invoice', 'medicine', 'rack'])
            ->whereHas('invoice', function ($invoice) use ($filters): void {
                $invoice->where('state', '!=', 'cancelled')
                    ->where(function ($notes): void {
                        $notes->where('is_debit_note', true)
                            ->orWhere(function ($credit) {
                                $credit->where('is_credit_note', true)
                                    ->whereNotIn('state', ['moved_to_holding', 'moved']);
                            });
                    })
                    ->when(filled($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
                    ->when(filled($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']));
            })
            ->when(filled($filters['medicine_id']), fn ($q) => $q->where('medicine_id', $filters['medicine_id']))
            ->when(filled($filters['packing_id']), fn ($q) => $q->where('packing_id', $filters['packing_id']))
            ->when(filled($filters['potency_id']), fn ($q) => $q->where('potency_id', $filters['potency_id']))
            ->when(filled($filters['company_id']), fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when(filled($filters['group_id']), fn ($q) => $q->where('group_id', $filters['group_id']))
            ->limit(1500)
            ->get()
            ->map(function (CustomerInvoiceLine $line) {
                $invoice = $line->invoice;
                $type = $invoice?->is_debit_note ? 'Debit Note' : 'Credit Note';

                return $this->mapPurchaseReportRow(
                    date: optional($invoice?->invoice_date)->format('d/m/Y') ?: '',
                    sortDate: optional($invoice?->invoice_date)?->toDateString() ?: '',
                    billNo: $invoice?->displayNumber() ?: '',
                    type: $type,
                    product: $line->medicine?->name ?: '',
                    batch: (string) ($line->batch ?: ''),
                    expiry: $this->formatPurchaseExpiry($line->exp),
                    rack: $line->rack?->name ?: '',
                    qty: (float) ($line->qty ?? 0),
                    sortId: (int) $line->id,
                );
            });

        return $purchaseBills
            ->concat($noteLines)
            ->sortBy([
                ['sort_date', 'asc'],
                ['sort_id', 'asc'],
            ])
            ->values()
            ->take(5000)
            ->map(function (array $row) {
                unset($row['sort_date'], $row['sort_id']);

                return $row;
            })
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapPurchaseReportRow(
        string $date,
        string $sortDate,
        string $billNo,
        string $type,
        string $product,
        string $batch,
        string $expiry,
        string $rack,
        float $qty,
        int $sortId,
    ): array {
        return [
            'date' => $date,
            'sort_date' => $sortDate,
            'bill_no' => $billNo,
            'type' => $type,
            'product' => $product,
            'batch' => $batch,
            'expiry' => $expiry,
            'rack' => $rack,
            'purchased_qty' => $qty,
            'sort_id' => $sortId,
        ];
    }

    protected function formatPurchaseExpiry(mixed $exp): string
    {
        if (! $exp) {
            return '';
        }

        if (method_exists($exp, 'format')) {
            return $exp->format('m/Y');
        }

        try {
            return Carbon::parse((string) $exp)->format('m/Y');
        } catch (\Throwable) {
            return (string) $exp;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function customerPendingInvoiceFilters(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'string', 'max:20'],
            'date_to' => ['nullable', 'string', 'max:20'],
            'pharmacy_customer_id' => ['nullable'],
            'responsible_person_id' => ['nullable'],
        ]);

        $this->normalizeReportDates($data, ['date_from', 'date_to']);

        if (! empty($data['date_from']) && ! empty($data['date_to']) && $data['date_from'] > $data['date_to']) {
            [$data['date_from'], $data['date_to']] = [$data['date_to'], $data['date_from']];
        }

        return [
            'date_from' => $data['date_from'] ?? null,
            'date_to' => $data['date_to'] ?? null,
            'pharmacy_customer_id' => $this->resolveMasterId($data['pharmacy_customer_id'] ?? null, PharmacyCustomer::class),
            'responsible_person_id' => $this->resolveMasterId($data['responsible_person_id'] ?? null, PharmacyResponsible::class),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function customerPendingInvoiceMasterOptions(): array
    {
        return [
            'customers' => PharmacyCustomer::query()->orderBy('name')->limit(500)->get(['id', 'name']),
            'responsibles' => PharmacyResponsible::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    protected function customerPendingInvoiceRows(array $filters): Collection
    {
        $query = CustomerInvoice::query()
            ->with(['customer', 'responsiblePerson'])
            ->unpaidDues()
            ->when(filled($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
            ->when(filled($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']))
            ->when(filled($filters['pharmacy_customer_id']), fn ($q) => $q->where('pharmacy_customer_id', $filters['pharmacy_customer_id']))
            ->when(filled($filters['responsible_person_id']), fn ($q) => $q->where('responsible_person_id', $filters['responsible_person_id']))
            ->orderBy('invoice_date')
            ->orderBy('id');

        return $query->limit(1000)->get()->map(function (CustomerInvoice $invoice) {
            $customer = $invoice->customer;
            $customerLabel = trim((string) ($customer?->name ?? ''));
            if ($customer?->place) {
                $customerLabel = trim($customerLabel.', '.$customer->place);
            }

            $billAmount = round((float) ($invoice->total ?? 0), 2);
            $balance = round((float) ($invoice->balance ?? 0), 2);
            $paidAmount = round(max(0, $billAmount - $balance), 2);
            $responsible = trim((string) ($invoice->responsiblePerson?->name ?? ''));

            return [
                'date' => optional($invoice->invoice_date)->format('d/m/Y') ?: '',
                'customer' => $customerLabel !== '' ? $customerLabel : '-',
                'responsible' => $responsible !== '' ? $responsible : '-',
                'bill_amount' => $billAmount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
            ];
        })->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function supplierInvoiceFilters(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'string', 'max:20'],
            'date_to' => ['nullable', 'string', 'max:20'],
            'pharmacy_supplier_id' => ['nullable'],
        ]);

        $this->normalizeReportDates($data, ['date_from', 'date_to']);

        if (! empty($data['date_from']) && ! empty($data['date_to']) && $data['date_from'] > $data['date_to']) {
            [$data['date_from'], $data['date_to']] = [$data['date_to'], $data['date_from']];
        }

        return [
            'date_from' => $data['date_from'] ?? null,
            'date_to' => $data['date_to'] ?? null,
            'pharmacy_supplier_id' => $this->resolveMasterId($data['pharmacy_supplier_id'] ?? null, PharmacySupplier::class),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    protected function supplierInvoiceRows(array $filters): Collection
    {
        $query = SupplierInvoiceLine::query()
            ->with(['invoice', 'medicine'])
            ->whereHas('invoice', function ($invoice) use ($filters): void {
                $invoice->where('state', '!=', 'cancelled')
                    ->when(filled($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
                    ->when(filled($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']))
                    ->when(filled($filters['pharmacy_supplier_id']), fn ($q) => $q->where('pharmacy_supplier_id', $filters['pharmacy_supplier_id']));
            })
            ->join('supplier_invoices', 'supplier_invoices.id', '=', 'supplier_invoice_lines.supplier_invoice_id')
            ->orderBy('supplier_invoices.invoice_date')
            ->orderBy('supplier_invoices.id')
            ->orderBy('supplier_invoice_lines.id')
            ->select('supplier_invoice_lines.*');

        return $query->limit(1500)->get()->map(function (SupplierInvoiceLine $line) {
            $exp = $line->exp;
            $expLabel = '';
            if ($exp) {
                $expLabel = method_exists($exp, 'format')
                    ? $exp->format('d/m/Y')
                    : (string) $exp;
            }

            return [
                'date' => optional($line->invoice?->invoice_date)->format('d/m/Y') ?: '',
                'medicine' => $line->medicine?->name ?: '',
                'mfg' => filled($line->mfd) ? (string) $line->mfd : '',
                'exp' => $expLabel,
                'amount' => (float) ($line->grand_total ?? 0),
            ];
        })->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function customerInvoiceFilters(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'string', 'max:20'],
            'date_to' => ['nullable', 'string', 'max:20'],
            'pharmacy_customer_id' => ['nullable'],
            'medicine_id' => ['nullable'],
            'potency_id' => ['nullable'],
            'group_id' => ['nullable'],
            'company_id' => ['nullable'],
            'packing_id' => ['nullable'],
        ]);

        $this->normalizeReportDates($data, ['date_from', 'date_to']);

        if (! empty($data['date_from']) && ! empty($data['date_to']) && $data['date_from'] > $data['date_to']) {
            [$data['date_from'], $data['date_to']] = [$data['date_to'], $data['date_from']];
        }

        return [
            'date_from' => $data['date_from'] ?? null,
            'date_to' => $data['date_to'] ?? null,
            'pharmacy_customer_id' => $this->resolveMasterId($data['pharmacy_customer_id'] ?? null, PharmacyCustomer::class),
            'medicine_id' => $this->resolveMasterId($data['medicine_id'] ?? null, PharmacyMedicine::class),
            'potency_id' => $this->resolveMasterId($data['potency_id'] ?? null, PharmacyPotency::class),
            'group_id' => $this->resolveMasterId($data['group_id'] ?? null, PharmacyGroup::class),
            'company_id' => $this->resolveMasterId($data['company_id'] ?? null, PharmacyCompany::class),
            'packing_id' => $this->resolveMasterId($data['packing_id'] ?? null, PharmacyPacking::class),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function customerInvoiceMasterOptions(): array
    {
        return [
            'customers' => PharmacyCustomer::query()->orderBy('name')->limit(500)->get(['id', 'name']),
            'medicines' => PharmacyMedicine::query()->orderBy('name')->limit(500)->get(['id', 'name']),
            'companies' => PharmacyCompany::query()->orderBy('name')->get(['id', 'name']),
            'groups' => PharmacyGroup::query()->orderBy('name')->get(['id', 'name']),
            'potencies' => PharmacyPotency::query()->orderBy('name')->get(['id', 'name']),
            'packings' => PharmacyPacking::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    protected function customerInvoiceRows(array $filters): Collection
    {
        $query = CustomerInvoiceLine::query()
            ->with([
                'invoice.customer',
                'medicine',
                'potency',
                'group',
                'company',
                'packing',
            ])
            ->whereHas('invoice', function ($invoice) use ($filters): void {
                $invoice->where('is_holding_invoice', false)
                    ->where('is_packing_invoice', false)
                    ->where('is_quotation_invoice', false)
                    ->where('is_credit_note', false)
                    ->where('is_debit_note', false)
                    ->where('state', '!=', 'cancelled')
                    ->when(filled($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
                    ->when(filled($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']))
                    ->when(filled($filters['pharmacy_customer_id']), fn ($q) => $q->where('pharmacy_customer_id', $filters['pharmacy_customer_id']));
            })
            ->when(filled($filters['medicine_id']), fn ($q) => $q->where('medicine_id', $filters['medicine_id']))
            ->when(filled($filters['company_id']), fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when(filled($filters['group_id']), fn ($q) => $q->where('group_id', $filters['group_id']))
            ->when(filled($filters['potency_id']), fn ($q) => $q->where('potency_id', $filters['potency_id']))
            ->when(filled($filters['packing_id']), fn ($q) => $q->where('packing_id', $filters['packing_id']))
            ->join('customer_invoices', 'customer_invoices.id', '=', 'customer_invoice_lines.customer_invoice_id')
            ->orderBy('customer_invoices.invoice_date')
            ->orderBy('customer_invoices.id')
            ->orderBy('customer_invoice_lines.id')
            ->select('customer_invoice_lines.*');

        return $query->limit(1500)->get()->map(function (CustomerInvoiceLine $line) {
            $customer = $line->invoice?->customer;
            $customerLabel = trim((string) ($customer?->name ?? ''));
            if ($customer?->place) {
                $customerLabel = trim($customerLabel.', '.$customer->place);
            }

            $exp = $line->exp;
            $expLabel = '';
            if ($exp) {
                $expLabel = method_exists($exp, 'format')
                    ? $exp->format('d/m/Y')
                    : (string) $exp;
            }

            return [
                'date' => optional($line->invoice?->invoice_date)->format('d/m/Y') ?: '',
                'customer' => $customerLabel,
                'medicine' => $line->medicine?->name ?: '',
                'potency' => $line->potency?->name ?: '',
                'group' => $line->group?->name ?: '',
                'company' => $line->company?->name ?: '',
                'packing' => $line->packing?->name ?: '',
                'mfg' => filled($line->mfg) ? (string) $line->mfg : '',
                'exp' => $expLabel,
                'amount' => (float) ($line->total ?? 0),
            ];
        })->values();
    }

    public function cashbook(Request $request): View
    {
        if ($request->boolean('print')) {
            return $this->cashbookPrint($request);
        }

        $payload = $this->cashbookReportPayload($request);

        return view('pharmacy.reports.cashbook', [
            'rows' => $payload['rows'],
            'total' => $payload['total'],
            'dateFrom' => $payload['date_from'],
            'dateTo' => $payload['date_to'],
            'from' => $payload['date_from'],
            'to' => $payload['date_to'],
            'paymentMode' => $payload['payment_mode'],
            'userId' => $payload['user_id'],
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'print' => false,
        ]);
    }

    public function cashbookPrint(Request $request): View|Response
    {
        $payload = $this->cashbookReportPayload($request);
        $userName = $payload['user_id']
            ? User::query()->whereKey($payload['user_id'])->value('name')
            : null;

        $viewData = [
            'rows' => $payload['rows'],
            'total' => $payload['total'],
            'dateFrom' => $payload['date_from'],
            'dateTo' => $payload['date_to'],
            'paymentMode' => $payload['payment_mode'],
            'userName' => $userName,
            'autoPrint' => $request->boolean('print') && ! $request->boolean('noprint'),
        ];

        if ($request->boolean('html') || $request->boolean('noprint') || $request->boolean('print')) {
            return view('pharmacy.reports.cashbook-print', [
                ...$viewData,
                'pdfMode' => false,
            ]);
        }

        return $this->pdfReportResponse('pharmacy.reports.cashbook-print', $viewData, [
            'page_size' => 'A4',
            'orientation' => 'Portrait',
            'margin_top' => '10mm',
            'margin_bottom' => '10mm',
            'margin_left' => '10mm',
            'margin_right' => '10mm',
            'smart_shrinking' => true,
            'viewport_size' => '794x1123',
        ], 'Cashbook.pdf');
    }

    /**
     * @return array{
     *     date_from: string,
     *     date_to: string,
     *     payment_mode: string,
     *     user_id: ?int,
     *     rows: Collection<int, CustomerInvoice>,
     *     total: float
     * }
     */
    protected function cashbookReportPayload(Request $request): array
    {
        $dateFrom = $this->parseFlexibleDate($request->input('from', $request->input('date_from')))
            ?? now()->toDateString();
        $dateTo = $this->parseFlexibleDate($request->input('to', $request->input('date_to')))
            ?? now()->toDateString();
        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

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

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'payment_mode' => $paymentMode,
            'user_id' => $userId,
            'rows' => $rows,
            'total' => round((float) $rows->sum('total'), 2),
        ];
    }

    public function customerPayments(Request $request): View
    {
        if ($request->boolean('print')) {
            return $this->customerPaymentsPrint($request);
        }

        $payload = $this->customerPaymentReportPayload($request);

        return view('pharmacy.reports.customer-payments', [
            'rows' => $payload['payments'],
            'printRows' => $payload['print_rows'],
            'printTotals' => $payload['print_totals'],
            'total' => $payload['total'],
            'dateFrom' => $payload['date_from'],
            'dateTo' => $payload['date_to'],
            'from' => $payload['date_from'],
            'to' => $payload['date_to'],
            'customerId' => $payload['customer_id'],
            'receiptNumber' => $payload['receipt_number'],
            'userId' => $payload['user_id'],
            'customers' => PharmacyCustomer::query()->orderBy('name')->get(['id', 'name', 'place']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'print' => false,
        ]);
    }

    public function customerPaymentsPrint(Request $request): View|Response
    {
        $payload = $this->customerPaymentReportPayload($request);

        $viewData = [
            'filters' => [
                'date_from' => $payload['date_from'],
                'date_to' => $payload['date_to'],
            ],
            'rows' => $payload['print_rows'],
            'totals' => $payload['print_totals'],
            'autoPrint' => $request->boolean('print') && ! $request->boolean('noprint'),
        ];

        // Browser HTML preview only when explicitly requested.
        // Default Print / PDF path uses landscape PDF so all 14 columns fit completely.
        if ($request->boolean('html') || $request->boolean('noprint')) {
            return view('pharmacy.reports.customer-payments-print', [
                ...$viewData,
                'pdfMode' => false,
                'autoPrint' => false,
            ]);
        }

        if ($request->boolean('print')) {
            return view('pharmacy.reports.customer-payments-print', [
                ...$viewData,
                'pdfMode' => false,
                'autoPrint' => true,
            ]);
        }

        return $this->pdfReportResponse('pharmacy.reports.customer-payments-print', $viewData, [
            'page_size' => 'A4',
            'orientation' => 'Landscape',
            'margin_top' => '8mm',
            'margin_bottom' => '8mm',
            'margin_left' => '6mm',
            'margin_right' => '6mm',
            'smart_shrinking' => true,
            'viewport_size' => '1400x900',
        ], 'customer-payment-report.pdf');
    }

    /**
     * @return array{
     *     date_from: string,
     *     date_to: string,
     *     customer_id: ?int,
     *     receipt_number: string,
     *     user_id: ?int,
     *     payments: Collection<int, PartnerPayment>,
     *     total: float,
     *     print_rows: list<array<string, mixed>>,
     *     print_totals: array<string, float>
     * }
     */
    protected function customerPaymentReportPayload(Request $request): array
    {
        $dateFrom = $this->parseFlexibleDate($request->input('from', $request->input('date_from')))
            ?? now()->startOfMonth()->toDateString();
        $dateTo = $this->parseFlexibleDate($request->input('to', $request->input('date_to')))
            ?? now()->toDateString();
        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $customerId = $this->resolveMasterId($request->input('pharmacy_customer_id'), PharmacyCustomer::class);
        $receiptNumber = trim((string) $request->input('receipt_number', ''));
        $userId = $this->resolveMasterId($request->input('user_id'), User::class);
        $userName = $userId
            ? User::query()->whereKey($userId)->value('name')
            : null;

        $query = PartnerPayment::query()
            ->with(['customer', 'responsiblePerson', 'lines'])
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->whereNotIn('state', ['cancelled', 'bounced']);

        if ($customerId) {
            $query->where('pharmacy_customer_id', $customerId);
        }
        if ($receiptNumber !== '') {
            $query->where('name', 'like', '%'.$receiptNumber.'%');
        }
        if ($userName) {
            $query->where('validated_by', $userName);
        }

        $payments = $query->orderBy('date')->orderBy('name')->get();
        $printRows = $this->customerPaymentPrintRows($payments);
        $printTotals = [
            'credit' => round((float) collect($printRows)->sum('credit'), 2),
            'cash' => round((float) collect($printRows)->sum('cash'), 2),
            'advance' => round((float) collect($printRows)->sum('advance'), 2),
            'upi' => round((float) collect($printRows)->sum('upi'), 2),
            'cheque' => round((float) collect($printRows)->sum('cheque'), 2),
            'card' => round((float) collect($printRows)->sum('card'), 2),
            'total_bill_amount' => round((float) collect($printRows)->sum('total_bill_amount'), 2),
            'paid_amount' => round((float) collect($printRows)->sum('paid_amount'), 2),
        ];

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'customer_id' => $customerId,
            'receipt_number' => $receiptNumber,
            'user_id' => $userId,
            'payments' => $payments,
            'total' => round((float) $payments->sum('received_amount'), 2),
            'print_rows' => $printRows,
            'print_totals' => $printTotals,
        ];
    }

    /**
     * @param  Collection<int, PartnerPayment>  $payments
     * @return list<array<string, mixed>>
     */
    protected function customerPaymentPrintRows(Collection $payments): array
    {
        $rows = [];

        foreach ($payments as $payment) {
            $mode = $payment->use_advance ? 'advance' : strtolower((string) ($payment->payment_mode ?? ''));
            $customerName = trim(($payment->customer?->name ?? '—').($payment->customer?->place ? ', '.$payment->customer->place : ''));
            $responsible = $payment->responsiblePerson?->name ?: '—';
            $user = $payment->validated_by ?: '—';
            $dateLabel = optional($payment->date)->format('d/m/Y') ?: '';
            $selectedLines = $payment->lines
                ->filter(fn ($line) => (bool) ($line->selected ?? true) || (float) ($line->amount_to_pay ?? 0) > 0)
                ->values();

            if ($selectedLines->isEmpty()) {
                $paid = round((float) ($payment->received_amount ?? 0), 2);
                $rows[] = $this->customerPaymentPrintRow(
                    date: $dateLabel,
                    receiptNo: (string) $payment->name,
                    user: $user,
                    customerName: $customerName,
                    responsible: $responsible,
                    billNumber: '',
                    mode: $mode,
                    modeAmount: $paid,
                    totalBillAmount: 0.0,
                    paidAmount: $paid,
                );

                continue;
            }

            foreach ($selectedLines as $line) {
                $paid = round((float) ($line->amount_to_pay ?? 0), 2);
                $billTotal = round((float) ($line->total ?? 0), 2);
                $rows[] = $this->customerPaymentPrintRow(
                    date: $dateLabel,
                    receiptNo: (string) $payment->name,
                    user: $user,
                    customerName: $customerName,
                    responsible: $responsible,
                    billNumber: (string) ($line->invoice_number ?: ''),
                    mode: $mode,
                    modeAmount: $paid,
                    totalBillAmount: $billTotal,
                    paidAmount: $paid,
                );
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    protected function customerPaymentPrintRow(
        string $date,
        string $receiptNo,
        string $user,
        string $customerName,
        string $responsible,
        string $billNumber,
        string $mode,
        float $modeAmount,
        float $totalBillAmount,
        float $paidAmount,
    ): array {
        $modes = [
            'credit' => 0.0,
            'cash' => 0.0,
            'advance' => 0.0,
            'upi' => 0.0,
            'cheque' => 0.0,
            'card' => 0.0,
        ];
        if (array_key_exists($mode, $modes)) {
            $modes[$mode] = $modeAmount;
        }

        return [
            'date' => $date,
            'receipt_no' => $receiptNo,
            'user' => $user,
            'customer_name' => $customerName,
            'responsible' => $responsible,
            'bill_number' => $billNumber,
            'credit' => $modes['credit'],
            'cash' => $modes['cash'],
            'advance' => $modes['advance'],
            'upi' => $modes['upi'],
            'cheque' => $modes['cheque'],
            'card' => $modes['card'],
            'total_bill_amount' => $totalBillAmount,
            'paid_amount' => $paidAmount,
        ];
    }
}
