@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="mb-1">Company Settings</h3>
        <small class="text-muted">Manage company profiles and keep each company's financial records separate.</small>
    </div>
    <a class="btn btn-primary" href="{{ route('admin.companies.create') }}">
        <span class="material-symbols-rounded" aria-hidden="true">add</span>Add New Company
    </a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white"><h5 class="mb-0">Edit active company</h5></div>
            <form method="POST" action="{{ route('admin.settings.update') }}" class="card-body" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="company-name">Company name</label>
                    <input id="company-name" name="name" class="form-control" value="{{ old('name', $activeCompany->name) }}" maxlength="255" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="company-address">Address</label>
                    <textarea id="company-address" name="address" class="form-control" rows="3" maxlength="2000">{{ old('address', $activeCompany->address) }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="company-logo">Company logo</label>
                    <input id="company-logo" name="logo" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted">Optional: JPG, PNG, or WebP up to 2 MB.</small>
                    @if($activeCompany->logo_path)
                        <img class="d-block mt-2 rounded" src="{{ route('company.logo', ['path' => $activeCompany->logo_path]) }}" alt="{{ $activeCompany->name }} logo preview" style="width:64px;height:64px;object-fit:cover">
                    @endif
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="company-currency">Currency code</label>
                        <input id="company-currency" name="currency" class="form-control text-uppercase" value="{{ old('currency', $activeCompany->currency) }}" maxlength="3" pattern="[A-Za-z]{3}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="company-timezone">Timezone</label>
                        <input id="company-timezone" name="timezone" class="form-control" value="{{ old('timezone', $activeCompany->timezone) }}" list="timezone-options" required>
                        <datalist id="timezone-options">
                            @foreach(timezone_identifiers_list() as $timezone)
                                <option value="{{ $timezone }}">
                            @endforeach
                        </datalist>
                    </div>
                </div>
                <button class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">save</span>Save Company Settings</button>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white"><h5 class="mb-0">Registered companies</h5></div>
            <div class="list-group list-group-flush">
                @foreach($companies as $company)
                    <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <strong>{{ $company->name }}</strong>
                            <small class="d-block text-muted">{{ $company->address ?: 'No address added' }}</small>
                            <small class="d-block text-muted">{{ $company->currency }} · {{ $company->timezone }}</small>
                        </div>
                        @if($activeCompany->id === $company->id)
                            <span class="badge text-bg-success">Active</span>
                        @else
                            <form method="POST" action="{{ route('admin.companies.active') }}">
                                @csrf
                                <input type="hidden" name="company_id" value="{{ $company->id }}">
                                <button class="btn btn-sm btn-outline-primary">Switch</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
