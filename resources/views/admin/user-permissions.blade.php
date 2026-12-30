@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-1 d-flex align-items-center gap-2"><span class="material-symbols-rounded text-gold">tune</span>User Permissions</h3>
        <small class="text-muted">{{ $targetUser->name }} · {{ $targetUser->email }} · {{ $targetUser->role }}</small>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('admin.users') }}">Back to Users</a>
</div>

<form method="POST" action="{{ route('admin.users.permissions.update', $targetUser) }}" class="card">
    @csrf
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold" for="permission-mode">Permission mode</label>
                <select class="form-select" id="permission-mode" name="permission_mode">
                    <option value="inherit" @selected(!$hasOverrides)>No module access</option>
                    <option value="custom" @selected($hasOverrides)>Set permissions for this User</option>
                </select>
            </div>
        </div>

        <div class="row g-3 mb-4">
            @foreach($permissionGroups as $group => $items)
                <section class="col-12 col-xl-6">
                    <div class="border rounded h-100">
                        <h5 class="bg-light border-bottom rounded-top p-3 mb-0">{{ $group }}</h5>
                        <div class="p-3">
                            @foreach($items as $moduleKey => $submenuKeys)
                                @if(isset($modules[$moduleKey]))
                                    <label class="d-flex align-items-center gap-2 py-2 fw-semibold">
                                        <input class="form-check-input m-0" type="checkbox" name="permissions[]" value="{{ $moduleKey }}" @checked(in_array($moduleKey, $permissions, true))>
                                        <span>{{ $modules[$moduleKey] }}</span>
                                        <small class="text-muted ms-auto">Module</small>
                                    </label>
                                @endif
                                @foreach($submenuKeys as $submenuKey)
                                    @if(isset($submodules[$submenuKey]))
                                        <label class="d-flex align-items-center gap-2 py-2 ps-4 border-top">
                                            <input class="form-check-input m-0" type="checkbox" name="permissions[]" value="{{ $submenuKey }}" @checked(in_array($submenuKey, $permissions, true))>
                                            <span>{{ $submodules[$submenuKey] }}</span>
                                            <small class="text-muted ms-auto">Submenu</small>
                                        </label>
                                    @endif
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                </section>
            @endforeach
        </div>

        <h5 class="mb-2">Posting / approval permissions</h5>
        <div class="row g-2">
            @foreach(['approvals' => 'All Approvals', 'vouchers' => 'Post Vouchers & Journals', 'shares.purchases' => 'Approve Share Purchases', 'membership.applications' => 'Approve Membership Applications'] as $key => $label)
                <div class="col-md-6 col-xl-4">
                    <label class="border rounded p-3 d-flex align-items-center justify-content-between gap-2 h-100">
                        <span>{{ $label }}</span>
                        <input class="form-check-input m-0" type="checkbox" name="post_permissions[]" value="{{ $key }}" @checked(in_array($key, $postPermissions, true))>
                    </label>
                </div>
            @endforeach
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end">
        <button class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">save</span>Save User Permissions</button>
    </div>
</form>
@endsection
