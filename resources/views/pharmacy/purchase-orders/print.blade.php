<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $purchaseOrder->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; margin: 24px; }
        h1 { color: #dc2626; font-size: 20px; margin: 0 0 12px; }
        .meta { margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #93c5fd; }
        .num { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <p class="no-print"><button type="button" onclick="window.print()">Print</button></p>
    <h1>Purchase Order / {{ $purchaseOrder->name }}</h1>
    <div class="meta">
        <div>Supplier: {{ $purchaseOrder->supplier?->name ?: '—' }}</div>
        <div>Status: {{ ucfirst($purchaseOrder->state) }}</div>
    </div>
    <table>
        <thead>
        <tr>
            <th>Medicine</th>
            <th>Potency</th>
            <th>Packing</th>
            <th>Company</th>
            <th>Group</th>
            <th>Rack</th>
            <th class="num">New Order</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($purchaseOrder->lines as $line)
            <tr>
                <td>{{ $line->medicine?->name ?: '—' }}</td>
                <td>{{ $line->potency?->name ?: '—' }}</td>
                <td>{{ $line->packing?->name ?: '—' }}</td>
                <td>{{ $line->company?->name ?: '—' }}</td>
                <td>{{ $line->group?->name ?: '—' }}</td>
                <td>{{ $line->rack?->name ?: '—' }}</td>
                <td class="num">{{ number_format((float) $line->qty, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="7">No lines</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
