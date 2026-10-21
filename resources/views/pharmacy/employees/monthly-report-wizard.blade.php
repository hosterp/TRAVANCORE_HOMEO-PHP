@extends('layouts.pharmacy')

@section('title', 'Monthly Attendance Report')

@php
    $f = array_merge($filters ?? [], old() ?: []);
    $approvedChecked = old('approved_only', ($filters['approved_only'] ?? true) ? '1' : '0');
@endphp

@push('styles')
<style>
    .mar-page {
        min-height: calc(100vh - 5.5rem);
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 2.5rem 1rem 2rem;
        background: #5a5a5a;
    }
    .mar-dialog {
        width: min(640px, 100%);
        background: #fff;
        border: 1px solid #c8c8c8;
        border-radius: 2px;
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.35);
        overflow: hidden;
    }
    .mar-dialog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #e5e5e5;
        background: #fff;
    }
    .mar-dialog-header h1 {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
        color: #212529;
    }
    .mar-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 2px;
        color: #6c757d;
        text-decoration: none;
        font-size: 1.4rem;
        line-height: 1;
    }
    .mar-close:hover {
        background: #e9ecef;
        color: #212529;
    }
    .mar-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.85rem 1.5rem;
        padding: 1.1rem 1.15rem 0.35rem;
    }
    .mar-field {
        display: grid;
        grid-template-columns: 7.5rem minmax(0, 1fr);
        gap: 0.55rem;
        align-items: center;
    }
    .mar-field-full { grid-column: 1 / -1; }
    .mar-field label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
    }
    .mar-field input,
    .mar-field select {
        width: 100%;
        height: 34px;
        border: 1px solid #ced4da;
        border-radius: 2px;
        padding: 0 0.5rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .mar-check-row {
        grid-column: 1 / -1;
        display: grid;
        grid-template-columns: 7.5rem minmax(0, 1fr);
        gap: 0.55rem;
        align-items: center;
    }
    .mar-check-row label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .mar-check-wrap {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }
    .mar-check-wrap input[type="checkbox"] {
        width: 18px;
        height: 18px;
        accent-color: #714b67;
        cursor: pointer;
    }
    .mar-help {
        color: #868e96;
        font-size: 0.85rem;
        cursor: help;
    }
    .mar-footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.85rem 1.15rem 1.15rem;
    }
    .mar-btn-view {
        background: #2185d0 !important;
        border: 1px solid #1678c2 !important;
        color: #fff !important;
        font-weight: 700 !important;
        padding: 0.45rem 1.1rem !important;
        border-radius: 2px !important;
        cursor: pointer;
        font: inherit;
    }
    .mar-btn-view:hover { background: #1678c2 !important; }
    .mar-btn-secondary {
        background: #f1f3f5 !important;
        border: 1px solid #ced4da !important;
        color: #495057 !important;
        font-weight: 600 !important;
        padding: 0.45rem 1rem !important;
        border-radius: 2px !important;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        cursor: pointer;
        font: inherit;
    }
    .mar-btn-secondary:hover {
        background: #e9ecef !important;
        color: #212529 !important;
    }
    .mar-errors {
        margin: 0.75rem 1.15rem 0;
        padding: 0.55rem 0.75rem;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        border-radius: 2px;
        font-size: 0.9rem;
    }
    .mar-errors ul { margin: 0; padding-left: 1.1rem; }
    @media (max-width: 640px) {
        .mar-body { grid-template-columns: 1fr; }
        .mar-field, .mar-check-row { grid-template-columns: 1fr; gap: 0.25rem; }
    }
</style>
@endpush

@section('content')
<div class="mar-page">
    <div class="mar-dialog" role="dialog" aria-modal="true" aria-labelledby="mar-title">
        <div class="mar-dialog-header">
            <h1 id="mar-title">Monthly Attendance Report</h1>
            <a class="mar-close" href="{{ route('pharmacy.home') }}" title="Close" aria-label="Close">&times;</a>
        </div>

        @if ($errors->any())
            <div class="mar-errors">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="get" id="mar-form">
            <div class="mar-body">
                <div class="mar-field">
                    <label for="mar-month">Month</label>
                    <select id="mar-month" name="month" required>
                        @foreach ($months as $num => $label)
                            <option value="{{ $num }}" @selected((int) ($f['month'] ?? now()->month) === (int) $num)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mar-field">
                    <label for="mar-year">Year</label>
                    <input id="mar-year" type="number" name="year" value="{{ $f['year'] ?? now()->year }}" min="2000" max="2100" required>
                </div>

                <div class="mar-field mar-field-full">
                    <label for="mar-employee">Employee</label>
                    <select id="mar-employee" name="employee_id">
                        <option value=""></option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((string) ($f['employee_id'] ?? '') === (string) $employee->id)>{{ $employee->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mar-check-row">
                    <label for="mar-approved">
                        Approved Only?
                        <i class="fa fa-question-circle mar-help" title="When checked, only approved attendance lines are included in the report." aria-hidden="true"></i>
                    </label>
                    <div class="mar-check-wrap">
                        <input type="hidden" name="approved_only" value="0">
                        <input id="mar-approved" type="checkbox" name="approved_only" value="1" @checked(filter_var($approvedChecked, FILTER_VALIDATE_BOOLEAN))>
                    </div>
                </div>
            </div>

            <div class="mar-footer">
                <button type="submit" class="mar-btn-view" formaction="{{ route('monthly-attendance-report.view') }}">View</button>
                <button type="submit" class="mar-btn-secondary" formaction="{{ route('monthly-attendance-report.print') }}">Print</button>
                <a class="mar-btn-secondary" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
