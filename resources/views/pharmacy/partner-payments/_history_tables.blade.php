@php
    $customer = $customer ?? null;
    $receipts = $receipts ?? collect();
    $lineHistory = $lineHistory ?? collect();
    $totalAmount = (float) ($totalAmount ?? 0);
    $balanceAmount = (float) ($balanceAmount ?? 0);
    $customerLabel = $customer
        ? trim(($customer->name ?? '—').($customer->place ? ', '.$customer->place : ''))
        : '—';
@endphp
<div class="invoice-payment-history" id="invoice-payment-history">
    <div class="cpay-invoices list-panel">
        <div class="cpay-tab">Previous Receipt History</div>
        <div class="table-scroll">
            <table class="pro-table cpay-table">
                <thead>
                <tr>
                    <th>Receipt No</th>
                    <th>Date</th>
                    <th>Responsible Person</th>
                    <th>Customer</th>
                    <th>Payment Method</th>
                    <th class="num">Total Amount</th>
                    <th class="num">Payment Amount</th>
                    <th class="num">Balance Amount</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($receipts as $receipt)
                    @php
                        $lineTotal = (float) $receipt->lines->sum('total');
                        $receiptTotal = $lineTotal > 0 ? $lineTotal : (float) $receipt->received_amount;
                        $selectedLines = $receipt->lines->where('selected', true);
                        $receiptBalance = $selectedLines->isNotEmpty()
                            ? (float) $selectedLines->sum('balance_after')
                            : max(0, $receiptTotal - (float) $receipt->received_amount);
                        $status = strtolower((string) ($receipt->state ?? 'draft'));
                    @endphp
                    <tr>
                        <td class="cell-strong">
                            <a href="{{ route('partner-payments.show', $receipt) }}">{{ $receipt->name ?? '#'.$receipt->id }}</a>
                        </td>
                        <td>{{ optional($receipt->date)->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $receipt->responsiblePerson?->name ?? '—' }}</td>
                        <td>{{ $customerLabel }}</td>
                        <td>{{ ucfirst((string) $receipt->payment_mode) }}</td>
                        <td class="num">{{ number_format($receiptTotal, 2) }}</td>
                        <td class="num">{{ number_format((float) $receipt->received_amount, 2) }}</td>
                        <td class="num">{{ number_format($receiptBalance, 2) }}</td>
                        <td><span class="badge badge-{{ $status }}">{{ $status }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty-row">
                            {{ $customer ? 'No previous receipts for this customer.' : 'Select a customer to view payment history.' }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="cpay-invoices list-panel" style="margin-top: 1rem;">
        <div class="cpay-tab">Invoice Line Payment History</div>
        <div class="table-scroll">
            <table class="pro-table cpay-table">
                <thead>
                <tr>
                    <th>Receipt No</th>
                    <th>Invoice No</th>
                    <th>Invoice Date</th>
                    <th class="num">Invoice Total</th>
                    <th class="num">Amount Paid</th>
                    <th class="num">Balance Due</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($lineHistory as $line)
                    @php
                        $histInvoice = $line->invoice;
                        $invoiceStatus = $histInvoice?->payment_state
                            ?: ($line->balance_after <= 0 ? 'paid' : ($line->amount_to_pay > 0 ? 'partially_paid' : 'not_paid'));
                        $statusLabel = str_replace('_', ' ', ucwords(str_replace('_', ' ', (string) $invoiceStatus)));
                    @endphp
                    <tr>
                        <td class="cell-strong">
                            @if ($line->payment)
                                <a href="{{ route('partner-payments.show', $line->payment) }}">{{ $line->payment->name ?? '#'.$line->partner_payment_id }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $line->invoice_number ?: ($histInvoice?->displayNumber() ?? '—') }}</td>
                        <td>{{ optional($histInvoice?->invoice_date)->format('d/m/Y') ?? '—' }}</td>
                        <td class="num">{{ number_format((float) $line->total, 2) }}</td>
                        <td class="num">{{ number_format((float) $line->amount_to_pay, 2) }}</td>
                        <td class="num">{{ number_format((float) $line->balance_after, 2) }}</td>
                        <td>
                            <span class="badge badge-{{ str_replace(' ', '-', strtolower((string) $invoiceStatus)) }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-row">
                            {{ $customer ? 'No invoice payment lines for this customer.' : 'Select a customer to view payment history.' }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <aside class="cpay-footer-summary">
        <div><span>Total Amount</span><strong>₹ {{ number_format($totalAmount, 2) }}</strong></div>
        <div><span>Balance Amount</span><strong>₹ {{ number_format($balanceAmount, 2) }}</strong></div>
    </aside>
</div>
