@extends('layouts.app')
@section('content')
<h3 class="mb-3">Audit Trail</h3>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Time</th><th>User ID</th><th>Action</th><th>Entity</th><th>Details</th><th>IP Address</th></tr></thead>
            <tbody>
            @foreach($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('d M Y H:i:s') }}</td><td>{{ $log->user_id ?? '-' }}</td><td>{{ $log->action }}</td><td>{{ class_basename($log->entity_type) }} {{ $log->entity_id }}</td><td>{{ $log->details }}</td><td>{{ $log->ip_address }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $logs->links() }}</div>
</div>
@endsection
