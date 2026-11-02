{{-- Odoo-style verify: staff name + password --}}
@php
    $wizardId = $wizardId ?? 'verify-password-wizard';
    $formId = $formId ?? 'verify-password-form';
    $action = $action ?? '#';
    $staffUsers = $staffUsers ?? \App\Models\User::query()->orderBy('name')->get(['id', 'name']);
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
            <div class="pay-modal-field">
                <label for="{{ $wizardId }}-staff-name">Staff Name</label>
                <input
                    type="text"
                    name="staff_name"
                    id="{{ $wizardId }}-staff-name"
                    class="pay-modal-input"
                    list="{{ $wizardId }}-staff-list"
                    placeholder="Enter staff name"
                    autocomplete="username"
                    required
                    value="{{ old('staff_name', auth()->user()?->name) }}"
                >
                <datalist id="{{ $wizardId }}-staff-list">
                    @foreach ($staffUsers as $staff)
                        <option value="{{ $staff->name }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="pay-modal-field">
                <label for="{{ $wizardId }}-password">Password</label>
                <input
                    type="password"
                    name="password"
                    id="{{ $wizardId }}-password"
                    class="pay-modal-input"
                    placeholder="Enter password"
                    autocomplete="current-password"
                    required
                >
            </div>
            <div class="pay-modal-footer pay-modal-footer-start">
                <button type="submit" class="btn-primary">Verify</button>
                <button type="button" class="btn-ghost js-close-{{ $wizardId }}">Cancel</button>
            </div>
        </form>
    </div>
</div>
