@extends('layouts.app')

@section('title', 'Sign up - AniVibe')
@section('main-class', 'auth-page')

@section('content')
    <div class="auth-split">
        <div class="auth-form">
            <span class="eyebrow-badge">Akun baru</span>
            <h1 class="display-h2">Create free account</h1>
            <p class="lead">Buat akun untuk menyimpan daftar anime pribadimu.</p>

            <form action="{{ route('register.store') }}" method="POST">
                @csrf
                <p class="field">
                    <label for="name">Nama</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="100" required autofocus>
                </p>
                <p class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="150" required>
                </p>
                <p class="field">
                    <label for="password">Kata sandi (min. 6 karakter)</label>
                    <input id="password" type="password" name="password" required>
                </p>
                <p class="field">
                    <label for="password_confirmation">Konfirmasi kata sandi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required>
                </p>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Sign up</button>
                    <a href="{{ route('login') }}" class="link-accent">Sudah punya akun? Sign in</a>
                </div>
            </form>
        </div>

        <aside class="auth-visual" aria-hidden="true">
            <div class="auth-visual-inner">
                <span class="brand-wordmark">AniVibe</span>
                <p class="visual-quote">Mulai daftar pribadimu hari ini.</p>
                <p>Tambah anime dari Catalog, catat episode yang sudah ditonton, dan tulis ulasan untuk tiap judul.</p>
            </div>
        </aside>
    </div>
@endsection
