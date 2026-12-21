@extends('layouts.app')
@section('content')
<div class="mb-4">
    <h3 class="mb-1">Login IDs</h3>
    <p class="text-muted mb-0">Your account identifiers. Your password is never displayed here.</p>
</div>

<div class="card">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Login email</dt>
            <dd class="col-sm-8">{{ $user->email }}</dd>
            <dt class="col-sm-4">Member ID</dt>
            <dd class="col-sm-8">{{ $member->member_code }}</dd>
            <dt class="col-sm-4">Account name</dt>
            <dd class="col-sm-8">{{ $user->name }}</dd>
        </dl>
    </div>
</div>
@endsection
