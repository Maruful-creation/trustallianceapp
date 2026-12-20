@extends('layouts.app')
@section('content')
<h3 class="mb-3">Module Control</h3>
<div class="alert alert-info">Super Admin can enable or disable module availability. Financial activation still requires the approved constitution and separate governance controls.</div>
<div class="row g-3">
@foreach($modules as $module)
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <h5>{{ $module['name'] }}</h5>
                    <span class="badge text-bg-{{ $module['enabled'] ? 'success' : 'secondary' }}">{{ $module['enabled'] ? 'Enabled' : 'Disabled' }}</span>
                </div>
                <p class="text-muted">{{ $module['description'] }}</p>
                <small class="text-muted d-block mb-3">{{ $module['status'] }}</small>
                <form method="POST" action="{{ route('admin.modules.update', $module['key']) }}">@csrf
                    <input type="hidden" name="enabled" value="{{ $module['enabled'] ? '0' : '1' }}">
                    <button class="btn btn-sm {{ $module['enabled'] ? 'btn-outline-danger' : 'btn-outline-success' }}"><span class="material-symbols-rounded" aria-hidden="true">{{ $module['enabled'] ? 'toggle_off' : 'toggle_on' }}</span>{{ $module['enabled'] ? 'Disable' : 'Enable' }}</button>
                </form>
            </div>
        </div>
    </div>
@endforeach
</div>
@endsection
