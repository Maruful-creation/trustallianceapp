@extends('layouts.app')
@section('content')
<h3 class="mb-3">Users & Access</h3>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>User</th><th>Email</th><th>Account Type / Status</th><th>Action</th></tr></thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td>{{ $user->name }}</td><td>{{ $user->email }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="d-flex flex-wrap align-items-center gap-2">@csrf
                            <select name="role" class="form-select form-select-sm" style="max-width:210px">
                                @foreach(['Super Admin', 'User'] as $role)<option value="{{ $role }}" @selected($user->role === $role)>{{ $role }}</option>@endforeach
                            </select>
                            <select name="status" class="form-select form-select-sm" style="max-width:120px">
                                <option value="active" @selected($user->status === 'active')>Active</option>
                                <option value="suspended" @selected($user->status === 'suspended')>Suspended</option>
                            </select>
                            <input type="password" name="password" class="form-control form-control-sm" style="width:190px" minlength="12" autocomplete="new-password" placeholder="New password" aria-label="New password for {{ $user->name }}">
                            <input type="password" name="password_confirmation" class="form-control form-control-sm" style="width:190px" minlength="12" autocomplete="new-password" placeholder="Confirm password" aria-label="Confirm new password for {{ $user->name }}">
                            <button class="btn btn-sm btn-primary btn-icon" title="Save account type and status" aria-label="Save account type and status"><span class="material-symbols-rounded" aria-hidden="true">save</span></button>
                            <small class="text-muted">Leave both password fields blank to keep the current password.</small>
                        </form>
                    </td>
                    <td>
                        <span class="badge text-bg-primary">{{ $user->role }}</span>
                        <span class="badge text-bg-{{ $user->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($user->status) }}</span>
                        @if($user->role === 'User')
                            <a class="btn btn-sm btn-outline-primary ms-2" href="{{ route('admin.users.permissions', $user) }}">
                                <span class="material-symbols-rounded" aria-hidden="true">tune</span>Permissions
                            </a>
                        @endif
                        <small class="d-block text-muted mt-1">{{ $user->created_at->format('d M Y') }}</small>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $users->links() }}</div>
</div>

<div class="d-flex justify-content-between align-items-end mt-4 mb-2">
    <div>
        <h4 class="mb-1">Member Accounts</h4>
        <small class="text-muted">All members are listed here. Only approved members can receive a login setup link.</small>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Member</th><th>Email</th><th>Membership</th><th>Login Account</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($members as $member)
                <tr>
                    <td><strong>{{ $member->member_code }}</strong><br><small>{{ $member->full_name }}</small></td>
                    <td>
                        <form method="POST" action="{{ route('admin.members.email.update', $member) }}" class="d-flex gap-2">
                            @csrf
                            <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $member->user?->email ?? $member->email) }}" placeholder="Member email" aria-label="Email for {{ $member->member_code }}" required>
                            <button class="btn btn-sm btn-outline-primary btn-icon" title="Save member email" aria-label="Save member email"><span class="material-symbols-rounded" aria-hidden="true">save</span></button>
                        </form>
                    </td>
                    <td><span class="badge text-bg-{{ $member->status === 'active' ? 'success' : ($member->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($member->status) }}</span></td>
                    <td>
                        @if($member->user)
                            <span class="badge text-bg-{{ $member->user->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($member->user->status) }}</span>
                            <small class="d-block text-muted">{{ $member->user->role }}</small>
                        @elseif($member->status !== 'active')
                            <small class="text-muted">Available after approval</small>
                        @elseif(!$member->email)
                            <small class="text-muted">Email required</small>
                        @else
                            <small class="text-muted">Not created</small>
                        @endif
                    </td>
                    <td>
                        @if($member->status === 'active' && (($member->user && $member->user->status === 'active') || (!$member->user && $member->email)))
                            <form method="POST" action="{{ route('admin.members.invite', $member) }}" class="m-0">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary btn-icon" title="{{ $member->user ? 'Resend password setup link' : 'Create login and send password setup link' }}" aria-label="{{ $member->user ? 'Resend password setup link' : 'Create login and send password setup link' }}"><span class="material-symbols-rounded" aria-hidden="true">mark_email_read</span></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No member records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $members->links() }}</div>
</div>
@endsection
