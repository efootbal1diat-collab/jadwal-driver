@extends('layouts.app')

@section('title', 'Admin · Akun')

@section('content')
<header class="topbar">
    <div class="topbar-inner">
        <span class="brand">Akun Admin</span>
        <div class="topbar-actions">
            <a href="{{ route('admin.index') }}" class="btn btn-ghost">← Kembali</a>
        </div>
    </div>
</header>

<main class="container">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <section class="card">
        <form method="POST" action="{{ route('admin.account.update') }}" class="stack">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="email">Email Admin</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="input" required>
            </div>

            <div class="field">
                <label for="current_password">Password Saat Ini</label>
                <input id="current_password" name="current_password" type="password" class="input" required>
            </div>

            <div class="field">
                <label for="new_password">Password Baru (opsional)</label>
                <input id="new_password" name="new_password" type="password" placeholder="Kosongkan jika tidak diganti" class="input">
            </div>

            <div class="field">
                <label for="new_password_confirmation">Ulangi Password Baru</label>
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" class="input">
            </div>

            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </section>
</main>
@endsection
