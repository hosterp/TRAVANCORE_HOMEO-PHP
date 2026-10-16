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
        .no-print { margin-bottom: 1rem; display: flex; gap: 0.5rem; align-items: center; }
        .no-print button {
            font: inherit;
            padding: 0.4rem 0.9rem;
            cursor: pointer;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            background: #fff;
        }
        .no-print button.primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #fff;
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0.5rem; }
        }
    </style>
</head>
<body>
<div class="no-print">
    <button class="primary" type="button" id="print-again-btn">Print</button>
    <button type="button" id="print-cancel-btn">Cancel</button>
</div>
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
(function () {
    // Relative path keeps the current host:port (APP_URL may omit :8000).
    var newInvoiceUrl = @json(parse_url(route('customer-invoices.create'), PHP_URL_PATH) ?: '/customer-invoices/create', JSON_UNESCAPED_SLASHES);
    var leaving = false;
    var sawBeforePrint = false;

    function notifyParentOverlayClosed() {
        try {
            if (window.parent && window.parent !== window) {
                if (typeof window.parent.closePharmacyPrintOverlay === 'function') {
                    window.parent.closePharmacyPrintOverlay();
                    return true;
                }
                window.parent.postMessage({ type: 'pharmacy-print-done' }, '*');
                return true;
            }
        } catch (e) {}
        return false;
    }

    function openNewInvoiceAndCloseWindows() {
        if (leaving) {
            return;
        }
        leaving = true;

        if (notifyParentOverlayClosed()) {
            return;
        }

        try {
            if (window.opener && !window.opener.closed) {
                window.opener.location.href = newInvoiceUrl;
                window.opener.focus();
            }
        } catch (e) {}

        try {
            window.close();
        } catch (e) {}

        window.location.replace(newInvoiceUrl);
    }

    function runPrint() {
        sawBeforePrint = false;
        window.print();
    }

    var printBtn = document.getElementById('print-again-btn');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            leaving = false;
            runPrint();
        });
    }

    var cancelBtn = document.getElementById('print-cancel-btn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            openNewInvoiceAndCloseWindows();
        });
    }

    window.addEventListener('beforeprint', function () {
        sawBeforePrint = true;
    });

    window.addEventListener('afterprint', function () {
        openNewInvoiceAndCloseWindows();
    });

    if (window.matchMedia) {
        var printMq = window.matchMedia('print');
        var onPrintMq = function (event) {
            var matches = typeof event.matches === 'boolean' ? event.matches : printMq.matches;
            if (!matches && sawBeforePrint) {
                openNewInvoiceAndCloseWindows();
            }
        };
        if (typeof printMq.addEventListener === 'function') {
            printMq.addEventListener('change', onPrintMq);
        } else if (typeof printMq.addListener === 'function') {
            printMq.addListener(onPrintMq);
        }
    }

    window.addEventListener('focus', function () {
        if (sawBeforePrint && !leaving) {
            window.setTimeout(function () {
                if (!leaving) {
                    openNewInvoiceAndCloseWindows();
                }
            }, 250);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            openNewInvoiceAndCloseWindows();
        }
    });

    window.addEventListener('load', function () {
        runPrint();
    });
})();
</script>
</body>
</html>
