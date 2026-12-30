@extends('layouts.app')
@section('content')
<style>
    .user-list-card { border:0; border-radius:.65rem; box-shadow:0 3px 14px rgba(23,59,115,.08); }
    .user-list-header { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:1.25rem 1.35rem; }
    .user-list-header h3 { margin:0; color:#1e293b; font-size:1.25rem; font-weight:700; }
    .create-user-btn { width:42px; height:42px; border:0; border-radius:.55rem; background:#bff8ef; color:#198754; padding:.5rem; }
    .create-user-btn:hover { background:#a9f1e5; color:#146c43; }
    .create-user-btn .material-symbols-rounded { font-size:1.35rem; }
    .user-search { max-width:260px; }
    .user-search .form-control { border-radius:.45rem; }
    .user-list-table { min-width:980px; }
    .user-list-table thead th { border-top:0; border-bottom:0; background:#fff; color:#1e293b; font-weight:700; }
    .user-list-table tbody td { padding:.95rem .75rem; border-bottom:1px solid #edf1f5; vertical-align:middle; }
    .user-list-table tbody tr:last-child td { border-bottom:0; }
    .user-list-table .sl-column { width:55px; text-align:center; }
    .user-avatar { width:38px; height:38px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; background:#e8effa; color:#173b73; font-weight:800; }
    .user-name { display:flex; align-items:center; gap:.65rem; }
    .permission-list { max-width:190px; line-height:1.5; }
    .status-pill { display:inline-flex; align-items:center; gap:.35rem; border-radius:99px; padding:.28rem .65rem; font-size:.78rem; font-weight:700; }
    .status-pill.active { background:#def4e8; color:#198754; }
    .status-pill.suspended { background:#f1f3f5; color:#6c757d; }
    .status-pill::before { width:6px; height:6px; border-radius:50%; background:currentColor; content:""; }
    .row-action-btn { width:34px; height:34px; border:1px solid #dbe4f0; border-radius:.45rem; background:#fff; color:#475569; }
    .row-action-btn:hover { border-color:#93c5fd; background:#eff6ff; color:#2563eb; }
    .user-action-icon { display:flex; align-items:center; justify-content:center; width:42px; height:40px; padding:.5rem; }
    .user-action-icon .material-symbols-rounded { font-size:1.35rem; }
    .member-section { margin-top:1.25rem; }
    .member-section .card { border:0; border-radius:.65rem; box-shadow:0 3px 14px rgba(23,59,115,.06); }
    @media (max-width:767px) {
        .user-list-header { align-items:flex-start; flex-direction:column; }
        .user-search { max-width:none; width:100%; }
        .create-user-btn { width:42px; }
    }
</style>

<div class="card user-list-card">
    <div class="user-list-header">
        <h3>User List</h3>
        <div class="d-flex align-items-center gap-2 ms-auto">
            <form method="GET" action="{{ route('admin.users') }}" class="user-search d-none d-md-block">
                <input type="search" name="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Search users" aria-label="Search users">
            </form>
            <button type="button" class="btn create-user-btn d-flex align-items-center justify-content-center" data-bs-toggle="modal" data-bs-target="#createUserModal" title="Create New" aria-label="Create New">
                <span class="material-symbols-rounded" aria-hidden="true">add</span>
            </button>
        </div>
    </div>
    <form method="GET" action="{{ route('admin.users') }}" class="px-3 pb-3 d-md-none">
        <input type="search" name="search" class="form-control" value="{{ $search }}" placeholder="Search users" aria-label="Search users">
    </form>
    <div class="table-responsive">
        <table class="table user-list-table mb-0 align-middle">
            <thead>
                <tr>
                    <th class="sl-column">SL</th>
                    <th>Hub</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Permission</th>
                    <th>Status</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse($users as $index => $user)
                @php
                    $initial = strtoupper(mb_substr($user->name, 0, 1));
                    $permissionLabel = $user->role === 'Super Admin' ? 'User Manage' : 'User';
                @endphp
                <tr>
                    <td class="sl-column">{{ $users->firstItem() + $index }}</td>
                    <td>{{ $companyName }}</td>
                    <td>
                        <div class="user-name">
                            <span class="user-avatar">{{ $initial }}</span>
                            <strong>{{ $user->name }}</strong>
                        </div>
                    </td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->member?->mobile ?: '-' }}</td>
                    <td><div class="permission-list">{{ $permissionLabel }}</div></td>
                    <td><span class="status-pill {{ $user->status }}">{{ ucfirst($user->status) }}</span></td>
                    <td class="text-center">
                        <div class="dropdown">
                            <button class="row-action-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $user->name }}">
                                <span class="material-symbols-rounded">more_vert</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><button class="dropdown-item user-action-icon" type="button" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $user->id }}" title="Edit Account" aria-label="Edit Account"><span class="material-symbols-rounded" aria-hidden="true">edit</span></button></li>
                                @if($user->role === 'User')
                                    <li><a class="dropdown-item user-action-icon" href="{{ route('admin.users.permissions', $user) }}" title="Manage Permissions" aria-label="Manage Permissions"><span class="material-symbols-rounded" aria-hidden="true">tune</span></a></li>
                                @endif
                            </ul>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-5">No users found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="p-3">{{ $users->links() }}</div>
    @endif
</div>

<section class="member-section">
    <div class="d-flex align-items-end justify-content-between mb-2">
        <div>
            <h4 class="mb-1">Member Accounts</h4>
            <small class="text-muted">Approved members with login setup access.</small>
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
                                <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $member->user?->email ?? $member->email) }}" placeholder="Member email" required>
                                <button class="btn btn-sm btn-outline-primary btn-icon" type="submit" title="Save member email"><span class="material-symbols-rounded">save</span></button>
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
                                    <button class="btn btn-sm btn-outline-primary btn-icon" type="submit" title="{{ $member->user ? 'Resend setup link' : 'Create login and send setup link' }}"><span class="material-symbols-rounded">mark_email_read</span></button>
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
</section>

<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="createUserModalLabel">Create New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label" for="create-name">Name</label><input class="form-control" id="create-name" name="name" value="{{ old('name') }}" required></div>
                    <div class="mb-3"><label class="form-label" for="create-email">Email</label><input type="email" class="form-control" id="create-email" name="email" value="{{ old('email') }}" required></div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label" for="create-role">Role</label><select class="form-select" id="create-role" name="role"><option value="User">User</option><option value="Super Admin">Super Admin</option></select></div>
                        <div class="col-md-6"><label class="form-label" for="create-status">Status</label><select class="form-select" id="create-status" name="status"><option value="active">Active</option><option value="suspended">Suspended</option></select></div>
                    </div>
                    <div class="mb-3"><label class="form-label" for="create-password">Password</label><input type="password" class="form-control" id="create-password" name="password" minlength="12" autocomplete="new-password" required></div>
                    <div><label class="form-label" for="create-password-confirmation">Confirm Password</label><input type="password" class="form-control" id="create-password-confirmation" name="password_confirmation" minlength="12" autocomplete="new-password" required></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-icon" data-bs-dismiss="modal" title="Cancel" aria-label="Cancel"><span class="material-symbols-rounded" aria-hidden="true">close</span></button>
                    <button type="submit" class="btn btn-primary btn-icon" title="Create User" aria-label="Create User"><span class="material-symbols-rounded" aria-hidden="true">person_add</span></button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($users as $user)
<div class="modal fade" id="editUserModal{{ $user->id }}" tabindex="-1" aria-labelledby="editUserModalLabel{{ $user->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.users.update', $user) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel{{ $user->id }}">Edit {{ $user->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label" for="role-{{ $user->id }}">Role</label><select class="form-select" id="role-{{ $user->id }}" name="role"><option value="Super Admin" @selected($user->role === 'Super Admin')>Super Admin</option><option value="User" @selected($user->role === 'User')>User</option></select></div>
                        <div class="col-md-6"><label class="form-label" for="status-{{ $user->id }}">Status</label><select class="form-select" id="status-{{ $user->id }}" name="status"><option value="active" @selected($user->status === 'active')>Active</option><option value="suspended" @selected($user->status === 'suspended')>Suspended</option></select></div>
                    </div>
                    <div class="mb-3"><label class="form-label" for="password-{{ $user->id }}">New Password</label><input type="password" class="form-control" id="password-{{ $user->id }}" name="password" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep current password"></div>
                    <div><label class="form-label" for="password-confirmation-{{ $user->id }}">Confirm New Password</label><input type="password" class="form-control" id="password-confirmation-{{ $user->id }}" name="password_confirmation" minlength="12" autocomplete="new-password" placeholder="Repeat new password"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-icon" data-bs-dismiss="modal" title="Cancel" aria-label="Cancel"><span class="material-symbols-rounded" aria-hidden="true">close</span></button>
                    <button type="submit" class="btn btn-primary btn-icon" title="Save Changes" aria-label="Save Changes"><span class="material-symbols-rounded" aria-hidden="true">save</span></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection
