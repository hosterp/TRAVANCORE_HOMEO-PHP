{{-- Shared staff-password wizard for Hold / Cancel header actions --}}
@php
    $wizardId = $wizardId ?? 'staff-password-wizard';
    $title = $title ?? 'Staff Password';
    $formId = $formId ?? 'staff-password-form';
    $action = $action ?? '#';
    $submitLabel = $submitLabel ?? 'Submit';
@endphp
<div class="pay-modal" id="{{ $wizardId }}" hidden aria-hidden="true">
    <div class="pay-modal-backdrop js-close-{{ $wizardId }}"></div>
    <div class="pay-modal-dialog pay-modal-dialog-sm" role="dialog" aria-modal="true" aria-labelledby="{{ $wizardId }}-title">
        <div class="pay-modal-header">
            <h2 id="{{ $wizardId }}-title">{{ $title }}</h2>
            <button type="button" class="pay-modal-close js-close-{{ $wizardId }}" aria-label="Close">&times;</button>
        </div>
        <form method="post" action="{{ $action }}" id="{{ $formId }}" class="pay-modal-body">
            @csrf
            <div class="pay-modal-field">
                <label for="{{ $wizardId }}-password">Staff Password</label>
                <div class="password-field">
                    <input
                        type="password"
                        name="password"
                        id="{{ $wizardId }}-password"
                        class="pay-modal-input"
                        placeholder="Enter password"
                        autocomplete="new-password"
                        data-no-uppercase
                        data-password-field="1"
                        required
                    >
                    <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                </div>
                @error('password')
                    <p class="pay-modal-error" style="color:#b91c1c;margin:0.4rem 0 0;font-size:0.85rem;">{{ $message }}</p>
                @enderror
            </div>
            <div class="pay-modal-footer pay-modal-footer-start">
                <button type="submit" class="btn-primary">{{ $submitLabel }}</button>
                <button type="button" class="btn-ghost js-close-{{ $wizardId }}">Cancel</button>
            </div>
        </form>
    </div>
</div>
