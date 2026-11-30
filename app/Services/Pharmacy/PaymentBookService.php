<?php

namespace App\Services\Pharmacy;

use App\Models\CustomerInvoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Port of Odoo customer.payment.book + get_payment_book_api().
 */
class PaymentBookService
{
    public function getPaymentBook(array $filters = []): array
    {
        $today = now()->toDateString();
        $dateFrom = $filters['date_from'] ?? $today;
        $dateTo = $filters['date_to'] ?? $today;
        $customerType = $filters['customer_type'] ?? 'all';

        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            throw new InvalidArgumentException('From Date cannot be greater than To Date.');
        }

        $query = $this->applyFilters(CustomerInvoice::query(), $filters, $dateFrom, $dateTo, $customerType);
        $invoices = (clone $query)->orderByDesc('invoice_date')->orderByDesc('id')->get();

        $homeCount = CustomerInvoice::query()
            ->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            ->where('is_credit_note', false)
            ->where('is_debit_note', false)
            ->count();

        $invoiceList = $invoices->map(fn (CustomerInvoice $inv) => $this->serializeRow($inv))->values()->all();
        $totalBalance = $invoices->sum('balance');
        $totalAmount = $invoices->sum('total');

        $data = [
            'card_name' => 'Payment Book',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'customer_type' => $customerType,
            'payment_mode' => $filters['payment_mode'] ?? null,
            'status' => $filters['status'] ?? null,
            'home_count' => $homeCount,
            'count' => count($invoiceList),
            'total_count' => (clone $query)->count(),
            'total_balance' => (float) $totalBalance,
            'total_amount' => (float) $totalAmount,
            'invoices' => $invoiceList,
            'limit' => 0,
            'offset' => 0,
        ];

        $section = strtolower(trim($filters['section'] ?? 'all'));
        if ($section === 'summary') {
            return [
                'card_name' => $data['card_name'],
                'date_from' => $data['date_from'],
                'date_to' => $data['date_to'],
                'home_count' => $data['home_count'],
                'total_count' => $data['total_count'],
                'total_balance' => $data['total_balance'],
                'total_amount' => $data['total_amount'],
            ];
        }
        if ($section === 'list') {
            return [
                'date_from' => $data['date_from'],
                'date_to' => $data['date_to'],
                'invoices' => $data['invoices'],
                'count' => $data['count'],
                'total_count' => $data['total_count'],
                'total_balance' => $data['total_balance'],
                'total_amount' => $data['total_amount'],
                'limit' => 0,
                'offset' => 0,
            ];
        }

        return $data;
    }

    private function applyFilters(
        Builder $query,
        array $filters,
        string $dateFrom,
        string $dateTo,
        string $customerType,
    ): Builder {
        $query->where('is_holding_invoice', false)
            ->where('is_packing_invoice', false)
            ->where('is_quotation_invoice', false)
            // Notes are not bills: keep them out of the payment book.
            ->where('is_credit_note', false)
            ->where('is_debit_note', false);

        if ($dateFrom) {
            $query->whereDate('invoice_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('invoice_date', '<=', $dateTo);
        }
        if (! empty($filters['pharmacy_customer_id'])) {
            $query->where('pharmacy_customer_id', (int) $filters['pharmacy_customer_id']);
        }
        if (! empty($filters['payment_mode'])) {
            $query->where('payment_mode', $filters['payment_mode']);
        }
        if ($customerType === 'normal') {
            $query->where('is_credit_customer', false);
        } elseif ($customerType === 'credit') {
            $query->where('is_credit_customer', true);
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'draft') {
                $query->where(function (Builder $q) {
                    $q->where(function (Builder $inner) {
                        $inner->whereNull('payment_state')->orWhere('payment_state', '');
                    })->where(function (Builder $inner) {
                        $inner->where('state', 'draft')->orWhere('status', 'draft');
                    });
                });
            } elseif ($status === 'paid') {
                $query->where(function (Builder $q) {
                    $q->where('payment_state', 'paid')
                        ->orWhere('state', 'paid')
                        ->orWhere('status', 'paid');
                });
            } elseif ($status === 'cancelled') {
                $query->where(function (Builder $q) {
                    $q->where('payment_state', 'cancelled')
                        ->orWhere('state', 'cancelled')
                        ->orWhere('status', 'cancelled');
                });
            } elseif ($status === 'partial' || $status === 'partially_paid') {
                $query->where(function (Builder $q) {
                    $q->whereIn('payment_state', ['partial', 'partially_paid'])
                        ->orWhere(function (Builder $inner) {
                            $inner->whereIn('state', ['partial', 'partially_paid'])
                                ->orWhereIn('status', ['partial', 'partially_paid']);
                        });
                })->where(function (Builder $q) {
                    $q->whereNull('payment_state')
                        ->orWhereNotIn('payment_state', ['not_paid', 'unpaid', 'paid', 'cancelled']);
                });
            } elseif ($status === 'not_paid' || $status === 'unpaid') {
                $query->where(function (Builder $q) {
                    $q->whereIn('payment_state', ['not_paid', 'unpaid'])
                        ->orWhere(function (Builder $inner) {
                            $inner->whereIn('state', ['posted', 'open'])
                                ->where(function (Builder $sub) {
                                    $sub->whereNull('payment_state')
                                        ->orWhereNotIn('payment_state', ['paid', 'cancelled', 'partial', 'partially_paid']);
                                });
                        });
                });
            } else {
                $query->where(function (Builder $q) use ($status) {
                    $q->where('payment_state', $status)
                        ->orWhere('state', $status)
                        ->orWhere('status', $status);
                });
            }
        }

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('invoice_number', 'like', $like)
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like));
            });
        }

        return $query;
    }

    private function serializeRow(CustomerInvoice $invoice): array
    {
        // Cash Book ordering timestamp: stored in UTC, rendered in Asia/Kolkata.
        $created = $invoice->created_at
            ? Carbon::parse($invoice->created_at)->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s')
            : null;
        $createdDisplay = $invoice->created_at
            ? Carbon::parse($invoice->created_at)->setTimezone('Asia/Kolkata')->format('d/m/Y H:i:s')
            : null;

        return [
            'id' => $invoice->id,
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'customer_id' => $invoice->pharmacy_customer_id,
            'customer_name' => $invoice->customer?->name,
            'invoice_date' => $invoice->invoice_date?->toDateString(),
            'create_date' => $created,
            'created_at' => $created,
            'create_datetime' => $created,
            'create_date_display' => $createdDisplay,
            'balance' => (float) $invoice->balance,
            'total' => (float) $invoice->total,
            'payment_mode' => $invoice->payment_mode,
            'status' => $invoice->status,
            'state' => $invoice->state,
            'payment_state' => $invoice->payment_state,
            'is_credit_customer' => (bool) $invoice->is_credit_customer,
        ];
    }
}
