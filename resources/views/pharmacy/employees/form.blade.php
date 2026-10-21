@extends('layouts.pharmacy')

@section('title', $employee->exists ? 'Edit Employee' : 'New Employee')

@section('content')
<div class="list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $employee->exists ? 'Edit Employee' : 'New Employee' }}</h1>
        </div>
        <a class="btn-ghost" href="{{ route('employees.index') }}">Back</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel form-panel">
        <form method="post" action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}">
            @csrf
            @if ($employee->exists) @method('PUT') @endif

            <div class="form-row">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $employee->name) }}" required>
            </div>
            <div class="form-row">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $employee->email) }}">
            </div>
            <div class="form-row">
                <label for="phone">Phone</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $employee->phone) }}">
            </div>
            <div class="form-row">
                <label for="department">Department</label>
                <input id="department" type="text" name="department" value="{{ old('department', $employee->department) }}" list="dept-list" placeholder="e.g. Administration">
                <datalist id="dept-list">
                    <option value="Administration">
                    <option value="Sales">
                    <option value="Store">
                    <option value="Accounts">
                </datalist>
            </div>
            <div class="form-row">
                <label for="job_title">Job Title</label>
                <input id="job_title" type="text" name="job_title" value="{{ old('job_title', $employee->job_title) }}">
            </div>
            <div class="form-row checkboxes">
                <label><input type="checkbox" name="active" value="1" @checked(old('active', $employee->active ?? true))> Active</label>
            </div>

            <div class="actions">
                <button type="submit" class="btn-primary">Save</button>
                <a class="btn-ghost" href="{{ route('employees.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
