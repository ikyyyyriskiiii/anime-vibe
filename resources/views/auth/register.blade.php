@extends('layouts.app')

@section('title', 'Sign up - AniVibe')
@section('auth-layout', '1')

@section('content')
    <div class="auth-screen">
        <section class="auth-panel">
            <a class="brand-wordmark auth-brand" href="{{ route('home') }}">AniVibe</a>

            <div class="auth-form-inner">
                <span class="eyebrow-badge">Akun baru</span>
                <h1 class="display-h2">Create free account</h1>
                <p class="lead">Buat akun untuk menyimpan daftar anime pribadimu.</p>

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

                <form action="{{ route('register.store') }}" method="POST">
                    @csrf
                    <p class="field">
                        <label for="name">Nama</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="100" required autofocus autocomplete="name"
                               @error('name') aria-invalid="true" @enderror>
                        @error('name')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </p>
                    <p class="field">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="150" required autocomplete="email"
                               @error('email') aria-invalid="true" @enderror>
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </p>
                    <p class="field">
                        <label for="password">Kata sandi (min. 6 karakter)</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password"
                               @error('password') aria-invalid="true" @enderror>
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </p>
                    <p class="field">
                        <label for="password_confirmation">Konfirmasi kata sandi</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                    </p>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Sign up</button>
                    </div>
                    <p class="auth-alt">Sudah punya akun? <a href="{{ route('login') }}" class="link-accent">Sign in</a></p>
                </form>
            </div>
        </section>

        <aside class="auth-visual" @if ($poster) style="--auth-poster: url('{{ $poster }}')" @endif aria-hidden="true">
            <div class="auth-visual-inner">
                <span class="brand-wordmark">AniVibe</span>
                <p class="visual-quote">Mulai daftar pribadimu hari ini.</p>
                <p>Tambah anime dari Catalog, catat episode yang sudah ditonton, dan tulis ulasan untuk tiap judul.</p>
            </div>
        </aside>
    </div>
@endsection
