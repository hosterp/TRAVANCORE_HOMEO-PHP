@extends('layouts.pharmacy')

@section('title', ($item->exists ? $item->name : 'New').' — User')

@section('content')
@php $displayName = old('name', $item->name) ?: 'New'; @endphp
<div class="odoo-form-page">
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="odoo-btn-new" href="{{ route('masters.users.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.users.index') }}">Users</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if($item->exists && isset($position, $total) && $total > 0)
                <span class="odoo-pager-count">{{ $position }} / {{ $total }}</span>
                <div class="odoo-pager">
                    @if($prevId)
                        <a class="odoo-pager-btn" href="{{ route('masters.users.edit', $prevId) }}" title="Previous">‹</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">‹</span>
                    @endif
                    @if($nextId)
                        <a class="odoo-pager-btn" href="{{ route('masters.users.edit', $nextId) }}" title="Next">›</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">›</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.users.update', $item) : route('masters.users.store') }}"
          class="odoo-form-sheet-wrap"
          autocomplete="off">
        @csrf
        @if($item->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <h2 class="odoo-sheet-heading">User</h2>

            <div class="odoo-form-group-grid odoo-form-group-grid-2">
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="user_name">Name</label>
                    <input id="user_name" class="odoo-input" type="text" name="name" value="{{ old('name', $item->name) }}" required autofocus>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="user_email">Email (login)</label>
                    <input id="user_email" class="odoo-input" type="email" name="email" value="{{ old('email', $item->email) }}" required autocomplete="username">
                    <small class="odoo-field-help">Users log in with this email, not the name.</small>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="user_password">Login Password</label>
                    <div class="password-field">
                        <input id="user_password" class="odoo-input" type="password" name="password" {{ $item->exists ? '' : 'required' }} autocomplete="new-password" minlength="8" data-password-field="1">
                        <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                    </div>
                    <small class="odoo-field-help">
                        @if($item->exists)
                            Leave blank to keep the current login password. Minimum 8 characters when changing.
                        @else
                            Required for login. Minimum 8 characters.
                        @endif
                    </small>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="user_password_confirmation">Confirm Login Password</label>
                    <div class="password-field">
                        <input id="user_password_confirmation" class="odoo-input" type="password" name="password_confirmation" {{ $item->exists ? '' : 'required' }} autocomplete="new-password" minlength="8" data-password-field="1">
                        <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                    </div>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="user_staff_password">Staff Password</label>
                    <div class="password-field">
                        <input id="user_staff_password" class="odoo-input" type="password" name="staff_password" autocomplete="new-password" data-password-field="1">
                        <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                    </div>
                    <small class="odoo-field-help">Optional bill verification PIN. This is not the login password.</small>
                </div>
            </div>
        </div>

        <div class="odoo-form-footer">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('masters.users.index') }}">Back</a>
        </div>
    </form>
</div>
@endsection
