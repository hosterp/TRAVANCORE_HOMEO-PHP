@extends('layouts.pharmacy')

@section('title', $title)

@section('content')
<div class="list-page invoice-list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $title }}</h1>
            <p class="list-page-subtitle">{{ $subtitle }}</p>
        </div>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Number</th>
                    <th>Date</th>
                    <th>Partner</th>
                    <th class="num">Amount</th>
                    <th>State</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td colspan="5" class="empty-row">No {{ strtolower($title) }} records yet.</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
