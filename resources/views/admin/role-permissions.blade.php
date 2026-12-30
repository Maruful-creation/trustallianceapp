@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-1 d-flex align-items-center gap-2"><span class="material-symbols-rounded text-gold">lock_person</span>Role Panel Permissions</h3>
        <small class="text-muted">Manage every module and submenu permission for each user role in one place.</small>
    </div>
</div>
<div class="alert alert-info">
    Super Admin always has access to every panel. Changes here apply to every user assigned to the selected role, and are recorded in the audit trail.
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach($roles as $role)
        <a href="{{ route('admin.role-permissions', ['role' => $role]) }}" class="btn btn-sm {{ $selectedRole === $role ? 'btn-primary' : 'btn-outline-primary' }}">{{ $role }}</a>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.role-permissions.update') }}" class="card">
    @csrf
    <input type="hidden" name="role" value="{{ $selectedRole }}">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">{{ $selectedRole }}</h5>
        <span class="text-muted small">Panel access</span>
    </div>
    <div class="card-body">
        <div class="row g-3">
            @foreach($permissionGroups as $group => $items)
                <section class="col-12 col-xl-6">
                    <div class="border rounded h-100">
                        <h6 class="bg-light border-bottom rounded-top p-3 mb-0">{{ $group }}</h6>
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
        <hr>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="can-post-vouchers" name="can_post_vouchers" value="1" @checked($canPostVouchers)>
            <label class="form-check-label fw-semibold" for="can-post-vouchers">Allow this role to create and post accounting vouchers</label>
            <small class="d-block text-muted">Grant this only to trusted accounting users. Enabling it also grants access to Vouchers &amp; Journals.</small>
        </div>
    </div>
    <div class="card-footer bg-white">
        <button class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">save</span>Save Role Access</button>
    </div>
</form>
@endsection
