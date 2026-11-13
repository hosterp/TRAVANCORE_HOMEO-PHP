<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Print {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif; font-weight: 400; margin: 2rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { border: 1px solid #333; padding: 0.35rem 0.5rem; text-align: left; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<button class="no-print" onclick="window.print()">Print</button>
<h1>HOMEO Pharmacy</h1>
<p>{{ $invoice->invoice_number }} — {{ $invoice->invoice_date?->toDateString() }}</p>
<p>Customer: {{ $invoice->customer?->name }} | GST: {{ strtoupper($invoice->gst_type) }}</p>
<table>
    <thead><tr><th>Item</th><th>Batch</th><th>Qty</th><th>MRP</th><th>Tax</th><th>Total</th></tr></thead>
    <tbody>
    @foreach ($invoice->lines as $line)
        <tr>
            <td>{{ $line->medicine?->name }}</td>
            <td>{{ $line->batch }}</td>
            <td>{{ number_format($line->qty, 2) }}</td>
            <td>{{ number_format($line->mrp, 2) }}</td>
            <td>{{ number_format($line->tax_amt, 2) }}</td>
            <td>{{ number_format($line->total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
    <tr><th colspan="5">Grand Total</th><th>{{ number_format($invoice->total, 2) }}</th></tr>
    </tfoot>
</table>
</body>
</html>
