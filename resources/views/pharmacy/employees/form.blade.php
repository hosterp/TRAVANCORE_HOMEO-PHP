@extends('layouts.pharmacy')

@section('title', $employee->exists ? $employee->name : 'New Employee')

@push('styles')
<style>
    .emp-form-page .odoo-form-sheet { max-width: 1100px; }
    .emp-header-meta { display: grid; gap: 0.45rem; margin-top: 0.35rem; max-width: 420px; }
    .emp-header-meta .odoo-input { height: 34px; }
    .emp-main-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem 2.5rem;
        margin: 1.1rem 0 0.25rem;
    }
    .emp-main-grid .odoo-inline-field {
        display: grid;
        grid-template-columns: 120px minmax(0, 1fr);
        align-items: center;
        gap: 0.55rem;
        margin-bottom: 0.55rem;
    }
    .emp-main-grid .odoo-field-label { margin: 0; }
    .emp-resume-grid {
        display: grid;
        grid-template-columns: 1.2fr 0.8fr;
        gap: 1.5rem;
    }
    .emp-section-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 0.75rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .emp-exp-list { display: grid; gap: 0.75rem; }
    .emp-exp-row {
        display: grid;
        grid-template-columns: 150px minmax(0, 1fr) 36px;
        gap: 0.55rem;
        align-items: start;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #eef2f6;
    }
    .emp-exp-dates { display: grid; gap: 0.35rem; }
    .emp-exp-dates input { height: 32px; font-size: 0.85rem; }
    .emp-skill-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 120px 36px;
        gap: 0.45rem;
        margin-bottom: 0.45rem;
    }
    .emp-avatar-letter {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 2rem;
        font-weight: 800;
    }
    .emp-tab-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.85rem 1.5rem;
        max-width: 860px;
    }
    .emp-tab-grid .odoo-inline-field {
        display: grid;
        grid-template-columns: 130px minmax(0, 1fr);
        align-items: center;
        gap: 0.55rem;
    }
    .emp-empty-skills {
        color: #94a3b8;
        font-size: 0.9rem;
        margin-bottom: 0.75rem;
    }
    @media (max-width: 900px) {
        .emp-main-grid,
        .emp-resume-grid,
        .emp-tab-grid { grid-template-columns: 1fr; }
        .emp-exp-row { grid-template-columns: 1fr 36px; }
        .emp-exp-dates { grid-column: 1 / -1; }
    }
</style>
@endpush

@section('content')
@php
    $displayName = old('name', $employee->name) ?: 'New';
    $avatarColor = $employee->exists ? $employee->cardColor() : '#28a745';
@endphp
<div class="odoo-form-page emp-form-page">
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="odoo-btn-new" href="{{ route('employees.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('employees.index') }}">Employees</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
    </div>

    <form method="post"
          action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}"
          class="odoo-form-sheet-wrap"
          id="employee-form">
        @csrf
        @if ($employee->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <div class="odoo-sheet-header">
                <div class="odoo-sheet-title-block">
                    <input id="name"
                           class="odoo-title-input"
                           type="text"
                           name="name"
                           value="{{ old('name', $employee->name) }}"
                           placeholder="Employee Name"
                           required
                           autofocus>
                    <div class="emp-header-meta">
                        <input class="odoo-input"
                               type="text"
                               name="job_position"
                               value="{{ old('job_position', $employee->jobPositionDisplay()) }}"
                               placeholder="JOB POSITION">
                        <input class="odoo-input"
                               type="text"
                               name="tags"
                               value="{{ old('tags', $employee->tags) }}"
                               placeholder="Tags">
                    </div>
                    <div class="odoo-flag-row">
                        <label class="odoo-check">
                            <input type="checkbox" name="active" value="1" @checked(old('active', $employee->active ?? true))>
                            <span>Active</span>
                        </label>
                    </div>
                </div>
                <div class="odoo-avatar" style="background: {{ $avatarColor }}; border-color: {{ $avatarColor }};">
                    <div class="emp-avatar-letter" id="emp-avatar-letter">{{ $employee->exists ? $employee->initial() : 'A' }}</div>
                </div>
            </div>

            <div class="emp-main-grid">
                <div>
                    <div class="odoo-inline-field">
                        <label class="odoo-field-label" for="work_mobile">Work Mobile</label>
                        <input id="work_mobile" class="odoo-input" type="text" name="work_mobile" value="{{ old('work_mobile', $employee->workMobileDisplay()) }}">
                    </div>
                    <div class="odoo-inline-field">
                        <label class="odoo-field-label" for="work_phone">Work Phone</label>
                        <input id="work_phone" class="odoo-input" type="text" name="work_phone" value="{{ old('work_phone', $employee->work_phone) }}">
                    </div>
                    <div class="odoo-inline-field">
                        <label class="odoo-field-label" for="work_email">Work Email</label>
                        <input id="work_email" class="odoo-input" type="email" name="work_email" value="{{ old('work_email', $employee->workEmailDisplay()) }}">
                    </div>
                </div>
                <div>
                    <div class="odoo-inline-field">
                        <label class="odoo-field-label" for="department">Department</label>
                        <input id="department" class="odoo-input" type="text" name="department" value="{{ old('department', $employee->department) }}" list="dept-list">
                        <datalist id="dept-list">
                            <option value="Administration">
                            <option value="Sales">
                            <option value="Store">
                            <option value="Accounts">
                        </datalist>
                    </div>
                    <div class="odoo-inline-field">
                        <label class="odoo-field-label" for="job_position_main">Job Position</label>
                        <input id="job_position_main" class="odoo-input" type="text" value="{{ old('job_position', $employee->jobPositionDisplay()) }}" readonly tabindex="-1" onclick="document.querySelector('[name=job_position]').focus()">
                    </div>
                    <div class="odoo-inline-field">
                        <label class="odoo-field-label" for="manager_id">Manager</label>
                        <select id="manager_id" class="odoo-input" name="manager_id">
                            <option value="">—</option>
                            @foreach ($managers as $mgr)
                                <option value="{{ $mgr->id }}" @selected((string) old('manager_id', $employee->manager_id) === (string) $mgr->id)>{{ $mgr->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="odoo-inline-field">
                        <label class="odoo-field-label" for="coach_id">Coach</label>
                        <select id="coach_id" class="odoo-input" name="coach_id">
                            <option value="">—</option>
                            @foreach ($managers as $mgr)
                                <option value="{{ $mgr->id }}" @selected((string) old('coach_id', $employee->coach_id) === (string) $mgr->id)>{{ $mgr->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="odoo-notebook">
                <div class="odoo-notebook-headers">
                    <button type="button" class="odoo-notebook-tab is-active" data-tab="resume">Resume</button>
                    <button type="button" class="odoo-notebook-tab" data-tab="work">Work Information</button>
                    <button type="button" class="odoo-notebook-tab" data-tab="private">Private Information</button>
                    <button type="button" class="odoo-notebook-tab" data-tab="hr">HR Settings</button>
                </div>

                <div class="odoo-notebook-content odoo-tab-panel is-active" data-panel="resume">
                    <div class="emp-resume-grid">
                        <div>
                            <div class="emp-section-title">
                                <span>Resume</span>
                                <button type="button" class="odoo-add-line" id="add-experience" style="color:#2185d0;font-weight:700;">ADD</button>
                            </div>
                            <div class="emp-exp-list" id="experience-list">
                                @forelse ($experiences as $i => $exp)
                                    <div class="emp-exp-row">
                                        <div class="emp-exp-dates">
                                            <input class="odoo-input" type="date" name="experiences[{{ $i }}][date_start]" value="{{ $exp['date_start'] ?? '' }}">
                                            <input class="odoo-input" type="date" name="experiences[{{ $i }}][date_end]" value="{{ $exp['date_end'] ?? '' }}" title="Leave empty for Current">
                                        </div>
                                        <input class="odoo-input" type="text" name="experiences[{{ $i }}][description]" value="{{ $exp['description'] ?? '' }}" placeholder="Company / role">
                                        <button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button>
                                    </div>
                                @empty
                                    <div class="emp-exp-row">
                                        <div class="emp-exp-dates">
                                            <input class="odoo-input" type="date" name="experiences[0][date_start]" value="">
                                            <input class="odoo-input" type="date" name="experiences[0][date_end]" value="" title="Leave empty for Current">
                                        </div>
                                        <input class="odoo-input" type="text" name="experiences[0][description]" value="" placeholder="Company / role">
                                        <button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                        <div>
                            <div class="emp-section-title">
                                <span>Skills</span>
                                <button type="button" class="odoo-add-line" id="add-skill" style="color:#2185d0;font-weight:700;">Create new Skills</button>
                            </div>
                            <div id="skills-empty" class="emp-empty-skills" @if(count($skills)) style="display:none" @endif>
                                There are no skills defined.
                            </div>
                            <div id="skills-list">
                                @foreach ($skills as $i => $skill)
                                    <div class="emp-skill-row">
                                        <input class="odoo-input" type="text" name="skills[{{ $i }}][name]" value="{{ $skill['name'] ?? '' }}" placeholder="Skill">
                                        <input class="odoo-input" type="text" name="skills[{{ $i }}][level]" value="{{ $skill['level'] ?? '' }}" placeholder="Level">
                                        <button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="odoo-notebook-content odoo-tab-panel" data-panel="work" style="display:none">
                    <div class="emp-tab-grid">
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="company_name">Company</label>
                            <input id="company_name" class="odoo-input" type="text" name="company_name" value="{{ old('company_name', $employee->company_name) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="work_location">Work Location</label>
                            <input id="work_location" class="odoo-input" type="text" name="work_location" value="{{ old('work_location', $employee->work_location) }}">
                        </div>
                        <div class="odoo-inline-field" style="grid-column:1 / -1">
                            <label class="odoo-field-label" for="work_address">Work Address</label>
                            <input id="work_address" class="odoo-input" type="text" name="work_address" value="{{ old('work_address', $employee->work_address) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="timezone">Timezone</label>
                            <input id="timezone" class="odoo-input" type="text" name="timezone" value="{{ old('timezone', $employee->timezone) }}" placeholder="e.g. Asia/Kolkata">
                        </div>
                    </div>
                </div>

                <div class="odoo-notebook-content odoo-tab-panel" data-panel="private" style="display:none">
                    <div class="emp-tab-grid">
                        <div class="odoo-inline-field" style="grid-column:1 / -1">
                            <label class="odoo-field-label" for="private_street">Private Street</label>
                            <input id="private_street" class="odoo-input" type="text" name="private_street" value="{{ old('private_street', $employee->private_street) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="private_city">City</label>
                            <input id="private_city" class="odoo-input" type="text" name="private_city" value="{{ old('private_city', $employee->private_city) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="private_state">State</label>
                            <input id="private_state" class="odoo-input" type="text" name="private_state" value="{{ old('private_state', $employee->private_state) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="private_zip">ZIP</label>
                            <input id="private_zip" class="odoo-input" type="text" name="private_zip" value="{{ old('private_zip', $employee->private_zip) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="private_country">Country</label>
                            <input id="private_country" class="odoo-input" type="text" name="private_country" value="{{ old('private_country', $employee->private_country) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="private_email">Private Email</label>
                            <input id="private_email" class="odoo-input" type="email" name="private_email" value="{{ old('private_email', $employee->private_email) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="private_phone">Private Phone</label>
                            <input id="private_phone" class="odoo-input" type="text" name="private_phone" value="{{ old('private_phone', $employee->private_phone) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="emergency_contact">Emergency Contact</label>
                            <input id="emergency_contact" class="odoo-input" type="text" name="emergency_contact" value="{{ old('emergency_contact', $employee->emergency_contact) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="emergency_phone">Emergency Phone</label>
                            <input id="emergency_phone" class="odoo-input" type="text" name="emergency_phone" value="{{ old('emergency_phone', $employee->emergency_phone) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="gender">Gender</label>
                            <select id="gender" class="odoo-input" name="gender">
                                <option value="">—</option>
                                @foreach (['Male', 'Female', 'Other'] as $g)
                                    <option value="{{ $g }}" @selected(old('gender', $employee->gender) === $g)>{{ $g }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="birthday">Birthday</label>
                            <input id="birthday" class="odoo-input" type="date" name="birthday" value="{{ old('birthday', optional($employee->birthday)->format('Y-m-d')) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="marital_status">Marital Status</label>
                            <select id="marital_status" class="odoo-input" name="marital_status">
                                <option value="">—</option>
                                @foreach (['Single', 'Married', 'Widower', 'Divorced'] as $status)
                                    <option value="{{ $status }}" @selected(old('marital_status', $employee->marital_status) === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="children">Children</label>
                            <input id="children" class="odoo-input" type="number" min="0" max="20" name="children" value="{{ old('children', $employee->children) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="nationality">Nationality</label>
                            <input id="nationality" class="odoo-input" type="text" name="nationality" value="{{ old('nationality', $employee->nationality) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="identification_id">Identification No</label>
                            <input id="identification_id" class="odoo-input" type="text" name="identification_id" value="{{ old('identification_id', $employee->identification_id) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="passport_id">Passport No</label>
                            <input id="passport_id" class="odoo-input" type="text" name="passport_id" value="{{ old('passport_id', $employee->passport_id) }}">
                        </div>
                    </div>
                </div>

                <div class="odoo-notebook-content odoo-tab-panel" data-panel="hr" style="display:none">
                    <div class="emp-tab-grid">
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="employee_type">Employee Type</label>
                            <select id="employee_type" class="odoo-input" name="employee_type">
                                @foreach (['Employee', 'Student', 'Trainee', 'Contractor', 'Freelancer'] as $type)
                                    <option value="{{ $type }}" @selected(old('employee_type', $employee->employee_type ?? 'Employee') === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="badge_id">Badge ID</label>
                            <input id="badge_id" class="odoo-input" type="text" name="badge_id" value="{{ old('badge_id', $employee->badge_id) }}">
                        </div>
                        <div class="odoo-inline-field">
                            <label class="odoo-field-label" for="pin_code">PIN Code</label>
                            <input id="pin_code" class="odoo-input" type="text" name="pin_code" value="{{ old('pin_code', $employee->pin_code) }}">
                        </div>
                        <div class="odoo-inline-field" style="grid-column:1 / -1;align-items:start">
                            <label class="odoo-field-label" for="hr_notes">Notes</label>
                            <textarea id="hr_notes" class="odoo-input" name="hr_notes" rows="4" style="height:auto;padding:0.55rem 0.65rem">{{ old('hr_notes', $employee->hr_notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="odoo-form-footer">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('employees.index') }}">Discard</a>
            @if ($employee->exists)
                <button class="btn-ghost" type="submit" form="employee-delete-form" onclick="return confirm('Delete this employee?')">Delete</button>
            @endif
        </div>
    </form>

    @if ($employee->exists)
        <form id="employee-delete-form" method="post" action="{{ route('employees.destroy', $employee) }}" style="display:none">
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var tabs = document.querySelectorAll('.odoo-notebook-tab[data-tab]');
    var panels = document.querySelectorAll('.odoo-tab-panel[data-panel]');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var key = tab.getAttribute('data-tab');
            tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
            panels.forEach(function (panel) {
                var active = panel.getAttribute('data-panel') === key;
                panel.classList.toggle('is-active', active);
                panel.style.display = active ? 'block' : 'none';
            });
        });
    });

    var nameInput = document.getElementById('name');
    var avatar = document.getElementById('emp-avatar-letter');
    if (nameInput && avatar) {
        nameInput.addEventListener('input', function () {
            var v = (nameInput.value || '').trim();
            avatar.textContent = v ? v.charAt(0).toUpperCase() : '?';
        });
    }

    var jobMain = document.getElementById('job_position_main');
    var jobHeader = document.querySelector('input[name="job_position"]');
    if (jobMain && jobHeader) {
        jobHeader.addEventListener('input', function () { jobMain.value = jobHeader.value; });
    }

    var expList = document.getElementById('experience-list');
    var expIndex = expList ? expList.querySelectorAll('.emp-exp-row').length : 0;
    document.getElementById('add-experience')?.addEventListener('click', function () {
        var row = document.createElement('div');
        row.className = 'emp-exp-row';
        row.innerHTML =
            '<div class="emp-exp-dates">' +
            '<input class="odoo-input" type="date" name="experiences[' + expIndex + '][date_start]" value="">' +
            '<input class="odoo-input" type="date" name="experiences[' + expIndex + '][date_end]" value="" title="Leave empty for Current">' +
            '</div>' +
            '<input class="odoo-input" type="text" name="experiences[' + expIndex + '][description]" value="" placeholder="Company / role">' +
            '<button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button>';
        expList.appendChild(row);
        expIndex++;
    });

    var skillList = document.getElementById('skills-list');
    var skillsEmpty = document.getElementById('skills-empty');
    var skillIndex = skillList ? skillList.querySelectorAll('.emp-skill-row').length : 0;
    function refreshSkillsEmpty() {
        if (!skillsEmpty || !skillList) return;
        skillsEmpty.style.display = skillList.querySelectorAll('.emp-skill-row').length ? 'none' : 'block';
    }
    document.getElementById('add-skill')?.addEventListener('click', function () {
        var row = document.createElement('div');
        row.className = 'emp-skill-row';
        row.innerHTML =
            '<input class="odoo-input" type="text" name="skills[' + skillIndex + '][name]" value="" placeholder="Skill">' +
            '<input class="odoo-input" type="text" name="skills[' + skillIndex + '][level]" value="" placeholder="Level">' +
            '<button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button>';
        skillList.appendChild(row);
        skillIndex++;
        refreshSkillsEmpty();
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-remove-row');
        if (!btn) return;
        var row = btn.closest('.emp-exp-row, .emp-skill-row');
        if (row) row.remove();
        refreshSkillsEmpty();
    });
})();
</script>
@endpush
