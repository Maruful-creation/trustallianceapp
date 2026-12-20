@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-1">Register Company</h3>
        <small class="text-muted">A separate company workspace with its own members, shares, NAV, and accounts will be created.</small>
    </div>
    <a class="btn btn-outline-secondary" href="{{ route('admin.settings') }}">
        <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Company Settings
    </a>
</div>

<div class="card col-lg-8">
    <form method="POST" action="{{ route('admin.companies.store') }}" class="card-body" enctype="multipart/form-data">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="company-name">Company name</label>
            <input id="company-name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label" for="company-address">Address</label>
            <textarea id="company-address" name="address" class="form-control" rows="3" maxlength="2000" required>{{ old('address') }}</textarea>
        </div>
        <div class="mb-3">
            <label class="form-label" for="company-logo">Company logo</label>
            <input id="company-logo" name="logo" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            <small class="text-muted">Optional: JPG, PNG, or WebP up to 2 MB.</small>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="company-currency">Currency code</label>
                <input id="company-currency" name="currency" class="form-control text-uppercase" value="{{ old('currency', 'BDT') }}" maxlength="3" pattern="[A-Za-z]{3}" required>
                <small class="text-muted">Use a three-letter currency code, such as BDT or USD.</small>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="company-timezone">Timezone</label>
                <input id="company-timezone" name="timezone" class="form-control" value="{{ old('timezone', 'Asia/Dhaka') }}" list="timezone-options" required>
                <datalist id="timezone-options">
                    @foreach(timezone_identifiers_list() as $timezone)
                        <option value="{{ $timezone }}">
                    @endforeach
                </datalist>
            </div>
        </div>
        <button class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">add_business</span>Register Company</button>
    </form>
</div>
@endsection
