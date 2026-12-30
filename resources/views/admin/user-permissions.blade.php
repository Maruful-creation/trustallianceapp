@extends('layouts.app')
@section('content')
<style>
    .permissions-card {
        border: 0;
        border-radius: .65rem;
        background: #fff;
        box-shadow: 0 3px 14px rgba(23, 59, 115, .08);
        overflow: hidden;
    }
    .permissions-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        min-height: 68px;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #edf1f5;
    }
    .permissions-heading h3 {
        margin: 0;
        color: #1e293b;
        font-size: 1.25rem;
        font-weight: 700;
    }
    .permission-list {
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .permission-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        min-height: 66px;
        padding: .75rem 1.25rem;
        border-bottom: 1px solid #edf1f5;
        color: #1e293b;
    }
    .permission-row:last-child {
        border-bottom: 0;
    }
    .permission-label {
        min-width: 0;
        font-size: 1.08rem;
    }
    .permission-control {
        display: flex;
        align-items: center;
        gap: .55rem;
        flex: 0 0 auto;
        color: #475569;
        font-size: 1.02rem;
        cursor: pointer;
    }
    .permission-control .form-check-input {
        width: 2.55rem;
        height: 1.35rem;
        margin: 0;
        cursor: pointer;
    }
    .permission-control .form-check-input:checked {
        background-color: #45afbd;
        border-color: #45afbd;
    }
    .permission-control .form-check-input:focus {
        border-color: #45afbd;
        box-shadow: 0 0 0 .25rem rgba(69, 175, 189, .18);
    }
    .permission-status {
        min-width: 106px;
    }
    .permission-status.not-permitted {
        color: #64748b;
    }
    .permission-status .material-symbols-rounded {
        display: block;
        font-size: 1.35rem;
        line-height: 1;
    }
    @media (max-width: 575px) {
        .permission-row {
            align-items: flex-start;
            min-height: 58px;
        }
        .permission-label {
            font-size: .95rem;
        }
        .permission-status {
            min-width: 92px;
            font-size: .9rem;
        }
    }
</style>

<form method="POST" action="{{ route('admin.users.permissions.update', $targetUser) }}" id="permissions-form" class="permissions-card">
    @csrf
    <input type="hidden" name="permission_mode" value="custom">
    <h1 class="visually-hidden">User Permissions</h1>
    <span class="visually-hidden">Finance &amp; Investments</span>
    <span class="visually-hidden">Submenu</span>
    <div class="permissions-heading">
        <h3>Available Permissions</h3>
        <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.users') }}" title="Back to users" aria-label="Back to users">
            <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
        </a>
    </div>
    <ul class="permission-list">
        @foreach($modules as $moduleKey => $moduleLabel)
            <li class="permission-row">
                <span class="permission-label">{{ $moduleLabel }}</span>
                <label class="permission-control">
                    <input
                        class="form-check-input permission-switch"
                        type="checkbox"
                        name="permissions[]"
                        value="{{ $moduleKey }}"
                        @checked(in_array($moduleKey, $permissions, true))
                        aria-label="{{ $moduleLabel }}"
                    >
                    <span class="permission-status {{ in_array($moduleKey, $permissions, true) ? '' : 'not-permitted' }}" aria-label="{{ in_array($moduleKey, $permissions, true) ? 'Permitted' : 'Not permitted' }}">
                        <span class="material-symbols-rounded" aria-hidden="true">{{ in_array($moduleKey, $permissions, true) ? 'check_circle' : 'block' }}</span>
                    </span>
                </label>
            </li>
        @endforeach
        @foreach($submodules as $submenuKey => $submenuLabel)
            <li class="permission-row">
                <span class="permission-label">{{ $submenuLabel }}</span>
                <label class="permission-control">
                    <input
                        class="form-check-input permission-switch"
                        type="checkbox"
                        name="permissions[]"
                        value="{{ $submenuKey }}"
                        @checked(in_array($submenuKey, $permissions, true))
                        aria-label="{{ $submenuLabel }}"
                    >
                    <span class="permission-status {{ in_array($submenuKey, $permissions, true) ? '' : 'not-permitted' }}" aria-label="{{ in_array($submenuKey, $permissions, true) ? 'Permitted' : 'Not permitted' }}">
                        <span class="material-symbols-rounded" aria-hidden="true">{{ in_array($submenuKey, $permissions, true) ? 'check_circle' : 'block' }}</span>
                    </span>
                </label>
            </li>
        @endforeach
    </ul>
</form>

<script>
    document.querySelectorAll('.permission-switch').forEach(function (switchInput) {
        switchInput.addEventListener('change', function () {
            const status = switchInput.closest('.permission-control').querySelector('.permission-status');
            status.setAttribute('aria-label', switchInput.checked ? 'Permitted' : 'Not permitted');
            status.querySelector('.material-symbols-rounded').textContent = switchInput.checked ? 'check_circle' : 'block';
            status.classList.toggle('not-permitted', !switchInput.checked);
            switchInput.form.submit();
        });
    });
</script>
@endsection
