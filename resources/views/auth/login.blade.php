@extends('layouts.app')

@section('title', 'Sign in - AniVibe')
@section('auth-layout', '1')

@section('content')
    <div class="auth-screen">
        <section class="auth-panel">
            <a class="brand-wordmark auth-brand" href="{{ route('home') }}">AniVibe</a>

            <div class="auth-form-inner">
                <span class="eyebrow-badge">Selamat datang</span>
                <h1 class="display-h2">Sign in</h1>
                <p class="lead">Gunakan akun yang sudah terdaftar untuk membuka My List-mu.</p>

                @if (session('error'))
                    <div class="alert alert-error">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-error">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('login.store') }}" method="POST">
                    @csrf
                    <p class="field">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="150" required autofocus autocomplete="username"
                               @error('email') aria-invalid="true" @enderror>
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </p>
                    <p class="field">
                        <label for="password">Kata sandi</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               @error('password') aria-invalid="true" @enderror>
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </p>
                    <p class="field field-check">
                        <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat saya</label>
                    </p>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Sign in</button>
                    </div>
                    <p class="auth-alt">Belum punya akun? <a href="{{ route('register') }}" class="link-accent">Sign up</a></p>
                </form>
            </div>
        </section>

        <aside class="auth-visual" @if ($poster) style="--auth-poster: url('{{ $poster }}')" @endif aria-hidden="true">
            <div class="auth-visual-inner">
                <span class="brand-wordmark">AniVibe</span>
                <p class="visual-quote">Katalog anime, rapi di satu tempat.</p>
                <p>Catat progres, beri skor, dan tandai favorit. Database anime diambil otomatis dari Jikan dan AniList.</p>
            </div>
        </aside>
    </div>
@endsection
