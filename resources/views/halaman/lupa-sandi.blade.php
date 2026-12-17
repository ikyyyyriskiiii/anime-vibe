@extends('layouts.app')

@section('title', 'Lupa Kata Sandi — AniVibe')

@section('content')
    <div class="container page-narrow">
        <header class="page-head" data-reveal>
            <h1 class="page-title">Lupa Kata Sandi</h1>
            <p class="page-subtitle">Reset kata sandi akun AniVibe.</p>
        </header>

        <div class="panel prose-panel" data-reveal>
            <p>Fitur reset otomatis lewat email belum tersedia di AniVibe. Untuk mengatur ulang kata sandi, hubungi admin melalui email <a class="auth-link" href="mailto:admin@animevibe.test">admin@animevibe.test</a> dan sertakan email akunmu.</p>
            <p>Admin akan mengatur ulang kata sandi akunmu, lalu kamu bisa langsung masuk di halaman <a class="auth-link" href="{{ route('login') }}">Sign in</a>.</p>
            <a class="btn btn-secondary" href="{{ route('login') }}">Back to Sign in</a>
        </div>
    </div>
@endsection
