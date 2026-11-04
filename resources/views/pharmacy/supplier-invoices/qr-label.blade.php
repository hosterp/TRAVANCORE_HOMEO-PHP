<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Product QR — {{ $line->displayMedicineName() ?: 'Line '.$line->id }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .toolbar {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            flex-wrap: wrap;
            padding: 0.75rem;
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
        }
        .toolbar button,
        .toolbar a {
            appearance: none;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            border-radius: 8px;
            padding: 0.45rem 0.9rem;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .toolbar .primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #fff;
        }
        .sheet {
            width: min(22rem, calc(100vw - 2rem));
            margin: 1.25rem auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 1rem 1.1rem 1.15rem;
            text-align: center;
        }
        .product {
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0 0 0.25rem;
            word-break: break-word;
        }
        .meta {
            font-size: 0.82rem;
            color: #475569;
            margin: 0.15rem 0;
        }
        #qr-code {
            width: 180px;
            height: 180px;
            margin: 0.85rem auto 0.55rem;
        }
        #qr-code img,
        #qr-code canvas {
            width: 180px !important;
            height: 180px !important;
            display: block;
            margin: 0 auto;
        }
        .payload {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.72rem;
            color: #334155;
            word-break: break-all;
        }
        .hint {
            margin-top: 0.75rem;
            font-size: 0.75rem;
            color: #64748b;
        }
        .error {
            color: #b91c1c;
            font-size: 0.85rem;
            margin-top: 0.75rem;
        }
        @media print {
            body { background: #fff; }
            .toolbar, .hint, .error { display: none !important; }
            .sheet {
                margin: 0;
                width: auto;
                border: 0;
                border-radius: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
@php
    $product = $line->displayMedicineName() ?: 'Product';
    $details = collect([
        $line->displayPotencyName(),
        $line->displayPackingName(),
        $line->displayCompanyName(),
    ])->filter()->implode(' · ');
    $batch = filled($line->batch) ? 'Batch '.$line->batch : null;
    $qty = $line->received_qty ?: $line->qty;
    $qtyLabel = $qty !== null && $qty !== '' ? 'Qty '.rtrim(rtrim(number_format((float) $qty, 2, '.', ''), '0'), '.') : null;
@endphp
<div class="toolbar">
    <button type="button" class="primary" onclick="window.print()">Print QR</button>
    <a href="{{ route('supplier-invoices.edit', $invoice) }}">Back to invoice</a>
</div>

<div class="sheet">
    <p class="product">{{ $product }}</p>
    @if ($details !== '')
        <p class="meta">{{ $details }}</p>
    @endif
    @if ($batch || $qtyLabel)
        <p class="meta">{{ collect([$batch, $qtyLabel])->filter()->implode(' · ') }}</p>
    @endif
    <div id="qr-code" data-payload="{{ $payload }}" aria-label="Product QR"></div>
    <div class="payload">{{ $payload }}</div>
    <p class="hint">Scan this code to identify this stock line.</p>
    <p id="qr-error" class="error" hidden>Could not draw QR. The payload above can still be used.</p>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    var box = document.getElementById('qr-code');
    var err = document.getElementById('qr-error');
    if (!box) {
        return;
    }
    var payload = box.getAttribute('data-payload') || '';
    if (!payload) {
        if (err) {
            err.hidden = false;
        }
        return;
    }
    try {
        if (typeof QRCode === 'undefined') {
            throw new Error('QR library missing');
        }
        new QRCode(box, {
            text: payload,
            width: 180,
            height: 180,
            correctLevel: QRCode.CorrectLevel.M
        });
    } catch (e) {
        if (err) {
            err.hidden = false;
        }
    }
})();
</script>
</body>
</html>
