@extends('layouts.pharmacy')

@section('title', $title)

@php
    $f = $filters ?? [];
    $section = $f['section'] ?? '';
@endphp

@push('styles')
<style>
    .gst-tax-page {
        min-height: calc(100vh - 7rem);
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 2rem 1rem;
        background: rgba(15, 23, 42, 0.08);
    }
    .gst-tax-dialog {
        width: min(720px, 100%);
        background: #fff;
        border: 1px solid #d4d4d4;
        border-radius: 4px;
        box-shadow: 0 12px 40px rgba(15, 23, 42, 0.22);
        overflow: hidden;
    }
    .gst-tax-dialog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #e5e7eb;
        background: #f8fafc;
    }
    .gst-tax-dialog-header h1 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
    }
    .gst-tax-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 4px;
        color: #64748b;
        text-decoration: none;
        font-size: 1.2rem;
        line-height: 1;
    }
    .gst-tax-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .gst-tax-body {
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        gap: 0;
        padding: 1.25rem 1rem;
    }
    .gst-tax-left {
        padding-right: 1.1rem;
        border-right: 1px solid #999;
        display: grid;
        gap: 0.85rem;
    }
    .gst-tax-right {
        padding-left: 1.25rem;
        display: grid;
        gap: 0.65rem;
        align-content: start;
    }
    .gst-tax-field {
        display: grid;
        grid-template-columns: 6.5rem minmax(0, 1fr);
        gap: 0.65rem;
        align-items: center;
    }
    .gst-tax-field label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
    }
    .gst-tax-field input[type="date"],
    .gst-tax-field select {
        width: 100%;
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 0 0.55rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .gst-tax-field input[type="date"] {
        background: #e2e2ff;
        border-color: #c4c4f5;
    }
    .gst-tax-check {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 0.75rem;
        align-items: center;
    }
    .gst-tax-check span {
        text-align: right;
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
    }
    .gst-tax-check input[type="checkbox"] {
        width: 18px;
        height: 18px;
        accent-color: #00acc1;
        cursor: pointer;
    }
    .gst-tax-footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.85rem 1rem 1rem;
        border-top: 1px solid #e5e7eb;
        background: #fafafa;
    }
    .gst-tax-btn-teal {
        background: #00acc1 !important;
        border-color: #0097a7 !important;
        color: #fff !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.9rem !important;
        border-radius: 4px !important;
    }
    .gst-tax-btn-teal:hover {
        filter: brightness(0.96);
    }
    @media (max-width: 720px) {
        .gst-tax-body {
            grid-template-columns: 1fr;
        }
        .gst-tax-left {
            border-right: 0;
            border-bottom: 1px solid #999;
            padding-right: 0;
            padding-bottom: 1rem;
            margin-bottom: 1rem;
        }
        .gst-tax-right {
            padding-left: 0;
        }
        .gst-tax-check span {
            text-align: left;
        }
    }
</style>
@endpush

@section('content')
<div class="gst-tax-page">
    <div class="gst-tax-dialog" role="dialog" aria-modal="true" aria-labelledby="gst-tax-title">
        <div class="gst-tax-dialog-header">
            <h1 id="gst-tax-title">{{ $title }}</h1>
            <a class="gst-tax-close" href="{{ route('pharmacy.home') }}" title="Close" aria-label="Close">&times;</a>
        </div>

        <form method="get" id="gst-tax-form">
            <div class="gst-tax-body">
                <div class="gst-tax-left">
                    <div class="gst-tax-field">
                        <label for="gst-date-from">From date</label>
                        <input id="gst-date-from" type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}">
                    </div>
                    <div class="gst-tax-field">
                        <label for="gst-date-to">To date</label>
                        <input id="gst-date-to" type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}">
                    </div>
                    <div class="gst-tax-field">
                        <label for="gst-report-type">Report</label>
                        <select id="gst-report-type" name="report_type">
                            <option value="sales" @selected(($f['report_type'] ?? 'sales') === 'sales')>Sales</option>
                            <option value="purchase" @selected(($f['report_type'] ?? '') === 'purchase')>Purchase</option>
                        </select>
                    </div>
                    <div class="gst-tax-field">
                        <label for="gst-type">Type</label>
                        <select id="gst-type" name="type">
                            <option value="all" @selected(($f['type'] ?? 'all') === 'all')>All</option>
                            <option value="local" @selected(($f['type'] ?? '') === 'local')>Local</option>
                            <option value="interstate" @selected(($f['type'] ?? '') === 'interstate')>Interstate</option>
                        </select>
                    </div>
                </div>

                <div class="gst-tax-right">
                    @foreach ([
                        'b2c' => 'B2C',
                        'b2b' => 'B2B',
                        'b2b_hsn_bill' => 'B2B HSN BY BILL',
                        'b2c_hsn_code' => 'B2C BY HSN CODE',
                        'b2b_hsn_code' => 'B2B BY HSN CODE',
                    ] as $value => $label)
                        <label class="gst-tax-check">
                            <span>{{ $label }}</span>
                            <input
                                type="checkbox"
                                class="js-gst-section"
                                name="section_choice"
                                value="{{ $value }}"
                                @checked($section === $value)
                            >
                        </label>
                    @endforeach
                    <input type="hidden" name="section" id="gst-section" value="{{ $section }}">
                </div>
            </div>

            <div class="gst-tax-footer">
                <button
                    type="submit"
                    class="btn-primary gst-tax-btn-teal js-gst-print"
                    formaction="{{ route('reports.tax.pdf') }}"
                    formtarget="_blank"
                >Print PDF</button>
                <button
                    type="submit"
                    class="btn-primary gst-tax-btn-teal js-gst-print"
                    formaction="{{ route('reports.tax.excel') }}"
                >Print Excel Report</button>
                <a class="btn-ghost" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var checks = Array.prototype.slice.call(document.querySelectorAll('.js-gst-section'));
    var sectionInput = document.getElementById('gst-section');
    var form = document.getElementById('gst-tax-form');

    function activeCheck() {
        return checks.find(function (el) { return el.checked; }) || null;
    }

    function syncSection() {
        var active = activeCheck();
        if (sectionInput) {
            sectionInput.value = active ? active.value : '';
        }
    }

    checks.forEach(function (el) {
        el.addEventListener('change', function () {
            // Exclusive select: checking one clears the others.
            // Unchecking is allowed (Odoo-style boolean fields).
            if (el.checked) {
                checks.forEach(function (other) {
                    if (other !== el) {
                        other.checked = false;
                    }
                });
            }
            syncSection();
        });
    });

    if (form) {
        form.addEventListener('submit', function () {
            syncSection();
            // Empty selection is allowed: Excel exports the combined multi-sheet workbook.
        });
    }

    syncSection();
})();
</script>
@endpush
