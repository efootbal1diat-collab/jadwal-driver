@extends('layouts.app')

@section('title', 'Login Admin')

@section('content')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1 class="auth-title">Admin</h1>

        @if($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="stack">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" class="input" required>
            </div>
            <button type="submit" class="btn btn-primary">Masuk</button>
            <a href="{{ route('home') }}" style="text-align:center;font-size:13px;color:var(--text-muted);margin-top:2px;">← Jadwal</a>
        </form>
    </div>
</div>
@endsection
