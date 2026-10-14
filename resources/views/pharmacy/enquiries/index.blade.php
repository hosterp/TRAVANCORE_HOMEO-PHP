@extends('layouts.pharmacy')

@section('title', 'Enquiry')

@section('content')
<div class="list-page invoice-list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Enquiry</h1>
            <p class="list-page-subtitle">{{ $enquiries->total() }} record{{ $enquiries->total() === 1 ? '' : 's' }}</p>
        </div>
        <a class="btn-primary btn-new" href="{{ route('enquiries.create') }}">
            <i class="fa fa-plus"></i>
            New Enquiry
        </a>
    </div>

    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Phone Number</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($enquiries as $enquiry)
                    <tr
                        class="ci-clickable-row"
                        data-href="{{ route('enquiries.edit', $enquiry) }}"
                        tabindex="0"
                        role="link"
                        aria-label="Open enquiry {{ $enquiry->displayNumber() }}"
                    >
                        <td>{{ optional($enquiry->enquiry_date)->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $enquiry->customer?->name ?: '—' }}</td>
                        <td>{{ $enquiry->phone_number ?: '—' }}</td>
                        <td>{{ $enquiry->address ?: '—' }}</td>
                        <td>{{ ucfirst((string) $enquiry->state) }}</td>
                        <td class="actions-col">
                            <a class="btn-ghost btn-sm" href="{{ route('enquiries.edit', $enquiry) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-row">No enquiry records yet.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($enquiries->hasPages())
            <div class="list-pagination">{{ $enquiries->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.ci-clickable-row[data-href]').forEach(function (row) {
    row.addEventListener('click', function (e) {
        if (e.target.closest('a, button')) {
            return;
        }
        window.location.href = row.getAttribute('data-href');
    });
    row.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            window.location.href = row.getAttribute('data-href');
        }
    });
});
</script>
@endpush
