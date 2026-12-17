@extends('layouts.app')

@section('title', 'Sign in - AniVibe')
@section('main-class', 'auth-page')

@section('content')
    <div class="auth-split">
        <div class="auth-form">
            <span class="eyebrow-badge">Selamat datang</span>
            <h1 class="display-h2">Sign in</h1>
            <p class="lead">Gunakan akun yang sudah terdaftar untuk membuka My List-mu.</p>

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
                    <button type="submit" class="btn btn-primary">Sign in</button>
                    <a href="{{ route('register') }}" class="link-accent">Belum punya akun? Sign up</a>
                </div>
            </form>
        </div>

        <aside class="auth-visual" aria-hidden="true">
            <div class="auth-visual-inner">
                <span class="brand-wordmark">AniVibe</span>
                <p class="visual-quote">Katalog anime, rapi di satu tempat.</p>
                <p>Catat progres, beri skor, dan tandai favorit. Database anime diambil otomatis dari Jikan dan AniList.</p>
            </div>
        </aside>
    </div>
@endsection
