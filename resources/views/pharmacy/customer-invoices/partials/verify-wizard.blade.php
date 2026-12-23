{{-- Verify by staff password: password owner is written to Verified By. --}}
@php
    $wizardId = $wizardId ?? 'verify-password-wizard';
    $formId = $formId ?? 'verify-password-form';
    $action = $action ?? '#';
    $returnPrefix = $returnPrefix ?? '';
@endphp
<div class="pay-modal" id="{{ $wizardId }}" hidden aria-hidden="true">
    <div class="pay-modal-backdrop js-close-{{ $wizardId }}"></div>
    <div class="pay-modal-dialog pay-modal-dialog-sm" role="dialog" aria-modal="true" aria-labelledby="{{ $wizardId }}-title">
        <div class="pay-modal-header">
            <h2 id="{{ $wizardId }}-title">Verify Invoice</h2>
            <button type="button" class="pay-modal-close js-close-{{ $wizardId }}" aria-label="Close">&times;</button>
        </div>
        <form method="post" action="{{ $action }}" id="{{ $formId }}" class="pay-modal-body">
            @csrf
            <input type="hidden" name="staff_name" value="">
            @if ($returnPrefix !== '')
                <input type="hidden" name="return_prefix" value="{{ $returnPrefix }}">
            @endif
            <div class="pay-modal-field">
                <label for="{{ $wizardId }}-password">Staff Password</label>
                <div class="password-field">
                    <input
                        type="password"
                        name="password"
                        id="{{ $wizardId }}-password"
                        class="pay-modal-input"
                        placeholder="Enter staff password"
                        autocomplete="current-password"
                        data-password-field="1"
                        required
                        autofocus
                    >
                    <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                </div>
                <p class="pay-modal-hint" style="margin:0.35rem 0 0;font-size:0.85rem;color:#64748b;">
                    The person for this password is saved as Verified By.
                </p>
            </div>
            <div class="pay-modal-footer pay-modal-footer-start">
                <button type="submit" class="btn-primary">Verify</button>
                <button type="button" class="btn-ghost js-close-{{ $wizardId }}">Cancel</button>
            </div>
        </form>
    </div>
</div>
