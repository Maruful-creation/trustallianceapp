@extends('layouts.app')
@section('content')
<div class="card mx-auto mt-5" style="max-width:560px">
    <div class="card-body text-center p-5">
        <span class="material-symbols-rounded text-gold" style="font-size:3rem">lock</span>
        <h3 class="mt-3">No access assigned</h3>
        <p class="text-muted">A Super Admin must grant module permissions to your account before you can use the workspace.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-outline-primary">Sign out</button>
        </form>
    </div>
</div>
@endsection
