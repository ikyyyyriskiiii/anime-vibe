@extends('layouts.app')

@section('title', 'Lupa Kata Sandi — AniVibe')
@section('body-class', 'auth-body')

@section('auth-layout', '1')

@php
    $posisiPoster = [
        ['7.625%', '8.594%'],
        ['7.625%', '39.258%'],
        ['36.875%', '11.328%'],
        ['36.875%', '41.992%'],
        ['66.125%', '8.594%'],
        ['66.125%', '39.258%'],
    ];
@endphp

@section('content')
    <div class="auth-screen">
        <section class="auth-panel">
            <a class="brand-wordmark auth-brand" href="{{ route('home') }}">AniVibe</a>

            <div class="auth-form-wrap">
                <div class="auth-heading">
                    <h1>Lupa Kata Sandi</h1>
                    <p>Masukkan email akunmu untuk menerima tautan reset kata sandi.</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-sukses" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        @foreach ($errors->all() as $pesan)
                            <p>{{ $pesan }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="auth-form">
                    @csrf

                    <label class="auth-field">
                        <span class="field-label">EMAIL</span>
                        <span class="input-wrap">
                            <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus autocomplete="email" @error('email') aria-invalid="true" @enderror>
                        </span>
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <button type="submit" class="btn btn-primary btn-block">Kirim Tautan Reset</button>
                </form>

                <p class="auth-foot">Ingat kata sandi? <a class="auth-link" href="{{ route('login') }}">Sign in</a></p>
            </div>

            <p class="auth-copyright">&copy; {{ date('Y') }} AniVibe. All rights reserved.</p>
        </section>

        <aside class="auth-visual" aria-hidden="true">
            @foreach ($posisiPoster as $i => [$kiri, $atas])
                @if (! empty($posters[$i]))
                    <span class="auth-poster" style="left: {{ $kiri }}; top: {{ $atas }}">
                        <img src="{{ $posters[$i] }}" alt="" referrerpolicy="no-referrer">
                    </span>
                @endif
            @endforeach

            <div class="auth-quote">
                <p class="auth-quote-eyebrow">ACCOUNT RECOVERY</p>
                <p class="auth-quote-title">Reset your password,<br>get back to your list</p>
                <div class="auth-stats">
                    <div><strong>{{ number_format($totalAnime) }}</strong><span>ANIME</span></div>
                    <div><strong>{{ number_format($totalGenre) }}</strong><span>GENRES</span></div>
                    <div><strong>100%</strong><span>FREE</span></div>
                </div>
            </div>
        </aside>
    </div>
@endsection

