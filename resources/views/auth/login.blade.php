<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In | TRUST ALLIANCE ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,400,0,0" rel="stylesheet">
    <style>
        body { min-height:100vh; display:grid; place-items:center; background:radial-gradient(circle at top right,#167562 0,#063d32 52%,#03271f 100%); }
        .login-card { width:min(420px, calc(100vw - 32px)); border:0; border-top:5px solid #d8b84a; }
        .login-logo { width:82px; height:82px; object-fit:cover; border-radius:50%; border:3px solid #d8b84a; }
        .brand-title { color:#063d32; letter-spacing:.04em; }
        .btn-login { background:#063d32; border-color:#063d32; }
        .btn-login:hover { background:#167562; border-color:#167562; }
    </style>
</head>
<body>
<div class="card login-card shadow">
    <div class="card-body p-4">
        <div class="text-center mb-3"><img src="{{ asset('asset/icon.jpg') }}" class="login-logo" alt="TRUST ALLIANCE logo"></div>
        <h4 class="brand-title fw-bold text-center mb-1">TRUST ALLIANCE</h4>
        <p class="text-muted text-center mb-4">Accounting & Investment Fund ERP</p>
        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input class="form-control" type="password" name="password" required>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>
            <button class="btn btn-login text-white w-100 d-flex align-items-center justify-content-center gap-2"><span class="material-symbols-rounded">login</span>Sign In</button>
        </form>
    </div>
</div>
</body>
</html>
