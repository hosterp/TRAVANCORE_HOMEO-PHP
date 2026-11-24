<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Concerns\ParsesReportFilterInput;
use App\Http\Controllers\Controller;
use App\Models\CustomerInvoice;
use App\Models\PharmacyCompany;
use App\Models\PharmacyCustomer;
use App\Models\PharmacyDoctor;
use App\Models\PharmacyGroup;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyPacking;
use App\Models\PharmacyPotency;
use App\Models\PharmacyResponsible;
use App\Services\Pharmacy\WkhtmlToPdf;
use App\Support\Exports\SalesReportXlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    use ParsesReportFilterInput;

    public function __construct(
        private readonly WkhtmlToPdf $wkhtmlToPdf,
    ) {}

    /**
     * @var list<string>
     */
    private const STATES = [
        'Andaman & Nicobar Islands-35',
        'Andhra Pradesh (New)-37',
        'Andhra Pradesh (Old)-28',
        'Arunachal Pradesh-12',
        'Assam-18',
        'Bihar-10',
        'Chandigarh-04',
        'Chhattisgarh-22',
        'Delhi-07',
        'Goa-30',
        'Gujarat-24',
        'Haryana-06',
        'Himachal Pradesh-02',
        'Jammu & Kashmir-01',
        'Jharkhand-20',
        'Karnataka-29',
        'Kerala-32',
        'Madhya Pradesh-23',
        'Maharashtra-27',
        'Manipur-14',
        'Meghalaya-17',
        'Mizoram-15',
        'Nagaland-13',
        'Odisha-21',
        'Puducherry-34',
        'Punjab-03',
        'Rajasthan-08',
        'Sikkim-11',
        'Tamil Nadu-33',
        'Telengana-36',
        'Tripura-16',
        'Uttar Pradesh-09',
        'Uttarakhand-05',
        'West Bengal-19',
    ];

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $run = $request->boolean('get_sales');
        $rows = $run ? $this->filteredRows($filters) : collect();

        return view('pharmacy.reports.sales', [
            'filters' => $filters,
            'rows' => $rows,
            'run' => $run,
            'states' => self::STATES,
            ...$this->masterOptions(),
        ]);
    }

    public function excel(Request $request): Response
    {
        $filters = $this->validatedFilters($request);
        $rows = $this->filteredRows($filters);
        $filename = 'Sales_Report_'.now()->format('Y-m-d').'.xlsx';
        $binary = (new SalesReportXlsxWriter)->build($rows, $this->dateRangeLabel($filters));

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function pdf(Request $request): View|Response
    {
        $filters = $this->validatedFilters($request);
        $viewData = [
            'filters' => $filters,
            'rows' => $this->filteredRows($filters),
            'dateRangeLabel' => $this->dateRangeLabel($filters),
        ];

        if ($request->boolean('html') || $request->boolean('noprint')) {
            return view('pharmacy.reports.sales-print', [...$viewData, 'pdfMode' => false]);
        }

        try {
            $pdf = $this->wkhtmlToPdf->fromHtml(
                view('pharmacy.reports.sales-print', [...$viewData, 'pdfMode' => true])->render(),
                [
                    'page_size' => 'A4',
                    'orientation' => 'Landscape',
                    'margin_top' => '10mm',
                    'margin_bottom' => '10mm',
                    'margin_left' => '8mm',
                    'margin_right' => '8mm',
                    'smart_shrinking' => true,
                    'viewport_size' => '1123x794',
                ],
            );
        } catch (RuntimeException $e) {
            report($e);

            return view('pharmacy.reports.sales-print', [...$viewData, 'pdfMode' => false]);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Sales Report.pdf"',
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $rows = $this->filteredRows($filters);
        $filename = 'Sales_Report_'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows, $filters): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['TRAVANCORE HOMEO MEDICALS']);
            fputcsv($handle, ['SALES REPORT']);
            fputcsv($handle, []);
            if (! empty($filters['date_from'])) {
                fputcsv($handle, ['Date From', Carbon::parse($filters['date_from'])->format('d/m/Y')]);
            }
            if (! empty($filters['date_to'])) {
                fputcsv($handle, ['Date To', Carbon::parse($filters['date_to'])->format('d/m/Y')]);
            }
            fputcsv($handle, []);
            fputcsv($handle, ['Partner', 'Invoice Date', 'Number', 'Qty', 'Balance', 'Total', 'Pay Mode', 'Responsible Person', 'Due Days']);

            $qtyTotal = 0.0;
            $balanceTotal = 0.0;
            $amountTotal = 0.0;
            foreach ($rows as $row) {
                $qtyTotal += (float) $row['qty'];
                $balanceTotal += (float) $row['balance'];
                $amountTotal += (float) $row['total'];
                fputcsv($handle, [
                    $row['partner'],
                    $row['invoice_date'],
                    $row['number'],
                    number_format((float) $row['qty'], 2, '.', ''),
                    number_format((float) $row['balance'], 2, '.', ''),
                    number_format((float) $row['total'], 2, '.', ''),
                    $row['pay_mode'],
                    $row['responsible'],
                    $row['due_days'],
                ]);
            }
            fputcsv($handle, [
                '',
                '',
                'TOTAL',
                number_format($qtyTotal, 2, '.', ''),
                number_format($balanceTotal, 2, '.', ''),
                number_format($amountTotal, 2, '.', ''),
                '',
                '',
                '',
            ]);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function dateRangeLabel(array $filters): string
    {
        $from = filled($filters['date_from'] ?? null) ? Carbon::parse($filters['date_from'])->format('d/m/Y') : '—';
        $to = filled($filters['date_to'] ?? null) ? Carbon::parse($filters['date_to'])->format('d/m/Y') : '—';

        return $from.' To '.$to;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'pharmacy_customer_id' => ['nullable'],
            'responsible_person_id' => ['nullable'],
            'medicine_id' => ['nullable'],
            'date_from' => ['nullable', 'string', 'max:20'],
            'date_to' => ['nullable', 'string', 'max:20'],
            'company_id' => ['nullable'],
            'payment_mode' => ['nullable', 'in:cash,credit,upi,card,cheque'],
            'group_id' => ['nullable'],
            'state_id' => ['nullable', 'string', 'max:80'],
            'potency_id' => ['nullable'],
            'packing_id' => ['nullable'],
            'pharmacy_doctor_id' => ['nullable'],
            'get_sales' => ['nullable'],
            'print' => ['nullable'],
        ]);

        $this->normalizeReportDates($data, ['date_from', 'date_to']);

        if (! empty($data['date_from']) && ! empty($data['date_to']) && $data['date_from'] > $data['date_to']) {
            [$data['date_from'], $data['date_to']] = [$data['date_to'], $data['date_from']];
        }

        return [
            'pharmacy_customer_id' => $this->resolveMasterId($data['pharmacy_customer_id'] ?? null, PharmacyCustomer::class),
            'responsible_person_id' => $this->resolveMasterId($data['responsible_person_id'] ?? null, PharmacyResponsible::class),
            'medicine_id' => $this->resolveMasterId($data['medicine_id'] ?? null, PharmacyMedicine::class),
            'date_from' => $data['date_from'] ?? null,
            'date_to' => $data['date_to'] ?? null,
            'company_id' => $this->resolveMasterId($data['company_id'] ?? null, PharmacyCompany::class),
            'payment_mode' => $data['payment_mode'] ?? null,
            'group_id' => $this->resolveMasterId($data['group_id'] ?? null, PharmacyGroup::class),
            'state_id' => filled($data['state_id'] ?? null) ? (string) $data['state_id'] : null,
            'potency_id' => $this->resolveMasterId($data['potency_id'] ?? null, PharmacyPotency::class),
            'packing_id' => $this->resolveMasterId($data['packing_id'] ?? null, PharmacyPacking::class),
            'pharmacy_doctor_id' => $this->resolveMasterId($data['pharmacy_doctor_id'] ?? null, PharmacyDoctor::class),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    protected function filteredRows(array $filters): Collection
    {
        $hasLineFilters = filled($filters['medicine_id'])
            || filled($filters['company_id'])
            || filled($filters['group_id'])
            || filled($filters['potency_id'])
            || filled($filters['packing_id']);

        $query = CustomerInvoice::query()
            ->with([
                'customer',
                'responsiblePerson',
                'lines' => function ($lines) use ($filters, $hasLineFilters): void {
                    if (! $hasLineFilters) {
                        return;
                    }
                    $lines->when(filled($filters['medicine_id']), fn ($q) => $q->where('medicine_id', $filters['medicine_id']))
                        ->when(filled($filters['company_id']), fn ($q) => $q->where('company_id', $filters['company_id']))
                        ->when(filled($filters['group_id']), fn ($q) => $q->where('group_id', $filters['group_id']))
                        ->when(filled($filters['potency_id']), fn ($q) => $q->where('potency_id', $filters['potency_id']))
                        ->when(filled($filters['packing_id']), fn ($q) => $q->where('packing_id', $filters['packing_id']));
                },
            ])
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->whereNotIn('state', ['cancelled', 'draft'])
            ->when(filled($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
            ->when(filled($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']))
            ->when(filled($filters['pharmacy_customer_id']), fn ($q) => $q->where('pharmacy_customer_id', $filters['pharmacy_customer_id']))
            ->when(filled($filters['responsible_person_id']), fn ($q) => $q->where('responsible_person_id', $filters['responsible_person_id']))
            ->when(filled($filters['payment_mode']), fn ($q) => $q->where('payment_mode', $filters['payment_mode']))
            ->when(filled($filters['pharmacy_doctor_id']), fn ($q) => $q->where('pharmacy_doctor_id', $filters['pharmacy_doctor_id']))
            ->when($hasLineFilters, function ($q) use ($filters): void {
                $q->whereHas('lines', function ($lines) use ($filters): void {
                    $lines->when(filled($filters['medicine_id']), fn ($inner) => $inner->where('medicine_id', $filters['medicine_id']))
                        ->when(filled($filters['company_id']), fn ($inner) => $inner->where('company_id', $filters['company_id']))
                        ->when(filled($filters['group_id']), fn ($inner) => $inner->where('group_id', $filters['group_id']))
                        ->when(filled($filters['potency_id']), fn ($inner) => $inner->where('potency_id', $filters['potency_id']))
                        ->when(filled($filters['packing_id']), fn ($inner) => $inner->where('packing_id', $filters['packing_id']));
                });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id');

        return $query->limit(500)->get()->map(function (CustomerInvoice $invoice) {
            $qty = (float) $invoice->lines->sum('qty');

            return [
                'id' => $invoice->id,
                'partner' => $invoice->customer?->name ?: 'Walk-in',
                'invoice_date' => optional($invoice->invoice_date)->format('d/m/Y') ?: '—',
                'number' => $invoice->displayNumber(),
                'qty' => $qty,
                'balance' => (float) ($invoice->balance ?? 0),
                'total' => (float) ($invoice->total ?? 0),
                'pay_mode' => $this->payModeStatus($invoice),
                'responsible' => $invoice->responsiblePerson?->name ?: '—',
                'due_days' => $this->dueDays($invoice),
                'url' => route('customer-invoices.edit', $invoice),
            ];
        })->values();
    }

    protected function payModeStatus(CustomerInvoice $invoice): string
    {
        $state = strtolower((string) $invoice->state);
        if ($state === 'draft') {
            return 'Draft';
        }
        if ($state === 'cancelled') {
            return 'Cancelled';
        }
        if (in_array((string) $invoice->payment_state, ['paid', 'in_payment'], true)) {
            return 'Paid';
        }

        return 'Open';
    }

    protected function dueDays(CustomerInvoice $invoice): string
    {
        if ((string) $invoice->payment_mode === 'cash') {
            return 'N/A on Cash Payment';
        }

        $days = (int) ($invoice->customer?->credit_limit_days ?? 0);
        if ($days > 0) {
            return $days.' Days';
        }

        return '0 Days';
    }

    /**
     * @return array<string, mixed>
     */
    protected function masterOptions(): array
    {
        return [
            'customers' => PharmacyCustomer::query()->orderBy('name')->limit(500)->get(['id', 'name']),
            'responsibles' => PharmacyResponsible::query()->orderBy('name')->get(['id', 'name']),
            'medicines' => PharmacyMedicine::query()->orderBy('name')->limit(500)->get(['id', 'name']),
            'companies' => PharmacyCompany::query()->orderBy('name')->get(['id', 'name']),
            'groups' => PharmacyGroup::query()->orderBy('name')->get(['id', 'name']),
            'potencies' => PharmacyPotency::query()->orderBy('name')->get(['id', 'name']),
            'packings' => PharmacyPacking::query()->orderBy('name')->get(['id', 'name']),
            'doctors' => PharmacyDoctor::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
