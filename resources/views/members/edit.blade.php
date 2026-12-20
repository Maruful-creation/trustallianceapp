@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-1">Edit Member Profile</h3>
        <small class="text-muted">{{ $member->member_code }} · {{ $member->full_name }}</small>
    </div>
    <a class="btn btn-outline-secondary" href="{{ route('members.show', $member) }}">
        <span class="material-symbols-rounded" aria-hidden="true">visibility</span>View Profile
    </a>
</div>
<div class="card">
    <form method="POST" action="{{ route('members.update', $member) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card-body">
            @include('applications._form-fields')
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('members.show', $member) }}">Cancel</a>
            <button class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">save</span>Save Changes</button>
        </div>
    </form>
</div>
@endsection
