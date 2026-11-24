<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pharmacy Management') — HOMEO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Non-blocking remote CSS: avoids 2–4s blank/lag after master Save on slow networks. --}}
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    </noscript>
    <link rel="stylesheet" href="{{ asset('css/pharmacy/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/billing-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/responsive.css') }}">
    @stack('styles')
</head>
<body class="pharmacy-app">
<header class="pharmacy-nav">
    <a href="{{ route('pharmacy.home') }}" class="brand">
        <img src="{{ asset('images/login/athurasramam-logo.jpg') }}" alt="" class="nav-logo">
        <span>Athurasramam Homeo</span>
    </a>
    <input type="checkbox" id="pharmacy-nav-toggle" class="pharmacy-nav-toggle" autocomplete="off">
    <label for="pharmacy-nav-toggle" class="pharmacy-nav-burger" aria-label="Open menu" title="Menu">☰</label>
    <nav>
        <div class="nav-dropdown nav-dropdown-home">
            <button type="button" class="nav-dropdown-toggle">Home ▾</button>
            <div class="nav-dropdown-menu home-menu">
                <a href="{{ route('pharmacy.home') }}">Home</a>

                <div class="master-menu-section">Supplier and Invoice</div>
                <a href="{{ route('supplier-invoices.index') }}">Supplier Invoices</a>
                <a href="{{ route('purchase-orders.index') }}">Purchase Order</a>

                <div class="master-menu-section">Customer and Invoices</div>
                <a href="{{ route('customer-invoices.index') }}">Customer Invoice</a>
                <a href="{{ route('holding-invoices.index') }}">Holding Invoice</a>
                <a href="{{ route('packing-slips.index') }}">Packing Invoice</a>
                <a href="{{ route('stock.transfers.index') }}">Medicine Transfered</a>
                <a href="{{ route('partner-payments.index') }}">Customer Payment</a>

                <div class="master-menu-section">Medicine Details</div>
                <a href="{{ route('stock.entries.index') }}">Product Stock Entry</a>
                <a href="{{ route('stock.transfers.create', ['mode' => 'full']) }}">Full Stock Transfer</a>
                <a href="{{ route('stock.transfers.create', ['mode' => 'partial']) }}">Partial Stock Transfer</a>

                <div class="master-menu-section">Transactions</div>
                <a href="{{ route('cheque-entries.index') }}">Cheque Details</a>
                <a href="{{ route('stock.search') }}">Search</a>
            </div>
        </div>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Supplier Invoices ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('supplier-invoices.index') }}">Supplier Invoices</a>
                <a href="{{ route('supplier-invoices.bill-details') }}">Supplier Bill Details</a>
                <a href="{{ route('purchase-orders.index') }}">Purchase Order</a>
            </div>
        </div>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Invoices ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('invoices.customer.index') }}">Customer Invoices</a>
                <a href="{{ route('invoices.holding.index') }}">Holding Invoices</a>
                <a href="{{ route('invoices.b2b.index') }}">B2B Tax Invoices</a>
                <a href="{{ route('invoices.packing.index') }}">Packing Slip</a>
                <a href="{{ route('invoices.credit-notes.index') }}">Credit Note</a>
                <a href="{{ route('invoices.debit-notes.index') }}">Debit Note</a>
                <a href="{{ route('invoices.quotation.index') }}">Quotation</a>
                <a href="{{ route('invoices.timer-logs.index') }}">Cash/Credit Timer Logs</a>
                <a href="{{ route('employee-performance.index') }}">Employee Performance</a>
            </div>
        </div>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Stock Entry ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('stock.entries.index') }}">Stock</a>
                <a href="{{ route('stock.rack-details') }}">Rack Stock Details</a>
                <a href="{{ route('stock.transfers.index') }}">Rack Stock Transfer</a>
                <a href="{{ route('stock.stock-ins.index') }}">Stock In</a>
                <a href="{{ route('stock.medicine-details') }}">Medicine Stock Details</a>
                <a href="{{ route('stock.transfers.create') }}">Medicine Location Transfer</a>
                <hr class="nav-menu-sep" role="separator">
                <a href="{{ route('stock.purchase-sales') }}">Purchase &amp; Sales Details</a>
                <a href="{{ route('stock.create-order') }}">Create Order</a>
                <a href="{{ route('stock.search') }}">Stock Search</a>
            </div>
        </div>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Payments ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('partner-payments.index') }}">Customer Payments</a>
                <a href="{{ route('cheque-entries.index') }}">Cheque Details</a>
                <a href="{{ route('reports.cashbook') }}">Cash Book</a>
                <a href="{{ route('reports.customer-payments') }}">Customer Payment Report</a>
            </div>
        </div>
        <div class="nav-dropdown nav-dropdown-reports">
            <button type="button" class="nav-dropdown-toggle">Reports ▾</button>
            <div class="nav-dropdown-menu reports-menu">
                <div class="master-menu-section">Sales Report</div>
                <a href="{{ route('reports.sales') }}">Sales Report</a>
                <a href="{{ route('employee-performance.index') }}">Employee Performance</a>

                <div class="master-menu-section">Tax report</div>
                <a href="{{ route('reports.tax') }}">GST TAX report (Sales)</a>

                <div class="master-menu-section">Expense Book</div>
                <a href="{{ route('expense-books.index') }}">Expense Book</a>
                <a href="{{ route('masters.expense-types.index') }}">Expense Types</a>

                <div class="master-menu-section">Invoice Report</div>
                <a href="{{ route('reports.customer-invoices') }}">Customer Invoice Report</a>
                <a href="{{ route('reports.supplier-invoices') }}">Supplier Invoice Report</a>
                <a href="{{ route('reports.customer-pending-invoices') }}">Customer Pending Invoice Report</a>
                <a href="{{ route('reports.purchase') }}">Purchase Report</a>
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
                <a href="{{ route('masters.doctors.index') }}">Doctor</a>
                <a href="{{ route('masters.responsibles.index') }}">Responsible Person</a>
                <a href="{{ route('masters.users.index') }}">Users</a>
                <a href="{{ route('masters.bank-details.index') }}">Credited Bank</a>

                <div class="master-menu-section">Financial Year</div>
                <a href="{{ route('masters.fiscal-years.index') }}">Fiscal Year</a>
                <a href="{{ route('masters.account-periods.index') }}">Account Period</a>
            </div>
        </div>
        <a href="{{ route('enquiries.index') }}" class="nav-link">Enquiry</a>
        <a href="{{ route('invoice-history.index') }}" class="nav-link">Invoice History</a>
        <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle">Employee Attendance ▾</button>
            <div class="nav-dropdown-menu">
                <a href="{{ route('employees.index') }}">Employees</a>
                <a href="{{ route('attendance-marking.index') }}">Attendance Marking</a>
                <a href="{{ route('monthly-attendance-report.index') }}">Monthly Attendance Report</a>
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
<script src="{{ asset('js/pharmacy/force-uppercase.js') }}?v={{ @filemtime(public_path('js/pharmacy/force-uppercase.js')) ?: time() }}" defer></script>
<script src="{{ asset('js/pharmacy/password-toggle.js') }}?v={{ @filemtime(public_path('js/pharmacy/password-toggle.js')) ?: time() }}" defer></script>
<script src="{{ asset('js/pharmacy/searchable-select.js') }}?v={{ @filemtime(public_path('js/pharmacy/searchable-select.js')) ?: time() }}" defer></script>
<script>
(function () {
    // Instant feedback on master/invoice saves — avoids "frozen for 3–4s" feel while redirecting.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches || !form.matches('form')) {
            return;
        }
        if (form.classList.contains('logout-form') || form.getAttribute('data-no-busy') !== null) {
            return;
        }
        // GET filter forms rely on named submit params (e.g. search=1). Disabling the
        // submitter before navigation drops those params and the search never runs.
        var method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get') {
            return;
        }
        if (form.dataset.busy === '1') {
            e.preventDefault();
            return;
        }
        var submitter = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        form.dataset.busy = '1';
        if (submitter) {
            submitter.disabled = true;
            if (submitter.tagName === 'BUTTON' && !submitter.dataset.originalLabel) {
                submitter.dataset.originalLabel = submitter.textContent;
                submitter.textContent = 'Saving…';
            }
        }
    }, true);

    var customerInvoiceCreateUrl = @json(route('customer-invoices.create'), JSON_UNESCAPED_SLASHES);
    var packingSlipCreateUrl = @json(route('packing-slips.create'), JSON_UNESCAPED_SLASHES);
    var holdingInvoiceCreateUrl = @json(route('holding-invoices.create'), JSON_UNESCAPED_SLASHES);

    // Every top-nav menu click opens in a new tab (brand/logout stay in this tab).
    document.querySelectorAll('.pharmacy-nav nav a[href]').forEach(function (link) {
        var href = link.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) {
            return;
        }
        link.setAttribute('target', '_blank');
        link.setAttribute('rel', 'noopener noreferrer');
    });

    // Warn when closing / leaving this tab unless navigation was intentional (submit, same-tab link, etc.).
    var allowUnload = false;
    var formIsDirty = false;
    window.pharmacyAllowUnload = function () {
        allowUnload = true;
        formIsDirty = false;
    };
    window.pharmacyRevokeUnload = function () {
        allowUnload = false;
    };
    window.pharmacyMarkFormDirty = function () {
        formIsDirty = true;
        allowUnload = false;
    };
    window.pharmacyMarkFormClean = function () {
        formIsDirty = false;
    };
    window.addEventListener('beforeunload', function (e) {
        // Only warn when the invoice form actually has unsaved edits.
        if (allowUnload || !formIsDirty) {
            return;
        }
        e.preventDefault();
        e.returnValue = '';
    });
    document.addEventListener('input', function (e) {
        var el = e.target;
        if (!el || !el.closest) {
            return;
        }
        if (el.closest('#invoice-form, .odoo-form-sheet-wrap, .list-panel.form-panel form, form.invoice-form, form.si-form')) {
            formIsDirty = true;
            allowUnload = false;
        }
    }, true);
    document.addEventListener('change', function (e) {
        var el = e.target;
        if (!el || !el.closest) {
            return;
        }
        if (el.closest('#invoice-form, .odoo-form-sheet-wrap, .list-panel.form-panel form, form.invoice-form, form.si-form')) {
            formIsDirty = true;
            allowUnload = false;
        }
    }, true);
    document.addEventListener('submit', function () {
        allowUnload = true;
        formIsDirty = false;
    }, true);
    document.addEventListener('click', function (e) {
        if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }

        var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (link) {
            var href = link.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) {
                return;
            }
            // New-tab links keep this page open — still warn if the user closes this tab later.
            if (link.target === '_blank' || link.hasAttribute('download') || e.defaultPrevented) {
                return;
            }
            // Invoice Prev/Next uses a custom save/discard dialog — skip browser leave prompt.
            if (link.classList && link.classList.contains('js-cci-nav-link')) {
                return;
            }
            allowUnload = true;
            return;
        }

        // Row / card navigations that use data-href + window.location.
        var nav = e.target && e.target.closest ? e.target.closest('[data-href]') : null;
        if (nav && !e.target.closest('button, input, label, form, select, textarea')) {
            allowUnload = true;
        }
    }, true);

    // Click / keyboard open for any list row marked .odoo-clickable-row[data-href].
    function openClickableRow(row) {
        var href = row && row.getAttribute('data-href');
        if (!href) {
            return;
        }
        allowUnload = true;
        window.location.href = href;
    }
    document.addEventListener('click', function (e) {
        var row = e.target && e.target.closest ? e.target.closest('tr.odoo-clickable-row[data-href]') : null;
        if (!row) {
            return;
        }
        if (e.target.closest('a, button, input, label, form, select, textarea')) {
            return;
        }
        openClickableRow(row);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') {
            return;
        }
        var row = e.target && e.target.closest ? e.target.closest('tr.odoo-clickable-row[data-href]') : null;
        if (!row || e.target !== row) {
            return;
        }
        e.preventDefault();
        openClickableRow(row);
    });

    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey || e.altKey || e.metaKey || e.shiftKey) {
            return;
        }

        if (e.key === 'F2') {
            // F2 opens a new Customer Invoice in the same tab.
            e.preventDefault();
            allowUnload = true;
            window.location.assign(customerInvoiceCreateUrl);
            return;
        }

        if (e.key === 'F5') {
            // F5 opens a new Packing Slip in the same tab (overrides browser refresh).
            e.preventDefault();
            allowUnload = true;
            window.location.assign(packingSlipCreateUrl);
            return;
        }

        if (e.key === 'F6') {
            // F6 opens a new Holding Invoice in the same tab.
            e.preventDefault();
            allowUnload = true;
            window.location.assign(holdingInvoiceCreateUrl);
        }
    });
})();
</script>
@stack('scripts')
</body>
</html>
