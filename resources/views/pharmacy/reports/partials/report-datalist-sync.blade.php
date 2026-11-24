@push('styles')
<style>
.rpt-date-wrap {
    position: relative;
    display: block;
    width: 100%;
}
.rpt-date-wrap .rpt-date-input {
    width: 100%;
    padding-right: 2.35rem !important;
    box-sizing: border-box;
}
.rpt-date-wrap .rpt-date-native {
    position: absolute;
    opacity: 0;
    pointer-events: none;
    width: 1px;
    height: 1px;
    left: 0;
    bottom: 0;
    border: 0;
    padding: 0;
    margin: 0;
}
.rpt-date-wrap .rpt-date-cal-btn {
    position: absolute;
    top: 50%;
    right: 0.2rem;
    transform: translateY(-50%);
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: 4px;
    background: transparent;
    color: #475569;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.rpt-date-wrap .rpt-date-cal-btn:hover {
    background: rgba(15, 23, 42, 0.06);
    color: #0f172a;
}
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/pharmacy/report-date-picker.js') }}?v={{ @filemtime(public_path('js/pharmacy/report-date-picker.js')) ?: time() }}"></script>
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
