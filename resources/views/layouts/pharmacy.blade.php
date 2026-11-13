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
    <link rel="stylesheet" href="{{ asset('css/pharmacy/sidebar.css') }}?v={{ @filemtime(public_path('css/pharmacy/sidebar.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/theme.css') }}?v={{ @filemtime(public_path('css/pharmacy/theme.css')) ?: time() }}">
    @stack('styles')
</head>
@php
    $routeName = request()->route()?->getName() ?? '';
    $isDashboard = $routeName === 'pharmacy.home';
    $isInvoices = str_starts_with($routeName, 'invoices.')
        || str_starts_with($routeName, 'customer-invoices.')
        || str_starts_with($routeName, 'holding-invoices.')
        || str_starts_with($routeName, 'packing-slips.')
        || str_starts_with($routeName, 'partner-payments.')
        || $routeName === 'employee-performance.index'
        || str_starts_with($routeName, 'invoice-history.');
    $isSuppliers = str_starts_with($routeName, 'supplier-invoices.')
        || str_starts_with($routeName, 'purchase-orders.');
    $isProducts = str_starts_with($routeName, 'stock.');
    $isReports = str_starts_with($routeName, 'reports.')
        || str_starts_with($routeName, 'expense-books.');
    $isSettings = str_starts_with($routeName, 'masters.')
        || str_starts_with($routeName, 'employees.')
        || str_starts_with($routeName, 'attendance')
        || str_starts_with($routeName, 'monthly-attendance')
        || str_starts_with($routeName, 'enquiries.');
@endphp
<body class="pharmacy-app pharmacy-shell">
<input type="checkbox" id="pharmacy-sidebar-toggle" class="pharmacy-sidebar-toggle" autocomplete="off">
<div class="pharmacy-shell-wrap">
<aside class="pharmacy-sidebar" id="pharmacy-sidebar" aria-label="Main menu">
    <button
        type="button"
        class="pharmacy-sidebar-slide-btn"
        id="pharmacy-sidebar-slide-btn"
        aria-controls="pharmacy-sidebar"
        aria-expanded="true"
        title="Hide menu"
    >
        <i class="fa fa-angle-left" aria-hidden="true"></i>
        <span class="sr-only">Hide menu</span>
    </button>
    <div class="pharmacy-sidebar-logo">
        <a href="{{ route('pharmacy.home') }}" title="Athurasramam Homoeo">
            <img src="{{ asset('images/login/athurasramam-logo.jpg') }}" alt="Athurasramam Homoeo Medicals and Bookstall">
        </a>
    </div>

    <nav class="pharmacy-nav" id="pharmacy-sidebar-nav">
        <a href="{{ route('pharmacy.home') }}" class="sidebar-link {{ $isDashboard ? 'is-active' : '' }}">
            <i class="fa fa-home" aria-hidden="true"></i> Dashboard
        </a>

        <details class="sidebar-group nav-dropdown nav-dropdown-home" @if($isDashboard) open @endif>
            <summary class="sidebar-summary">
                <i class="fa fa-th-large" aria-hidden="true"></i> Home
                <span class="sidebar-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Home ▾</span>
            </summary>
            <div class="sidebar-submenu nav-dropdown-menu home-menu">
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
        </details>

        <details class="sidebar-group nav-dropdown" @if($isInvoices) open @endif>
            <summary class="sidebar-summary {{ $isInvoices ? 'is-active' : '' }}">
                <i class="fa fa-file-text-o" aria-hidden="true"></i> Invoices
                <span class="sidebar-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Invoices ▾</span>
            </summary>
            <div class="sidebar-submenu nav-dropdown-menu">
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
        </details>

        <details class="sidebar-group nav-dropdown" @if($isSuppliers) open @endif>
            <summary class="sidebar-summary {{ $isSuppliers ? 'is-active' : '' }}">
                <i class="fa fa-users" aria-hidden="true"></i> Suppliers
                <span class="sidebar-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Supplier Invoices ▾</span>
            </summary>
            <div class="sidebar-submenu nav-dropdown-menu">
                <a href="{{ route('supplier-invoices.index') }}">Supplier Invoices</a>
                <a href="{{ route('supplier-invoices.bill-details') }}">Supplier Bill Details</a>
                <a href="{{ route('purchase-orders.index') }}">Purchase Order</a>
                <a href="{{ route('masters.suppliers.index') }}">Suppliers</a>
            </div>
        </details>

        <details class="sidebar-group nav-dropdown" @if($isProducts) open @endif>
            <summary class="sidebar-summary {{ $isProducts ? 'is-active' : '' }}">
                <i class="fa fa-cube" aria-hidden="true"></i> Products
                <span class="sidebar-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Products ▾</span>
            </summary>
            <div class="sidebar-submenu nav-dropdown-menu">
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
                <a href="{{ route('masters.medicines.index') }}">Product/Medicine</a>
            </div>
        </details>

        <details class="sidebar-group nav-dropdown nav-dropdown-reports" @if($isReports) open @endif>
            <summary class="sidebar-summary {{ $isReports ? 'is-active' : '' }}">
                <i class="fa fa-bar-chart" aria-hidden="true"></i> Reports
                <span class="sidebar-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Reports ▾</span>
            </summary>
            <div class="sidebar-submenu nav-dropdown-menu reports-menu">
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

                <div class="master-menu-section">Payments</div>
                <a href="{{ route('partner-payments.index') }}">Customer Payments</a>
                <a href="{{ route('cheque-entries.index') }}">Cheque Details</a>
                <a href="{{ route('reports.cashbook') }}">Cash Book</a>
                <a href="{{ route('reports.customer-payments') }}">Customer Payment Report</a>
            </div>
        </details>

        <details class="sidebar-group nav-dropdown nav-dropdown-master" @if($isSettings) open @endif>
            <summary class="sidebar-summary {{ $isSettings ? 'is-active' : '' }}">
                <i class="fa fa-cog" aria-hidden="true"></i> Settings
                <span class="sidebar-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Settings ▾</span>
            </summary>
            <div class="sidebar-submenu nav-dropdown-menu master-menu">
                <span class="nav-dropdown-toggle" hidden>Master ▾</span>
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

                <div class="master-menu-section">Other</div>
                <a href="{{ route('enquiries.index') }}">Enquiry</a>
                <a href="{{ route('invoice-history.index') }}">Invoice History</a>
                <a href="{{ route('employees.index') }}">Employees</a>
                <a href="{{ route('attendance-marking.index') }}">Attendance Marking</a>
                <a href="{{ route('monthly-attendance-report.index') }}">Monthly Attendance Report</a>
            </div>
        </details>
    </nav>

    <div class="pharmacy-sidebar-help">
        <i class="fa fa-headphones" aria-hidden="true"></i>
        <div>
            <strong>Need Help?</strong>
            <span>Contact Support</span>
        </div>
    </div>
    <div class="pharmacy-sidebar-foot">© {{ date('Y') }} Athurasram Homeo<br>All rights reserved.</div>
    <form method="post" action="{{ route('logout') }}" class="logout-form pharmacy-sidebar-logout">
        @csrf
        <button type="submit">Logout</button>
    </form>
</aside>

<div class="pharmacy-shell-content">
    <button
        type="button"
        class="pharmacy-sidebar-reopen"
        id="pharmacy-sidebar-reopen"
        aria-controls="pharmacy-sidebar"
        aria-expanded="false"
        title="Show menu"
    >
        <i class="fa fa-bars" aria-hidden="true"></i>
        Menu
    </button>
    <header class="pharmacy-topbar">
        <label for="pharmacy-sidebar-toggle" class="pharmacy-sidebar-burger" aria-label="Open menu" title="Menu">☰</label>
        <a href="{{ route('pharmacy.home') }}" class="brand">
            <img src="{{ asset('images/login/athurasramam-logo.jpg') }}" alt="" class="nav-logo">
            <span>Athurasramam Homeo</span>
        </a>
    </header>
<main class="pharmacy-main">
    @yield('content')
</main>
</div>
</div>
<script src="{{ asset('js/pharmacy/force-uppercase.js') }}?v={{ @filemtime(public_path('js/pharmacy/force-uppercase.js')) ?: time() }}" defer></script>
<script src="{{ asset('js/pharmacy/searchable-select.js') }}?v={{ @filemtime(public_path('js/pharmacy/searchable-select.js')) ?: time() }}" defer></script>
<script src="{{ asset('js/pharmacy/dropdown-carets.js') }}?v={{ @filemtime(public_path('js/pharmacy/dropdown-carets.js')) ?: time() }}" defer></script>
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

    // Sidebar accordion: only one section open at a time.
    var sidebarNav = document.getElementById('pharmacy-sidebar-nav');
    if (sidebarNav) {
        sidebarNav.querySelectorAll('details.sidebar-group').forEach(function (details) {
            details.addEventListener('toggle', function () {
                if (!details.open) {
                    return;
                }
                sidebarNav.querySelectorAll('details.sidebar-group[open]').forEach(function (other) {
                    if (other !== details) {
                        other.open = false;
                    }
                });
            });
        });
    }

    // Desktop sliding sidebar collapse / expand (persisted).
    (function setupSidebarSlide() {
        var storageKey = 'pharmacy.sidebar.collapsed';
        var collapseBtn = document.getElementById('pharmacy-sidebar-slide-btn');
        var reopenBtn = document.getElementById('pharmacy-sidebar-reopen');
        if (!collapseBtn || !reopenBtn) {
            return;
        }

        function isDesktop() {
            return window.matchMedia('(min-width: 981px)').matches;
        }

        function setCollapsed(collapsed) {
            document.body.classList.toggle('pharmacy-shell--sidebar-collapsed', collapsed);
            collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            reopenBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            try {
                localStorage.setItem(storageKey, collapsed ? '1' : '0');
            } catch (e) {}
        }

        function readCollapsed() {
            try {
                return localStorage.getItem(storageKey) === '1';
            } catch (e) {
                return false;
            }
        }

        setCollapsed(isDesktop() && readCollapsed());

        collapseBtn.addEventListener('click', function () {
            if (!isDesktop()) {
                return;
            }
            setCollapsed(true);
        });
        reopenBtn.addEventListener('click', function () {
            setCollapsed(false);
        });
        window.addEventListener('resize', function () {
            if (!isDesktop()) {
                document.body.classList.remove('pharmacy-shell--sidebar-collapsed');
                return;
            }
            setCollapsed(readCollapsed());
        });
    })();

    // Every sidebar menu click opens in a new tab (brand/logout stay in this tab).
    document.querySelectorAll('.pharmacy-nav a[href]').forEach(function (link) {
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
        if (allowUnload) {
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
