@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h3 class="mb-0">Super Admin Control Center</h3><small class="text-muted">Developer-level access to all application panels and system administration</small></div>
    <span class="badge text-bg-dark">Super Admin</span>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body"><div class="text-muted">Total Users</div><h2>{{ $users }}</h2></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body"><div class="text-muted">Members</div><h2>{{ $members }}</h2></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body"><div class="text-muted">Pending Shares</div><h2>{{ $pendingShares }}</h2></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body"><div class="text-muted">Audit Events</div><h2>{{ $auditEvents }}</h2></div></div></div>
</div>
<div class="row g-3">
    <div class="col-md-4"><a class="card text-decoration-none h-100" href="{{ route('admin.users') }}"><div class="card-body"><h5>Users & Roles</h5><p class="text-muted mb-0">Manage access, role assignments, and account status.</p></div></a></div>
    <div class="col-md-4"><a class="card text-decoration-none h-100" href="{{ route('admin.modules') }}"><div class="card-body"><h5>Module Control</h5><p class="text-muted mb-0">Enable modules and identify founder-approval requirements.</p></div></a></div>
    <div class="col-md-4"><a class="card text-decoration-none h-100" href="{{ route('admin.settings') }}"><div class="card-body"><h5>System Settings</h5><p class="text-muted mb-0">Configure organization identity, currency, and timezone.</p></div></a></div>
</div>
@endsection
