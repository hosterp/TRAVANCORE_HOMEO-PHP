<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Enquiry Order - {{ $enquiry->customer?->name ?: $enquiry->displayNumber() }}</title>
    <style>
        body { font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif; font-weight: 400; color: #111; margin: 1.5rem; }
        .company-title { text-align: center; font-size: 1.15rem; font-weight: 700; margin-bottom: 0.25rem; }
        .order-title { text-align: center; font-size: 1rem; font-weight: 700; margin-bottom: 1rem; }
        .customer-line { margin-bottom: 0.35rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { border: 1px solid #333; padding: 0.4rem 0.5rem; text-align: left; }
        th { background: #eee; }
        .num { text-align: right; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <p class="no-print"><button type="button" onclick="window.print()">Print</button></p>
    <div class="company-title">TRAVANCORE HOMEO MEDICALS</div>
    <div class="order-title">ORDER {{ optional($enquiry->enquiry_date)->format('d-m-Y') }}</div>
    <div class="customer-line"><strong>Customer:</strong> {{ $enquiry->customer?->name ?: '—' }}</div>
    <div class="customer-line"><strong>Phone:</strong> {{ $enquiry->phone_number ?: '—' }}</div>
    <div class="customer-line"><strong>Address:</strong> {{ $enquiry->address ?: '—' }}</div>

    <table>
        <thead>
        <tr>
            <th>Medicine</th>
            <th>Group</th>
            <th>Potency</th>
            <th>Packing</th>
            <th class="num">Quantity</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($enquiry->lines as $line)
            <tr>
                <td>{{ $line->medicine?->name ?: '—' }}</td>
                <td>{{ $line->group?->name ?: '—' }}</td>
                <td>{{ $line->potency?->name ?: '—' }}</td>
                <td>{{ $line->packing?->name ?: '—' }}</td>
                <td class="num">{{ number_format((float) $line->quantity, 2, '.', '') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5">No lines.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
