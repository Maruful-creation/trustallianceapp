@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1 d-flex align-items-center gap-2"><span class="material-symbols-rounded text-gold">{{ $module['icon'] }}</span>{{ $module['title'] }}</h3>
        <small class="text-muted">TRUST ALLIANCE ERP module</small>
    </div>
    <span class="badge {{ $module['status'] === 'MVP' || $module['status'] === 'Starter available' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $module['status'] }}</span>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="mb-3">Module Scope</h5>
                <div class="row g-3">
                    @foreach($module['features'] as $feature)
                        <div class="col-12">
                            <div class="border rounded p-3 h-100 d-flex align-items-start gap-2">
                                <span class="material-symbols-rounded text-success">check_circle</span>
                                <span>{{ $feature }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
