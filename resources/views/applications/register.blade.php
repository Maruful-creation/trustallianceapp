@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1">Application Register</h3>
        <small class="text-muted">Record and track membership applications.</small>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#memberApplicationModal">
        <span class="material-symbols-rounded" aria-hidden="true">person_add</span>Add New
    </button>
</div>

@include('applications._form-modal', ['formAction' => route('applications.store'), 'member' => null])

<div class="card">
    <div class="card-header bg-white"><h5 class="mb-0">Applications</h5></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Application ID</th><th>Applicant</th><th>Mobile</th><th>Share quantity</th><th>Email</th><th>Status</th><th>Documents</th><th>Submitted</th></tr></thead>
            <tbody>
            @forelse($applications as $application)
                <tr>
                    <td>{{ $application->member_code }}</td>
                    <td>{{ $application->full_name }}</td>
                    <td>{{ $application->mobile }}</td>
                    <td>{{ $application->committed_share_quantity !== null ? number_format((float) $application->committed_share_quantity, 4) : '—' }}</td>
                    <td>{{ $application->email ?: '—' }}</td>
                    <td><span class="badge text-bg-{{ $application->status === 'active' ? 'success' : ($application->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($application->status) }}</span></td>
                    <td>
                        @if(auth()->user()->role === 'Super Admin')
                            <div class="approval-actions">
                                @foreach(['nid' => ['badge', 'NID', 'nid_document_path'], 'profile' => ['person', 'Profile image', 'profile_image_path'], 'signature' => ['draw', 'Signature', 'signature_image_path']] as $document => $details)
                                    @if($application->{$details[2]})
                                        <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.members.documents.download', [$application, $document]) }}" aria-label="Download {{ $details[1] }}" title="Download {{ $details[1] }}"><span class="material-symbols-rounded" aria-hidden="true">{{ $details[0] }}</span></a>
                                    @endif
                                @endforeach
                                @foreach($application->nominees as $nominee)
                                    <div class="small">
                                        {{ $nominee->name }} ({{ number_format((float) $nominee->percentage, 2) }}%)
                                        <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.nominees.documents.download', [$application, $nominee, 'photo']) }}" aria-label="Download {{ $nominee->name }} photo" title="Download nominee photo"><span class="material-symbols-rounded" aria-hidden="true">person</span></a>
                                        <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.nominees.documents.download', [$application, $nominee, 'nid']) }}" aria-label="Download {{ $nominee->name }} NID" title="Download nominee NID"><span class="material-symbols-rounded" aria-hidden="true">badge</span></a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>{{ $application->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No applications have been registered.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $applications->links() }}</div>
</div>
@endsection
