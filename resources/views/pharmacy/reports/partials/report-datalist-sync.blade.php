@push('scripts')
<script>
(() => {
    const syncMaster = (input) => {
        const hidden = document.getElementById(input.getAttribute('data-rpt-master') || '');
        const list = document.getElementById(input.getAttribute('data-rpt-list') || '');
        if (!hidden || !list) {
            return;
        }
        const typed = String(input.value || '').trim().toLowerCase();
        if (!typed) {
            hidden.value = '';
            return;
        }
        const options = Array.from(list.querySelectorAll('option'));
        const exact = options.find((opt) => String(opt.value || '').trim().toLowerCase() === typed);
        hidden.value = exact ? (exact.getAttribute('data-id') || '') : '';
    };

    document.querySelectorAll('[data-rpt-master]').forEach((input) => {
        ['change', 'blur', 'input'].forEach((evt) => {
            input.addEventListener(evt, () => syncMaster(input));
        });
        syncMaster(input);
    });
})();
</script>
@endpush
