<?php

namespace App\Http\Controllers;

use App\Models\CustomerInvoice;
use App\Models\PartnerPayment;
use App\Models\PharmacyCustomer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function expenseBook(): View
    {
        return $this->placeholder('Expense Book', 'Record and review pharmacy expenses.');
    }

    public function expenseTypes(): View
    {
        return $this->placeholder('Expense Types', 'Configure expense type masters.');
    }

    public function customerInvoices(): View
    {
        return $this->placeholder('Customer Invoice Report', 'Detailed customer invoice listing and totals.');
    }

    public function supplierInvoices(): View
    {
        return $this->placeholder('Supplier Invoice Report', 'Detailed supplier bill listing and totals.');
    }

    public function customerPendingInvoices(): RedirectResponse
    {
        return redirect()->route('unpaid-dues.index');
    }

    public function purchase(): View
    {
        return $this->placeholder('Purchase Report', 'Purchase order and supplier purchase summary.');
    }

    protected function placeholder(string $title, string $subtitle): View
    {
        return view('pharmacy.invoices.placeholder', [
            'title' => $title,
            'subtitle' => $subtitle,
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
}
