@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-1 d-flex align-items-center gap-2"><span class="material-symbols-rounded text-gold">lock_person</span>Role Panel Permissions</h3>
        <small class="text-muted">Choose which ERP panels each user role can access.</small>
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
        <div class="row g-2">
            @foreach($modules as $key => $label)
                <div class="col-md-6 col-xl-4">
                    <label class="border rounded p-3 d-flex align-items-center gap-2 h-100 w-100">
                        <input class="form-check-input m-0" type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $permissions, true))>
                        <span>{{ $label }}</span>
                    </label>
                </div>
            @endforeach
        </div>
        @if(config('erp_submodules'))
            <hr>
            <h6 class="mb-2">Sub-panel access</h6>
            <div class="row g-2">
                @foreach(config('erp_submodules') as $key => $label)
                    <div class="col-md-6 col-xl-4">
                        <label class="border rounded p-3 d-flex align-items-center gap-2 h-100 w-100">
                            <input class="form-check-input m-0" type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $permissions, true))>
                            <span><small class="text-muted d-block">{{ str_starts_with($key, 'accounting.') ? 'Accounting' : ucfirst(explode('.', $key)[0]) }}</small>{{ $label }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
        @endif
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
