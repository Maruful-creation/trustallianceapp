@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Members</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#memberApplicationModal"><span class="material-symbols-rounded" aria-hidden="true">person_add</span>Add New</button>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Member ID</th><th>Name</th><th>Mobile</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
            <tbody>
            @foreach($members as $member)
                <tr>
                    <td>{{ $member->member_code }}</td>
                    <td>{{ $member->full_name }}</td>
                    <td>{{ $member->mobile }}</td>
                    <td><span class="badge text-bg-{{ $member->status === 'active' ? 'success' : ($member->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($member->status) }}</span></td>
                    <td>{{ $member->created_at->format('d M Y') }}</td>
                    <td class="text-nowrap">
                        <div class="approval-actions">
                            <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('members.show', $member) }}" aria-label="View {{ $member->full_name }} profile" title="View profile"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></a>
                            @if(auth()->user()->role === 'Super Admin')
                                <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('members.edit', $member) }}" aria-label="Edit {{ $member->full_name }} profile" title="Edit profile"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
                            @endif
                        @if($member->status === 'pending' && auth()->user()->role === 'Super Admin')
                            <form method="POST" action="{{ route('approvals.members.approve', $member) }}" class="m-0">
                                @csrf
                                <button class="btn btn-sm btn-success btn-icon" aria-label="Approve membership application" title="Approve membership application"><span class="material-symbols-rounded" aria-hidden="true">person_add</span></button>
                            </form>
                            <form method="POST" action="{{ route('approvals.members.reject', $member) }}" class="m-0">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger btn-icon" aria-label="Reject membership application" title="Reject membership application"><span class="material-symbols-rounded" aria-hidden="true">person_remove</span></button>
                            </form>
                        @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $members->links() }}</div>
</div>
@include('applications._form-modal', ['formAction' => route('members.store'), 'member' => null])
@endsection
