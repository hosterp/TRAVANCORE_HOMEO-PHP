@props([
    'invoice',
    'show' => true,
    'showNow' => false,
])

@if ($show && $invoice && $invoice->exists)
    <style>
        .btn-discard-changes { border: 1px solid #dc2626; color: #dc2626; background: #fff; padding: .35rem .75rem; border-radius: .375rem; font-weight: 600; cursor: pointer; display: none; }
        .btn-discard-changes:hover { background: #fef2f2; }
    </style>
    <button type="submit" form="discard-changes-form" class="btn-discard-changes js-discard-changes" id="btn-discard-changes" @if ($showNow) style="display:inline-block" @endif>Discard Changes</button>
@endif
