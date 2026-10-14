@push('styles')
<style>
    tr.invoice-line-row.is-highlighted-line td,
    tr.is-highlighted-line td {
        background: #fef08a !important;
        box-shadow: inset 0 0 0 2px #eab308;
    }
    tr.invoice-line-row.is-highlighted-line input,
    tr.invoice-line-row.is-highlighted-line select,
    tr.is-highlighted-line input,
    tr.is-highlighted-line select {
        background: #fefce8 !important;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var params = new URLSearchParams(window.location.search);
    var lineId = params.get('highlight_line');
    var stockId = params.get('highlight_stock');
    var lineUid = params.get('highlight_uid');
    var row = null;

    function findRow(attr, value) {
        if (!value) {
            return null;
        }
        return document.querySelector('tr[' + attr + '="' + String(value).replace(/"/g, '') + '"]');
    }

    if (lineId) {
        row = findRow('data-line-id', lineId);
    }
    if (!row && stockId) {
        row = findRow('data-entry-stock-id', stockId);
    }
    if (!row && lineUid) {
        row = findRow('data-line-uid', lineUid);
    }
    if (!row) {
        return;
    }

    row.classList.add('is-highlighted-line');
    try {
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } catch (e) {
        row.scrollIntoView(true);
    }
})();
</script>
@endpush
