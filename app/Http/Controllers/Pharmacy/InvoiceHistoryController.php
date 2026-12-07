<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\CustomerInvoice;
use App\Models\FiscalYear;
use App\Models\PharmacyCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceHistoryController extends Controller
{
    /**
     * Step 1 — Odoo wizard: Customer Invoice History.
     */
    public function index(Request $request): View
    {
        return view('pharmacy.invoice-history.wizard', [
            'filters' => $this->filtersFromRequest($request),
            'customers' => PharmacyCustomer::query()->orderBy('name')->get(['id', 'name']),
            'fiscalYears' => FiscalYear::query()->orderByDesc('date_start')->get(['id', 'name', 'code', 'date_start', 'date_end']),
        ]);
    }

    /**
     * Step 2 — Open from wizard:
     * - Invoice No → open that invoice form
     * - Filters → invoice history list (dashboard table)
     */
    public function open(Request $request): View|RedirectResponse
    {
        $filters = $this->filtersFromRequest($request);
        $invoiceNo = trim((string) ($filters['invoice_no'] ?? ''));

        if ($invoiceNo !== '') {
            $invoice = CustomerInvoice::query()
                ->where('is_credit_note', false)
                ->where('is_debit_note', false)
                ->where(function ($q) use ($invoiceNo) {
                    $q->where('invoice_number', $invoiceNo)
                        ->orWhere('sequence_name', $invoiceNo)
                        ->orWhere('invoice_number', 'like', '%'.$invoiceNo.'%');
                })
                ->orderByDesc('id')
                ->first();

            if (! $invoice) {
                return redirect()
                    ->route('invoice-history.index')
                    ->withInput($request->all())
                    ->withErrors(['invoice_no' => 'No invoice found for that number.']);
            }

            return redirect()->to($this->editUrlFor($invoice));
        }

        if (
            empty($filters['pharmacy_customer_id'])
            && empty($filters['fiscal_year_id'])
            && empty($filters['date_from'])
            && empty($filters['date_to'])
        ) {
            return redirect()
                ->route('invoice-history.index')
                ->withInput($request->all())
                ->withErrors(['open' => 'Select a customer, financial year, date range, or type an invoice number.']);
        }

        return redirect()->route('invoice-history.list', array_filter(
            [
                'pharmacy_customer_id' => $filters['pharmacy_customer_id'],
                'fiscal_year_id' => $filters['fiscal_year_id'],
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
            ],
            fn ($value) => $value !== null && $value !== ''
        ));
    }

    /**
     * Invoice history dashboard list (after wizard Open / Refresh).
     */
    public function list(Request $request): View
    {
        $filters = $this->filtersFromRequest($request);
        $query = $this->filteredQuery($filters);

        $invoices = $query
            ->with(['customer:id,name', 'responsiblePerson:id,name'])
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('pharmacy.invoice-history.list', [
            'filters' => $filters,
            'customers' => PharmacyCustomer::query()->orderBy('name')->get(['id', 'name']),
            'fiscalYears' => FiscalYear::query()->orderByDesc('date_start')->get(['id', 'name', 'code', 'date_start', 'date_end']),
            'invoices' => $invoices,
        ]);
    }

    /**
     * @return array{
     *     pharmacy_customer_id: string|null,
     *     fiscal_year_id: string|null,
     *     date_from: string|null,
     *     date_to: string|null,
     *     invoice_no: string|null
     * }
     */
    private function filtersFromRequest(Request $request): array
    {
        $data = $request->validate([
            'pharmacy_customer_id' => ['nullable', 'integer', 'exists:pharmacy_customers,id'],
            'fiscal_year_id' => ['nullable', 'integer', 'exists:fiscal_years,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'invoice_no' => ['nullable', 'string', 'max:64'],
        ]);

        return [
            'pharmacy_customer_id' => $data['pharmacy_customer_id'] ?? null,
            'fiscal_year_id' => $data['fiscal_year_id'] ?? null,
            'date_from' => $data['date_from'] ?? null,
            'date_to' => $data['date_to'] ?? null,
            'invoice_no' => isset($data['invoice_no']) ? trim((string) $data['invoice_no']) : null,
        ];
    }

    /**
     * @param  array{
     *     pharmacy_customer_id: string|null,
     *     fiscal_year_id: string|null,
     *     date_from: string|null,
     *     date_to: string|null,
     *     invoice_no?: string|null
     * }  $filters
     */
    private function filteredQuery(array $filters)
    {
        $query = CustomerInvoice::query()
            ->where('is_credit_note', false)
            ->where('is_debit_note', false);

        if (! empty($filters['pharmacy_customer_id'])) {
            $query->where('pharmacy_customer_id', (int) $filters['pharmacy_customer_id']);
        }

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if (! empty($filters['fiscal_year_id']) && ! $dateFrom && ! $dateTo) {
            $fy = FiscalYear::query()->find((int) $filters['fiscal_year_id']);
            if ($fy) {
                $dateFrom = $fy->date_start?->toDateString();
                $dateTo = $fy->date_end?->toDateString();
            }
        }

        if ($dateFrom) {
            $query->whereDate('invoice_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('invoice_date', '<=', $dateTo);
        }

        return $query;
    }

    private function editUrlFor(CustomerInvoice $invoice): string
    {
        // A customer/B2B bill moved to holding keeps its own read-only record;
        // only the holding bill itself opens on the holding form.
        $isFrozenSourceBill = $invoice->state === 'moved_to_holding' && ! $invoice->holding_is_open;
        if ($invoice->is_holding_invoice && ! $isFrozenSourceBill) {
            return route('holding-invoices.edit', $invoice);
        }
        if ($invoice->is_packing_invoice) {
            return route('packing-slips.edit', $invoice);
        }
        if ($invoice->is_quotation_invoice) {
            return route('quotations.edit', $invoice);
        }

        return route('customer-invoices.edit', $invoice);
    }
}
