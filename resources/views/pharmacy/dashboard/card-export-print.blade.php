@php
    $pdfMode = $pdfMode ?? false;
    $autoPrint = $autoPrint ?? false;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 8mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
        }
        body {
            font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif;
            font-size: 10pt;
            color: #111;
            background: #fff;
            padding: {{ $pdfMode ? '0' : '1.25rem' }};
        }
        .toolbar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .toolbar a {
            display: inline-block;
            padding: 0.4rem 0.75rem;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            text-decoration: none;
        }
        .report-title {
            text-align: center;
            font-size: 18pt;
            font-weight: 700;
            margin: 0 0 2mm;
        }
        .report-sub {
            text-align: center;
            font-size: 11pt;
            margin: 0 0 6mm;
            color: #334155;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #1a4d6e;
            color: #fff;
            font-weight: 700;
        }
        .empty {
            text-align: center;
            color: #64748b;
            padding: 1rem;
        }
        @media print {
            .toolbar { display: none !important; }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
    <div class="toolbar no-print">
        <a href="{{ $pdfUrl }}">Open PDF</a>
        <a href="{{ $excelUrl }}">Excel</a>
        <a href="{{ $printUrl ?? request()->fullUrl() }}" onclick="window.print(); return false;">Print</a>
        <a href="{{ route('pharmacy.home') }}">Back</a>
    </div>
@endunless

    <h1 class="report-title">TRAVANCORE HOMEO MEDICALS</h1>
    <p class="report-sub">{{ $title }}@if (! empty($subtitle)) — {{ $subtitle }}@endif</p>

    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                @foreach ($headers as $index => $header)
                    <td>{{ $row[$index] ?? '' }}</td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td class="empty" colspan="{{ max(count($headers), 1) }}">No rows to export.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

@if ($autoPrint && ! $pdfMode)
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif
</body>
</html>
