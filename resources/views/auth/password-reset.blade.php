<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set Password | TRUST ALLIANCE ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { min-height:100vh; display:grid; place-items:center; background:radial-gradient(circle at top right,#167562 0,#063d32 52%,#03271f 100%); }
        .login-card { width:min(440px, calc(100vw - 32px)); border:0; border-top:5px solid #d8b84a; }
        .brand-title { color:#063d32; letter-spacing:.04em; }
        .btn-login { background:#063d32; border-color:#063d32; }
        .btn-login:hover { background:#167562; border-color:#167562; }
    </style>
</head>
<body>
<div class="card login-card shadow">
    <div class="card-body p-4">
        <h4 class="brand-title fw-bold text-center mb-1">Set your password</h4>
        <p class="text-muted text-center mb-4">Use at least 12 characters to secure your member login.</p>
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" type="email" name="email" value="{{ old('email', $email) }}" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">New password</label>
                <input class="form-control" id="password" type="password" name="password" minlength="12" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirmation">Confirm password</label>
                <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" minlength="12" required>
            </div>
            <button class="btn btn-login text-white w-100">Save password</button>
        </form>
    </div>
</div>
</body>
</html>
