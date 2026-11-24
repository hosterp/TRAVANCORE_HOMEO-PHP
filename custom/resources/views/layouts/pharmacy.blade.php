<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pharmacy Management') — HOMEO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/billing-ui.css') }}">
    @stack('styles')
</head>
<body class="pharmacy-app">
<header class="pharmacy-nav">
    <a href="{{ route('pharmacy.home') }}" class="brand">
        <img src="{{ asset('images/login/athurasramam-logo.jpg') }}" alt="" class="nav-logo">
        <span>Athurasramam Homeo</span>
    </a>
    <nav>
        <a href="{{ route('pharmacy.home') }}">Home</a>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Invoices ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('invoices.customer.index') }}">Customer</a>
                <a href="{{ route('invoices.holding.index') }}">Holding</a>
                <a href="{{ route('invoices.packing.index') }}">Packing</a>
                <a href="{{ route('invoices.quotation.index') }}">Quotations</a>
            </div>
        </div>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Stock ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('stock.search') }}">Stock Search</a>
                <a href="{{ route('stock.expiry') }}">Expiry Search</a>
                <a href="{{ route('stock.transfers.index') }}">Transfer</a>
            </div>
        </div>
        <a href="{{ route('supplier-invoices.index') }}">Supplier Invoices</a>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Payments ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('partner-payments.index') }}">Customer Payments</a>
                <a href="{{ route('cheque-entries.index') }}">Cheque Entry</a>
                <a href="{{ route('payment-book.index') }}">Payment Book</a>
            </div>
        </div>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Reports ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('reports.tax') }}">Tax / GST</a>
                <a href="{{ route('reports.cashbook') }}">Cashbook</a>
            </div>
        </div>
        <div class="nav-dropdown nav-dropdown-master">
            <button type="button" class="nav-dropdown-toggle">Master ▾</button>
            <div class="nav-dropdown-menu master-menu">
                <a href="{{ route('masters.medicines.index') }}">Product/Medicine</a>
                <a href="{{ route('masters.potencies.index') }}">Potency</a>
                <a href="{{ route('masters.packings.index') }}">Packing</a>
                <a href="{{ route('masters.companies.index') }}">Company</a>
                <a href="{{ route('masters.racks.index') }}">Rack</a>
                <a href="{{ route('masters.groups.index') }}">Group</a>
                <a href="{{ route('masters.stock-locations.index') }}">Stock Locations</a>

                <div class="master-menu-section">Discount</div>
                <a class="master-menu-accent" href="{{ route('masters.customer-discounts.index') }}">Customer Discount</a>
                <a href="{{ route('masters.customer-discounts.index') }}">Discount Category</a>
                <a href="{{ route('masters.customer-group-discounts.index') }}">Customer Group Discount</a>

                <div class="master-menu-section">Supplier Discount</div>
                <a href="{{ route('masters.supplier-discounts.index') }}">Product wise and Group wise</a>
                <a href="{{ route('masters.supplier-additional-discounts.index') }}">Additional Discount</a>

                <a href="{{ route('masters.suppliers.index') }}">Supplier</a>
                <a href="{{ route('masters.customers.index') }}">Customer</a>
                <a href="{{ route('masters.responsibles.index') }}">Responsible Person</a>
                <a href="{{ route('masters.bank-details.index') }}">Credited Bank</a>

                <div class="master-menu-section">Financial Year</div>
                <a href="{{ route('masters.fiscal-years.index') }}">Fiscal Year</a>
                <a href="{{ route('masters.account-periods.index') }}">Account Period</a>
            </div>
        </div>
    </nav>
    <form method="post" action="{{ route('logout') }}" class="logout-form">
        @csrf
        <button type="submit">Logout</button>
    </form>
</header>
<main class="pharmacy-main">
    @yield('content')
</main>
<script src="{{ asset('js/pharmacy/password-toggle.js') }}" defer></script>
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
