<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Print {{ $invoice->displayNumber() }}</title>
    <style>
        body { font-family: Georgia, 'Times New Roman', serif; margin: 1.5rem; color: #111; }
        h1 { margin: 0 0 0.25rem; font-size: 1.4rem; }
        .meta { margin: 0 0 1rem; font-size: 0.95rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 0.75rem; }
        th, td { border: 1px solid #333; padding: 0.35rem 0.5rem; text-align: left; font-size: 0.9rem; }
        th { background: #f3f4f6; }
        tfoot th { text-align: right; }
        .no-print { margin-bottom: 1rem; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0.5rem; }
        }
    </style>
</head>
<body>
<button class="no-print" type="button" onclick="window.print()">Print</button>
<h1>Athurasramam Homeo</h1>
<p class="meta">
    <strong>{{ $invoice->displayNumber() }}</strong>
    — {{ optional($invoice->invoice_date)->format('d/m/Y') }}
    · {{ strtoupper((string) $invoice->payment_mode) }}
    · {{ strtoupper((string) $invoice->gst_type) }}
</p>
<p class="meta">
    Customer: {{ $invoice->customer?->name ?? 'Walk-in' }}
    | Phone: {{ $invoice->phone_no ?: '—' }}
    | Doctor: {{ $invoice->doctor?->name ?: '—' }}
</p>
<table>
    <thead>
    <tr>
        <th>Item</th>
        <th>Batch</th>
        <th>Qty</th>
        <th>MRP</th>
        <th>Tax</th>
        <th>Total</th>
    </tr>
    </thead>
    <tbody>
    @forelse ($invoice->lines as $line)
        <tr>
            <td>{{ $line->medicine?->name }}</td>
            <td>{{ $line->batch }}</td>
            <td>{{ number_format((float) $line->qty, 2) }}</td>
            <td>{{ number_format((float) $line->mrp, 2) }}</td>
            <td>{{ number_format((float) $line->tax_amt, 2) }}</td>
            <td>{{ number_format((float) $line->total, 2) }}</td>
        </tr>
    @empty
        <tr><td colspan="6">No lines</td></tr>
    @endforelse
    </tbody>
    <tfoot>
    <tr><th colspan="5">Tax Total</th><th>{{ number_format((float) $invoice->tax_total, 2) }}</th></tr>
    <tr><th colspan="5">Grand Total</th><th>{{ number_format((float) $invoice->total, 2) }}</th></tr>
    </tfoot>
</table>
<script>
window.addEventListener('load', function () {
    window.print();
});
</script>
</body>
</html>
