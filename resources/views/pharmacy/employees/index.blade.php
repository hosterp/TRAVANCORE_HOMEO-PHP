@extends('layouts.pharmacy')

@section('title', 'Employees')

@push('styles')
<style>
    .emp-page { padding: 0.75rem 1rem 1.5rem; }
    .emp-cp {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-bottom: 0.85rem;
    }
    .emp-btn-new {
        background: #2185d0;
        color: #fff !important;
        border: 1px solid #1678c2;
        border-radius: 2px;
        padding: 0.4rem 0.95rem;
        font-weight: 700;
        text-decoration: none;
    }
    .emp-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: #212529;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .emp-search {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        border: 1px solid #ced4da;
        background: #fff;
        border-radius: 2px;
        padding: 0.25rem 0.55rem;
        min-width: 220px;
    }
    .emp-search input {
        border: 0;
        outline: 0;
        width: 100%;
        font: inherit;
        height: 28px;
    }
    .emp-pager { color: #64748b; font-weight: 600; font-size: 0.9rem; }
    .emp-layout {
        display: grid;
        grid-template-columns: 220px minmax(0, 1fr);
        gap: 0.85rem;
        align-items: start;
    }
    .emp-side {
        background: #fff;
        border: 1px solid #d0d5d9;
        border-radius: 2px;
        overflow: hidden;
    }
    .emp-side-head {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.65rem 0.75rem;
        font-weight: 800;
        font-size: 0.85rem;
        text-transform: uppercase;
        border-bottom: 1px solid #e9ecef;
        color: #6f42c1;
    }
    .emp-side a {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem 0.75rem;
        color: #212529;
        text-decoration: none;
        border-bottom: 1px solid #f1f3f5;
        font-size: 0.92rem;
    }
    .emp-side a:hover,
    .emp-side a.is-active {
        background: #f0f7fc;
        color: #1678c2;
        font-weight: 700;
    }
    .emp-side .count {
        color: #6c757d;
        font-size: 0.8rem;
    }
    .emp-kanban {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 0.85rem;
    }
    .emp-card {
        background: #fff;
        border: 1px solid #d0d5d9;
        border-radius: 2px;
        padding: 0.85rem;
        text-decoration: none;
        color: inherit;
        box-shadow: 0 1px 2px rgba(0,0,0,.06);
        display: grid;
        grid-template-columns: 56px minmax(0, 1fr);
        gap: 0.7rem;
        align-items: start;
    }
    .emp-card:hover { border-color: #2185d0; box-shadow: 0 2px 8px rgba(33,133,208,.18); }
    .emp-avatar {
        width: 56px;
        height: 56px;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-weight: 800;
        font-size: 1.4rem;
    }
    .emp-name { font-weight: 700; color: #212529; margin-bottom: 0.15rem; }
    .emp-meta { font-size: 0.82rem; color: #6c757d; line-height: 1.35; word-break: break-word; }
    .emp-empty {
        grid-column: 1 / -1;
        text-align: center;
        color: #94a3b8;
        padding: 2rem;
        background: #fff;
        border: 1px dashed #ced4da;
    }
    @media (max-width: 800px) {
        .emp-layout { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
@php
    $from = $employees->firstItem() ?? 0;
    $to = $employees->lastItem() ?? 0;
    $total = $employees->total();
@endphp
<div class="emp-page">
    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif

    <div class="emp-cp">
        <a class="emp-btn-new" href="{{ route('employees.create') }}">New</a>
        <span class="emp-title"><i class="fa fa-cog" aria-hidden="true"></i> Employees</span>
        <form method="get" class="emp-search" role="search">
            @if ($department !== '')
                <input type="hidden" name="department" value="{{ $department }}">
            @endif
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $q }}" placeholder="SEARCH..." autocomplete="off">
        </form>
        <span class="emp-pager">{{ $from }}-{{ $to }} / {{ $total }}</span>
    </div>

    <div class="emp-layout">
        <aside class="emp-side">
            <div class="emp-side-head"><i class="fa fa-sitemap"></i> Department</div>
            <a href="{{ route('employees.index', array_filter(['q' => $q ?: null])) }}" class="{{ $department === '' ? 'is-active' : '' }}">
                <span>All</span>
            </a>
            @foreach ($departments as $dept)
                <a
                    href="{{ route('employees.index', array_filter(['department' => $dept->department, 'q' => $q ?: null])) }}"
                    class="{{ $department === $dept->department ? 'is-active' : '' }}"
                >
                    <span>{{ $dept->department }}</span>
                    <span class="count">{{ $dept->total }}</span>
                </a>
            @endforeach
        </aside>

        <div class="emp-kanban">
            @forelse ($employees as $employee)
                <a class="emp-card" href="{{ route('employees.edit', $employee) }}">
                    <div class="emp-avatar" style="background: {{ $employee->cardColor() }}">{{ $employee->initial() }}</div>
                    <div>
                        <div class="emp-name">{{ $employee->name }}</div>
                        <div class="emp-meta">{{ $employee->workEmailDisplay() ?: '—' }}</div>
                        <div class="emp-meta">{{ $employee->workMobileDisplay() }}</div>
                    </div>
                </a>
            @empty
                <div class="emp-empty">No employees yet. Click <strong>New</strong> to add one.</div>
            @endforelse
        </div>
    </div>

    @if ($employees->hasPages())
        <div style="margin-top:1rem;">{{ $employees->links() }}</div>
    @endif
</div>
@endsection
