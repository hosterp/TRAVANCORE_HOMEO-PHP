<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Stock Search') — HOMEO</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/billing-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/responsive.css') }}">
    <style>
        body.pharmacy-wizard {
            margin: 0;
            background: #f8fafc;
            min-height: 100vh;
        }
        .pharmacy-wizard-main {
            padding: 1rem 1.15rem 1.25rem;
        }
        .pharmacy-wizard .list-page-header {
            margin-bottom: 0.85rem;
        }
        .pharmacy-wizard .list-page-title {
            font-size: 1.25rem;
        }
    </style>
    @stack('styles')
</head>
<body class="pharmacy-app pharmacy-wizard">
<main class="pharmacy-wizard-main">
    @yield('content')
</main>
<script src="{{ asset('js/pharmacy/force-uppercase.js') }}" defer></script>
<script>
(function () {
    var customerInvoiceCreateUrl = @json(route('customer-invoices.create'), JSON_UNESCAPED_SLASHES);
    var packingSlipCreateUrl = @json(route('packing-slips.create'), JSON_UNESCAPED_SLASHES);
    var holdingInvoiceCreateUrl = @json(route('holding-invoices.create'), JSON_UNESCAPED_SLASHES);
    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey || e.altKey || e.metaKey || e.shiftKey) {
            return;
        }
        if (e.key === 'F2') {
            e.preventDefault();
            window.open(customerInvoiceCreateUrl, '_blank', 'noopener');
            return;
        }
        if (e.key === 'F5') {
            e.preventDefault();
            window.open(packingSlipCreateUrl, '_blank', 'noopener');
            return;
        }
        if (e.key === 'F6') {
            e.preventDefault();
            window.open(holdingInvoiceCreateUrl, '_blank', 'noopener');
        }
    });
})();
</script>
@stack('scripts')
</body>
</html>
