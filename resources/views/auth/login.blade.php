@extends('layouts.app')

@section('title', 'Masuk - AniVibe')
@section('main-class', 'auth-page')

@section('content')
    <div class="auth-split">
        <div class="auth-form">
            <span class="eyebrow-badge">Selamat datang</span>
            <h1 class="display-h2">Masuk</h1>
            <p class="lead">Gunakan akun yang sudah terdaftar untuk melanjutkan koleksimu.</p>

            <form action="{{ route('login.store') }}" method="POST">
                @csrf
                <p class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                </p>
                <p class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" type="password" name="password" required>
                </p>
                <p class="field field-check">
                    <label><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                </p>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Masuk</button>
                    <a href="{{ route('register') }}" class="btn btn-ghost">Belum punya akun? Daftar</a>
                </div>
            </form>
        </div>

        <aside class="auth-visual" aria-hidden="true">
            <div class="auth-visual-inner">
                <span class="brand-wordmark">AniVibe</span>
                <p class="visual-quote">Koleksi anime, rapi di satu tempat.</p>
                <p>Catat progres, tandai favorit, dan biarkan latar halaman mengikuti anime yang sedang kamu pilih.</p>
            </div>
        </aside>
    </div>
@endsection
