<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="audit-click-enabled" content="{{ config('audit.click_enabled', false) ? '1' : '0' }}">
    <meta name="audit-extra-enabled" content="{{ config('audit.extra_enabled', false) ? '1' : '0' }}">
    <meta name="audit-click-url" content="{{ route('audit-clicks.store') }}">
    <meta name="audit-route-name" content="{{ request()->route()?->getName() }}">
    <meta name="audit-invoice-number" content="{{ \App\Support\Auditing\AuditActionLogger::resolvePageInvoiceNumber(request()) }}">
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
    <link rel="stylesheet" href="{{ asset('css/pharmacy/dashboard.css') }}?v={{ @filemtime(public_path('css/pharmacy/dashboard.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/app.css') }}?v={{ @filemtime(public_path('css/pharmacy/app.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/billing-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/sidebar.css') }}?v={{ @filemtime(public_path('css/pharmacy/sidebar.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/theme.css') }}?v={{ @filemtime(public_path('css/pharmacy/theme.css')) ?: time() }}">
    @stack('styles')
</head>
@php
    $routeName = request()->route()?->getName() ?? '';
    $isHome = $routeName === 'pharmacy.home';
    $isSupplierInvoices = str_starts_with($routeName, 'supplier-invoices.')
        || str_starts_with($routeName, 'purchase-orders.');
    $isInvoices = str_starts_with($routeName, 'invoices.')
        || str_starts_with($routeName, 'customer-invoices.')
        || str_starts_with($routeName, 'holding-invoices.')
        || str_starts_with($routeName, 'packing-slips.')
        || str_starts_with($routeName, 'credit-notes.')
        || str_starts_with($routeName, 'debit-notes.')
        || str_starts_with($routeName, 'quotations.')
        || str_starts_with($routeName, 'b2b-invoices.')
        || $routeName === 'employee-performance.index';
    $isStockEntry = str_starts_with($routeName, 'stock.');
    $isPayments = str_starts_with($routeName, 'partner-payments.')
        || str_starts_with($routeName, 'cheque-entries.');
    $isMaster = str_starts_with($routeName, 'masters.');
    $isEnquiry = str_starts_with($routeName, 'enquiries.');
    $isReports = str_starts_with($routeName, 'reports.')
        || str_starts_with($routeName, 'expense-books.');
    $isInvoiceHistory = str_starts_with($routeName, 'invoice-history.');
    $isEmployeeAttendance = str_starts_with($routeName, 'employees.')
        || str_starts_with($routeName, 'attendance')
        || str_starts_with($routeName, 'monthly-attendance');
@endphp
<body class="pharmacy-app pharmacy-shell pharmacy-shell--topnav">
<input type="checkbox" id="pharmacy-topnav-toggle" class="pharmacy-topnav-toggle" autocomplete="off">
<div class="pharmacy-shell-wrap pharmacy-shell-wrap--topnav">
<header class="pharmacy-topnav" id="pharmacy-topnav" aria-label="Main menu">
    <a href="{{ route('pharmacy.home') }}" class="brand pharmacy-topnav-brand" title="Athurasramam Homoeo">
        <img src="{{ asset('images/login/athurasramam-logo.jpg') }}" alt="Athurasramam Homoeo Medicals and Bookstall" class="nav-logo">
        <span>Travancore Homeo</span>
    </a>

    <label for="pharmacy-topnav-toggle" class="pharmacy-topnav-burger" aria-label="Open menu" title="Menu">☰</label>

    <nav class="pharmacy-nav" id="pharmacy-top-nav">
        <a href="{{ route('pharmacy.home') }}" class="topnav-link {{ $isHome ? 'is-active' : '' }}">
            <i class="fa fa-home" aria-hidden="true"></i> Home
        </a>

        <details class="topnav-group nav-dropdown">
            <summary class="topnav-summary {{ $isSupplierInvoices ? 'is-active' : '' }}">
                <i class="fa fa-truck" aria-hidden="true"></i> Supplier Invoices
                <span class="topnav-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Supplier Invoices ▾</span>
            </summary>
            <div class="topnav-submenu nav-dropdown-menu">
                <a href="{{ route('supplier-invoices.index') }}">Supplier Invoices</a>
                <a href="{{ route('supplier-invoices.bill-details') }}">Supplier Bill Details</a>
                <a href="{{ route('purchase-orders.index') }}">Purchase Order</a>
            </div>
        </details>

        <details class="topnav-group nav-dropdown">
            <summary class="topnav-summary {{ $isInvoices ? 'is-active' : '' }}">
                <i class="fa fa-file-text-o" aria-hidden="true"></i> Invoices
                <span class="topnav-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Invoices ▾</span>
            </summary>
            <div class="topnav-submenu nav-dropdown-menu">
                <a href="{{ route('invoices.customer.index') }}">Customer Invoices</a>
                <a href="{{ route('invoices.b2b.index') }}">B2B Tax Invoices</a>
                <a href="{{ route('invoices.holding.index') }}">Holding Invoices</a>
                <a href="{{ route('invoices.packing.index') }}">Packing Slip</a>
                <a href="{{ route('invoices.credit-notes.index') }}">Credit Note</a>
                <a href="{{ route('invoices.debit-notes.index') }}">Debit Note</a>
                <a href="{{ route('invoices.quotation.index') }}">Quotation</a>
                <a href="{{ route('invoices.timer-logs.index') }}">Cash/Credit Timer Logs</a>
                <a href="{{ route('employee-performance.index') }}">Employee Performance</a>
            </div>
        </details>

        <details class="topnav-group nav-dropdown">
            <summary class="topnav-summary {{ $isStockEntry ? 'is-active' : '' }}">
                <i class="fa fa-cube" aria-hidden="true"></i> Stock Entry
                <span class="topnav-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Stock Entry ▾</span>
            </summary>
            <div class="topnav-submenu nav-dropdown-menu">
                <a href="{{ route('stock.entries.index') }}">Product Stock Entry</a>
                <a href="{{ route('stock.rack-details') }}">Rack Stock Details</a>
                <a href="{{ route('stock.transfers.index') }}">Rack Stock Transfer</a>
                <a href="{{ route('stock.stock-ins.index') }}">Stock In</a>
                <a href="{{ route('stock.medicine-details') }}">Medicine Stock Details</a>
                <a href="{{ route('stock.transfers.create', ['mode' => 'office']) }}">Medicine Location Transfer</a>
                <hr class="nav-menu-sep" role="separator">
                <a href="{{ route('stock.purchase-sales') }}">Purchase &amp; Sales Details</a>
                <a href="{{ route('stock.create-order') }}">Create Order</a>
                <a href="{{ route('stock.search') }}">Stock Search</a>
            </div>
        </details>

        <details class="topnav-group nav-dropdown">
            <summary class="topnav-summary {{ $isPayments ? 'is-active' : '' }}">
                <i class="fa fa-credit-card" aria-hidden="true"></i> Payments
                <span class="topnav-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Payments ▾</span>
            </summary>
            <div class="topnav-submenu nav-dropdown-menu">
                <a href="{{ route('partner-payments.index') }}">Customer Payment</a>
                <a href="{{ route('cheque-entries.index') }}">Cheque Details</a>
                <a href="{{ route('reports.customer-payments') }}">Customer Payment Report</a>
                <a href="{{ route('reports.cashbook') }}">Cash Book</a>
            </div>
        </details>

        <details class="topnav-group nav-dropdown nav-dropdown-master">
            <summary class="topnav-summary {{ $isMaster ? 'is-active' : '' }}">
                <i class="fa fa-cog" aria-hidden="true"></i> Master
                <span class="topnav-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Master ▾</span>
            </summary>
            <div class="topnav-submenu nav-dropdown-menu master-menu">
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
            </div>
        </details>

        <a href="{{ route('enquiries.index') }}" class="topnav-link {{ $isEnquiry ? 'is-active' : '' }}">
            <i class="fa fa-question-circle" aria-hidden="true"></i> Enquiry
        </a>

        <details class="topnav-group nav-dropdown nav-dropdown-reports">
            <summary class="topnav-summary {{ $isReports ? 'is-active' : '' }}">
                <i class="fa fa-bar-chart" aria-hidden="true"></i> Reports
                <span class="topnav-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Reports ▾</span>
            </summary>
            <div class="topnav-submenu nav-dropdown-menu reports-menu">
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
        </details>

        <a href="{{ route('invoice-history.index') }}" class="topnav-link {{ $isInvoiceHistory ? 'is-active' : '' }}">
            <i class="fa fa-history" aria-hidden="true"></i> Invoice History
        </a>

        @if (auth()->user()?->isAdmin())
            @php $isAuditLog = str_starts_with($routeName, 'audit-logs.'); @endphp
            <a href="{{ route('audit-logs.index') }}" class="topnav-link {{ $isAuditLog ? 'is-active' : '' }}">
                <i class="fa fa-shield" aria-hidden="true"></i> Audit Log
            </a>
        @endif

        <details class="topnav-group nav-dropdown">
            <summary class="topnav-summary {{ $isEmployeeAttendance ? 'is-active' : '' }}">
                <i class="fa fa-calendar" aria-hidden="true"></i> Employee Attendance
                <span class="topnav-dropdown-icon" aria-hidden="true">▾</span>
                <span class="sr-only">Employee Attendance ▾</span>
            </summary>
            <div class="topnav-submenu nav-dropdown-menu">
                <a href="{{ route('employees.index') }}">Employees</a>
                <a href="{{ route('attendance-marking.index') }}">Attendance Marking</a>
                <a href="{{ route('monthly-attendance-report.index') }}">Monthly Attendance Report</a>
            </div>
        </details>
    </nav>

    <form method="post" action="{{ route('logout') }}" class="logout-form pharmacy-topnav-logout" id="logout-form">
        @csrf
        <button type="submit">Logout</button>
    </form>
</header>

<div class="logout-confirm-overlay" id="logout-confirm" hidden>
    <div class="logout-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="logout-confirm-title">
        <div class="logout-confirm-icon" aria-hidden="true">
            <i class="fa fa-sign-out"></i>
        </div>
        <h2 class="logout-confirm-title" id="logout-confirm-title">Do you want to logout?</h2>
        <p class="logout-confirm-text">You will be signed out of your account.</p>
        <div class="logout-confirm-actions">
            <button type="button" class="logout-confirm-cancel" data-logout-cancel>Cancel</button>
            <button type="button" class="logout-confirm-proceed" data-logout-proceed>Yes, Logout</button>
        </div>
    </div>
</div>

<main class="pharmacy-main">
    @yield('content')
</main>
</div>
<script src="{{ asset('js/pharmacy/force-uppercase.js') }}?v={{ @filemtime(public_path('js/pharmacy/force-uppercase.js')) ?: time() }}" defer></script>
<script src="{{ asset('js/pharmacy/password-toggle.js') }}?v={{ @filemtime(public_path('js/pharmacy/password-toggle.js')) ?: time() }}" defer></script>
<script src="{{ asset('js/pharmacy/searchable-select.js') }}?v={{ @filemtime(public_path('js/pharmacy/searchable-select.js')) ?: time() }}" defer></script>
<script src="{{ asset('js/pharmacy/dropdown-carets.js') }}?v={{ @filemtime(public_path('js/pharmacy/dropdown-carets.js')) ?: time() }}" defer></script>
<script src="{{ asset('js/pharmacy/audit-click-logger.js') }}?v={{ @filemtime(public_path('js/pharmacy/audit-click-logger.js')) ?: time() }}"></script>
<script>
(function () {
    // Instant feedback on master/invoice saves — avoids "frozen for 3–4s" feel while redirecting.
    // Bubble phase (not capture): invoice validators may preventDefault first; only mark busy
    // when the submit actually proceeds so Save is not left disabled after a blocked save.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches || !form.matches('form')) {
            return;
        }
        if (e.defaultPrevented) {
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
    });

    var customerInvoiceCreateUrl = @json(route('customer-invoices.create'), JSON_UNESCAPED_SLASHES);
    var packingSlipCreateUrl = @json(route('packing-slips.create'), JSON_UNESCAPED_SLASHES);
    var holdingInvoiceCreateUrl = @json(route('holding-invoices.create'), JSON_UNESCAPED_SLASHES);

    // Top-nav accordion: only one dropdown open at a time.
    var topNav = document.getElementById('pharmacy-top-nav');
    if (topNav) {
        topNav.querySelectorAll('details.topnav-group').forEach(function (details) {
            details.addEventListener('toggle', function () {
                if (!details.open) {
                    return;
                }
                topNav.querySelectorAll('details.topnav-group[open]').forEach(function (other) {
                    if (other !== details) {
                        other.open = false;
                    }
                });
            });
        });
        document.addEventListener('click', function (e) {
            if (!topNav.contains(e.target)) {
                topNav.querySelectorAll('details.topnav-group[open]').forEach(function (openDetails) {
                    openDetails.open = false;
                });
            }
        });
    }

    // Every top-nav menu click opens in a new tab (brand/logout stay in this tab).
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

    function openBillInNewTab(url) {
        if (!url) {
            return;
        }
        var opened = window.open(url, '_blank', 'noopener');
        if (opened) {
            opened.opener = null;
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey || e.altKey || e.metaKey || e.shiftKey) {
            return;
        }

        // F2 / F5 / F6 open a new bill in a separate tab from any page, so the page the
        // operator is on stays untouched (and no leave prompt is needed).
        if (e.key === 'F2') {
            e.preventDefault();
            openBillInNewTab(customerInvoiceCreateUrl);
            return;
        }

        if (e.key === 'F5') {
            // Overrides the browser refresh.
            e.preventDefault();
            openBillInNewTab(packingSlipCreateUrl);
            return;
        }

        if (e.key === 'F6') {
            e.preventDefault();
            openBillInNewTab(holdingInvoiceCreateUrl);
        }

        // Master forms: F12 saves the record, exactly like the Save button.
        if (e.key === 'F12' && window.location.pathname.indexOf('/masters/') === 0) {
            var saveButton = findMasterSaveButton();
            if (!saveButton) {
                return;
            }
            e.preventDefault();
            saveButton.click();
        }
    });

    // Centered "Do you want to logout?" confirmation before the session is ended.
    (function () {
        var logoutForm = document.getElementById('logout-form');
        var overlay = document.getElementById('logout-confirm');
        if (!logoutForm || !overlay) {
            return;
        }

        function closeConfirm() {
            overlay.hidden = true;
            document.body.classList.remove('logout-confirm-open');
        }

        function openConfirm() {
            overlay.hidden = false;
            document.body.classList.add('logout-confirm-open');
            var proceed = overlay.querySelector('[data-logout-proceed]');
            if (proceed) {
                proceed.focus();
            }
        }

        logoutForm.addEventListener('submit', function (e) {
            if (logoutForm.dataset.confirmed === '1') {
                return;
            }
            e.preventDefault();
            openConfirm();
        });

        overlay.querySelector('[data-logout-cancel]').addEventListener('click', closeConfirm);

        overlay.querySelector('[data-logout-proceed]').addEventListener('click', function () {
            logoutForm.dataset.confirmed = '1';
            closeConfirm();
            logoutForm.submit();
        });

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                closeConfirm();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !overlay.hidden) {
                closeConfirm();
            }
        });
    })();

    // The visible Save / Update button of the master form on screen (quick-create modals are hidden).
    function findMasterSaveButton() {
        var buttons = document.querySelectorAll('button[type="submit"], input[type="submit"]');
        for (var i = 0; i < buttons.length; i += 1) {
            var button = buttons[i];
            if (button.disabled || button.offsetParent === null) {
                continue;
            }
            var label = String(button.textContent || button.value || '').toLowerCase();
            if (label.indexOf('save') !== -1 || label.indexOf('update') !== -1) {
                return button;
            }
        }
        return null;
    }
})();
</script>
@stack('scripts')
</body>
</html>
