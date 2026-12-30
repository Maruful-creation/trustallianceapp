@extends('layouts.app')
@section('content')
@php
    $groupIcons = [
        'Dashboard & Approvals' => 'space_dashboard',
        'Membership' => 'groups',
        'Share Capital' => 'account_balance',
        'Finance & Investments' => 'payments',
        'Governance' => 'how_to_vote',
        'Reports' => 'analytics',
    ];
@endphp
<style>
    .permissions-page { display:grid; gap:1.15rem; }
    .permissions-card { border:1px solid #e6ebf2; border-radius:.85rem; background:#fff; box-shadow:0 6px 22px rgba(23,59,115,.055); }
    .permissions-profile { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:1.2rem 1.35rem; }
    .permissions-profile-main { display:flex; align-items:center; gap:1rem; min-width:0; }
    .permissions-avatar { display:flex; align-items:center; justify-content:center; flex:0 0 52px; width:52px; height:52px; border-radius:16px; background:#eaf2ff; color:#1d4ed8; font-size:1.35rem; font-weight:800; }
    .permissions-profile h1 { margin:0; color:#172b4d; font-size:1.25rem; font-weight:750; }
    .permissions-profile-meta { margin-top:.2rem; color:#64748b; font-size:.9rem; overflow-wrap:anywhere; }
    .permissions-profile-actions { display:flex; align-items:center; gap:.7rem; }
    .permissions-account-badge { display:inline-flex; align-items:center; gap:.35rem; padding:.35rem .65rem; border-radius:99px; background:#eff6ff; color:#1d4ed8; font-size:.78rem; font-weight:700; white-space:nowrap; }
    .permissions-account-badge .material-symbols-rounded { font-size:1rem; }
    .permissions-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem; }
    .permissions-stat { display:flex; align-items:center; gap:.85rem; padding:1rem 1.15rem; }
    .permissions-stat-icon { display:flex; align-items:center; justify-content:center; width:42px; height:42px; flex:0 0 42px; border-radius:13px; background:#f0f5ff; color:#2563eb; }
    .permissions-stat-icon .material-symbols-rounded { font-size:1.35rem; }
    .permissions-stat-label { color:#64748b; font-size:.8rem; font-weight:600; }
    .permissions-stat-value { color:#172b4d; font-size:1.05rem; font-weight:750; }
    .permissions-toolbar { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem; }
    .permissions-toolbar-title h2 { margin:0; color:#172b4d; font-size:1.05rem; font-weight:750; }
    .permissions-toolbar-title p { margin:.2rem 0 0; color:#64748b; font-size:.84rem; }
    .permissions-filters { display:flex; gap:.6rem; width:min(100%,520px); }
    .permissions-search-wrap { position:relative; flex:1 1 250px; }
    .permissions-search-wrap .material-symbols-rounded { position:absolute; top:50%; left:.75rem; transform:translateY(-50%); color:#94a3b8; font-size:1.2rem; pointer-events:none; }
    .permissions-search { padding-left:2.4rem; border-color:#dbe4f0; border-radius:.6rem; }
    .permissions-group-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem; }
    .permission-group-card { min-width:0; overflow:hidden; }
    .permission-group-heading { display:flex; align-items:center; gap:.75rem; padding:1rem 1.1rem; border-bottom:1px solid #edf1f6; }
    .permission-group-icon { display:flex; align-items:center; justify-content:center; width:38px; height:38px; flex:0 0 38px; border-radius:12px; background:#f0f5ff; color:#2563eb; }
    .permission-group-icon .material-symbols-rounded { font-size:1.3rem; }
    .permission-group-heading h3 { margin:0; color:#1e293b; font-size:.96rem; font-weight:750; }
    .permission-group-heading small { display:block; margin-top:.12rem; color:#8290a3; font-size:.76rem; }
    .permission-list { margin:0; padding:0; list-style:none; }
    .permission-row { display:flex; align-items:center; justify-content:space-between; gap:.8rem; min-height:56px; padding:.7rem 1.1rem; border-bottom:1px solid #f0f3f7; }
    .permission-row:last-child { border-bottom:0; }
    .permission-row[hidden], .permission-group-card[hidden] { display:none !important; }
    .permission-label { min-width:0; color:#334155; font-size:.9rem; font-weight:550; }
    .permission-control { display:flex; align-items:center; gap:.55rem; flex:0 0 auto; margin:0; cursor:pointer; }
    .permission-control .form-check-input { width:2.25rem; height:1.2rem; margin:0; cursor:pointer; }
    .permission-control .form-check-input:checked { background-color:#45afbd; border-color:#45afbd; }
    .permission-control .form-check-input:focus { border-color:#45afbd; box-shadow:0 0 0 .22rem rgba(69,175,189,.18); }
    .permission-status { display:flex; align-items:center; justify-content:center; width:25px; height:25px; color:#20a36a; }
    .permission-status.not-permitted { color:#a0aab8; }
    .permission-status .material-symbols-rounded { font-size:1.25rem; line-height:1; }
    .posting-card { overflow:hidden; }
    .posting-card .permission-row { min-height:62px; }
    .permission-empty { display:none; padding:1.5rem; border:1px dashed #dbe4f0; border-radius:.75rem; color:#64748b; text-align:center; }
    .permission-empty.visible { display:block; }
    @media (max-width:767px) {
        .permissions-profile { align-items:flex-start; }
        .permissions-profile-main { align-items:flex-start; gap:.75rem; }
        .permissions-avatar { width:44px; height:44px; flex-basis:44px; border-radius:13px; }
        .permissions-profile h1 { font-size:1.1rem; }
        .permissions-profile-actions { gap:.4rem; }
        .permissions-account-badge { display:none; }
        .permissions-summary { gap:.65rem; }
        .permissions-stat { gap:.6rem; padding:.8rem; }
        .permissions-stat-icon { width:36px; height:36px; flex-basis:36px; }
        .permissions-group-grid { grid-template-columns:minmax(0,1fr); }
        .permissions-filters { width:100%; }
    }
    @media (max-width:420px) {
        .permissions-summary { grid-template-columns:minmax(0,1fr); }
        .permissions-toolbar { align-items:stretch; }
        .permission-row { padding:.65rem .8rem; }
    }
</style>

<form method="POST" action="{{ route('admin.users.permissions.update', $targetUser) }}" id="permissions-form" class="permissions-page">
    @csrf
    <input type="hidden" name="permission_mode" value="custom">
    <input type="hidden" name="permissions_page" value="1">
    @foreach(array_diff($postPermissions, array_keys($postPermissionOptions)) as $postPermission)
        <input type="hidden" name="post_permissions[]" value="{{ $postPermission }}">
    @endforeach

    <header class="permissions-card permissions-profile">
        <div class="permissions-profile-main">
            <span class="permissions-avatar" aria-hidden="true">{{ strtoupper(mb_substr($targetUser->name, 0, 1)) }}</span>
            <div class="min-w-0">
                <h1>User Permissions</h1>
                <div class="permissions-profile-meta">{{ $targetUser->name }} <span aria-hidden="true">·</span> {{ $targetUser->email }}</div>
            </div>
        </div>
        <div class="permissions-profile-actions">
            <span class="permissions-account-badge"><span class="material-symbols-rounded" aria-hidden="true">person</span>{{ $targetUser->role }}</span>
            <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.users') }}" title="Back to users" aria-label="Back to users">
                <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
            </a>
        </div>
    </header>

    <div class="permissions-summary">
        <div class="permissions-card permissions-stat">
            <span class="permissions-stat-icon"><span class="material-symbols-rounded" aria-hidden="true">verified_user</span></span>
            <div><div class="permissions-stat-label">Modules permitted</div><div class="permissions-stat-value">{{ $enabledPermissionCount }} of {{ count($permissionOptions) }}</div></div>
        </div>
        <div class="permissions-card permissions-stat">
            <span class="permissions-stat-icon"><span class="material-symbols-rounded" aria-hidden="true">task_alt</span></span>
            <div><div class="permissions-stat-label">Posting &amp; approval access</div><div class="permissions-stat-value">{{ count(array_intersect(array_keys($postPermissionOptions), $postPermissions)) }} of {{ count($postPermissionOptions) }} enabled</div></div>
        </div>
    </div>

    <section aria-labelledby="available-permissions-heading">
        <div class="permissions-toolbar mb-3">
            <div class="permissions-toolbar-title">
                <h2 id="available-permissions-heading">Available Permissions</h2>
                <p>Manage module and Submenu access for this user.</p>
            </div>
            <div class="permissions-filters">
                <label class="permissions-search-wrap">
                    <span class="material-symbols-rounded" aria-hidden="true">search</span>
                    <input type="search" class="form-control permissions-search" id="permission-search" placeholder="Search permissions" aria-label="Search permissions">
                </label>
                <select class="form-select" id="permission-group-filter" aria-label="Filter permission group" style="max-width:190px">
                    <option value="">All areas</option>
                    @foreach($permissionOptionGroups as $group => $options)
                        <option value="{{ $group }}">{{ $group }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="permissions-group-grid" id="permission-groups">
            @foreach($permissionOptionGroups as $group => $options)
                <section class="permissions-card permission-group-card" data-permission-group="{{ $group }}">
                    <div class="permission-group-heading">
                        <span class="permission-group-icon"><span class="material-symbols-rounded" aria-hidden="true">{{ $groupIcons[$group] ?? 'apps' }}</span></span>
                        <div>
                            <h3>{{ $group }}</h3>
                            <small>{{ count($options) }} permission{{ count($options) === 1 ? '' : 's' }}</small>
                        </div>
                    </div>
                    <ul class="permission-list">
                        @foreach($options as $option)
                            @php
                                $isPermitted = count(array_intersect($option['keys'], $permissions)) > 0;
                            @endphp
                            <li class="permission-row" data-permission-row data-search-label="{{ mb_strtolower($option['label']) }}">
                                <span class="permission-label">{{ $option['label'] }}</span>
                                @foreach($option['keys'] as $permissionKey)
                                    <input type="hidden" name="permissions[]" value="{{ $permissionKey }}" data-permission-option @disabled(!$isPermitted)>
                                @endforeach
                                <label class="permission-control form-switch">
                                    <input class="form-check-input permission-switch" type="checkbox" @checked($isPermitted) aria-label="{{ $option['label'] }}">
                                    <span class="permission-status {{ $isPermitted ? '' : 'not-permitted' }}" aria-label="{{ $isPermitted ? 'Permitted' : 'Not permitted' }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">{{ $isPermitted ? 'check_circle' : 'block' }}</span>
                                    </span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
        <div class="permission-empty" id="permission-empty">No permissions match your search.</div>
    </section>

    <section class="permissions-card posting-card" aria-labelledby="posting-permissions-heading">
        <div class="permission-group-heading">
            <span class="permission-group-icon"><span class="material-symbols-rounded" aria-hidden="true">fact_check</span></span>
            <div>
                <h3 id="posting-permissions-heading">Posting &amp; approval permissions</h3>
                <small>Additional approval and transaction authority</small>
            </div>
        </div>
        <ul class="permission-list">
            @foreach($postPermissionOptions as $permissionKey => $permissionLabel)
                @php $isPostPermitted = in_array($permissionKey, $postPermissions, true); @endphp
                <li class="permission-row" data-post-permission-row data-search-label="{{ mb_strtolower($permissionLabel) }}">
                    <span class="permission-label">{{ $permissionLabel }}</span>
                    <input type="hidden" name="post_permissions[]" value="{{ $permissionKey }}" data-post-option @disabled(!$isPostPermitted)>
                    <label class="permission-control form-switch">
                        <input class="form-check-input permission-switch" type="checkbox" @checked($isPostPermitted) aria-label="{{ $permissionLabel }}">
                        <span class="permission-status {{ $isPostPermitted ? '' : 'not-permitted' }}" aria-label="{{ $isPostPermitted ? 'Permitted' : 'Not permitted' }}">
                            <span class="material-symbols-rounded" aria-hidden="true">{{ $isPostPermitted ? 'check_circle' : 'block' }}</span>
                        </span>
                    </label>
                </li>
            @endforeach
        </ul>
    </section>
</form>

<script>
    document.querySelectorAll('.permission-switch').forEach(function (switchInput) {
        switchInput.addEventListener('change', function () {
            const row = switchInput.closest('.permission-row');
            const status = switchInput.closest('.permission-control').querySelector('.permission-status');
            row.querySelectorAll('[data-permission-option], [data-post-option]').forEach(function (permissionInput) {
                permissionInput.disabled = !switchInput.checked;
            });
            status.setAttribute('aria-label', switchInput.checked ? 'Permitted' : 'Not permitted');
            status.querySelector('.material-symbols-rounded').textContent = switchInput.checked ? 'check_circle' : 'block';
            status.classList.toggle('not-permitted', !switchInput.checked);
            switchInput.form.submit();
        });
    });

    const permissionSearch = document.getElementById('permission-search');
    const permissionGroupFilter = document.getElementById('permission-group-filter');
    const permissionEmpty = document.getElementById('permission-empty');
    const permissionCards = Array.from(document.querySelectorAll('.permission-group-card'));

    function filterPermissions() {
        const searchTerm = permissionSearch.value.trim().toLocaleLowerCase();
        const selectedGroup = permissionGroupFilter.value;
        let visibleCount = 0;

        permissionCards.forEach(function (card) {
            let cardVisibleCount = 0;
            const matchesGroup = !selectedGroup || card.dataset.permissionGroup === selectedGroup;
            card.querySelectorAll('[data-permission-row]').forEach(function (row) {
                const matchesSearch = !searchTerm || row.dataset.searchLabel.includes(searchTerm);
                row.hidden = !matchesGroup || !matchesSearch;
                if (!row.hidden) {
                    cardVisibleCount += 1;
                }
            });
            card.hidden = cardVisibleCount === 0;
            visibleCount += cardVisibleCount;
        });

        document.querySelectorAll('[data-post-permission-row]').forEach(function (row) {
            row.hidden = Boolean(searchTerm) && !row.dataset.searchLabel.includes(searchTerm);
            if (!row.hidden) {
                visibleCount += 1;
            }
        });
        permissionEmpty.classList.toggle('visible', visibleCount === 0);
    }

    permissionSearch.addEventListener('input', filterPermissions);
    permissionGroupFilter.addEventListener('change', filterPermissions);
</script>
@endsection
