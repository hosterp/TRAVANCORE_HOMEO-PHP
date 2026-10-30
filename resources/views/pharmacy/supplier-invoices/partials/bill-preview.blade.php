@php
    $invoiceState = strtolower((string) ($invoice->state ?? 'draft'));
    $statusLabel = match ($invoiceState) {
        'paid' => 'Paid',
        'posted' => 'Paid',
        'cancelled' => 'Cancelled',
        default => 'Draft',
    };
@endphp
<div class="si-bill-preview cash-credit-invoice">
    <div class="cci-topbar si-bill-preview-topbar">
        <div class="cci-status">
            <span class="cci-status-pill {{ $invoiceState === 'draft' ? 'is-active' : '' }}">Draft</span>
            <span class="cci-status-pill {{ in_array($invoiceState, ['posted', 'paid'], true) ? 'is-active' : '' }}">Paid</span>
            <span class="cci-status-pill {{ $invoiceState === 'cancelled' ? 'is-active' : '' }}">Cancelled</span>
        </div>
        <div class="cci-title-block">
            <div class="cci-title">SUPPLIER INVOICE</div>
            <div class="cci-meta-chips">
                <span class="cci-chip">{{ $invoice->displayNumber() }}</span>
                <span class="cci-chip">{{ $statusLabel }}</span>
            </div>
        </div>
    </div>

    <div class="si-bill-preview-header">
        <div>
            <div class="si-bill-preview-label">Supplier</div>
            <div class="si-bill-preview-value">{{ $invoice->supplier?->name ?: '—' }}</div>
        </div>
        <div>
            <div class="si-bill-preview-label">Invoice No</div>
            <div class="si-bill-preview-value">{{ $invoice->supplier_invoice_no ?: '—' }}</div>
        </div>
        <div>
            <div class="si-bill-preview-label">PO Number</div>
            <div class="si-bill-preview-value">{{ $invoice->po_number ?: '—' }}</div>
        </div>
        <div>
            <div class="si-bill-preview-label">Inv Date</div>
            <div class="si-bill-preview-value">{{ optional($invoice->invoice_date)->format('d/m/Y') ?: '—' }}</div>
        </div>
        <div>
            <div class="si-bill-preview-label">Delivery Date</div>
            <div class="si-bill-preview-value">{{ optional($invoice->delivery_date)->format('d/m/Y') ?: '—' }}</div>
        </div>
        <div>
            <div class="si-bill-preview-label">Inv Amount</div>
            <div class="si-bill-preview-value">{{ number_format((float) ($invoice->invoice_amount ?? $invoice->total ?? 0), 2) }}</div>
        </div>
        <div class="si-bill-preview-span-2">
            <div class="si-bill-preview-label">Address</div>
            <div class="si-bill-preview-value">{{ $invoice->address ?: '—' }}</div>
        </div>
        <div class="si-bill-preview-span-2">
            <div class="si-bill-preview-label">Remarks</div>
            <div class="si-bill-preview-value">{{ $invoice->remarks ?: '—' }}</div>
        </div>
    </div>

    <div class="table-scroll si-bill-preview-lines">
        <table class="pro-table invoice-lines-table">
            <thead>
            <tr>
                <th>Product</th>
                <th>Potency</th>
                <th>Company</th>
                <th>Batch</th>
                <th>Pack</th>
                <th>Group</th>
                <th>HSN</th>
                <th>Mfd</th>
                <th>Exp</th>
                <th class="num">MRP</th>
                <th class="num">Ord</th>
                <th class="num">Rec</th>
                <th class="num">Free</th>
                <th class="num">Dis%</th>
                <th class="num">U Price</th>
                <th class="num">Tax</th>
                <th class="num">Total</th>
                <th>Rack</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($invoice->lines as $line)
                <tr>
                    <td class="cell-strong">{{ $line->medicine?->name ?: '—' }}</td>
                    <td>{{ $line->potency?->name ?: '—' }}</td>
                    <td>{{ $line->company?->name ?: '—' }}</td>
                    <td>{{ $line->batch ?: '—' }}</td>
                    <td>{{ $line->packing?->name ?: '—' }}</td>
                    <td>{{ $line->group?->name ?: '—' }}</td>
                    <td>{{ $line->hsn ?: '—' }}</td>
                    <td>{{ $line->mfd ?: '—' }}</td>
                    <td>{{ optional($line->exp)->format('m/Y') ?: '—' }}</td>
                    <td class="num">{{ number_format((float) ($line->mrp ?? 0), 2) }}</td>
                    <td class="num">{{ number_format((float) ($line->ordered_qty ?? 0), 2) }}</td>
                    <td class="num">{{ number_format((float) ($line->received_qty ?? $line->qty ?? 0), 2) }}</td>
                    <td class="num">{{ number_format((float) ($line->free_qty ?? 0), 2) }}</td>
                    <td class="num">{{ number_format((float) ($line->discount_percent ?? 0), 2) }}</td>
                    <td class="num">{{ number_format((float) ($line->u_price ?? 0), 2) }}</td>
                    <td class="num">{{ number_format((float) ($line->tax_percent ?? 0), 2) }}</td>
                    <td class="num cell-strong">{{ number_format((float) ($line->grand_total ?? 0), 2) }}</td>
                    <td>{{ $line->rack?->name ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="18" class="empty-row">No line items.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="si-bill-preview-footer">
        <div>
            <div class="si-bill-preview-label">Bill Discount</div>
            <div class="si-bill-preview-value">{{ number_format((float) ($invoice->bill_discount ?? 0), 2) }}</div>
            <div class="si-bill-preview-label" style="margin-top:0.65rem">Validated By</div>
            <div class="si-bill-preview-value">{{ $invoice->validated_by ?: '—' }}</div>
        </div>
        <table class="cci-summary-table">
            <tr>
                <td class="cci-summary-label">Subtotal</td>
                <td class="num">{{ number_format((float) ($invoice->subtotal ?? 0), 2) }}</td>
            </tr>
            <tr>
                <td class="cci-summary-label">Discount Total</td>
                <td class="num">{{ number_format((float) ($invoice->discount_total ?? 0), 2) }}</td>
            </tr>
            <tr>
                <td class="cci-summary-label">Tax</td>
                <td class="num">{{ number_format((float) ($invoice->tax ?? 0), 2) }}</td>
            </tr>
            <tr>
                <td class="cci-summary-label">Total</td>
                <td class="num">{{ number_format((float) ($invoice->total ?? 0), 2) }}</td>
            </tr>
            <tr>
                <td class="cci-summary-label">Balance</td>
                <td class="num">{{ number_format((float) ($invoice->balance ?? $invoice->total ?? 0), 2) }}</td>
            </tr>
        </table>
    </div>
</div>
