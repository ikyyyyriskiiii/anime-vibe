@extends('layouts.app')

@section('title', 'Daftar — AniVibe')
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
        <a class="auth-back" href="{{ route('home') }}" aria-label="Kembali ke beranda">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>

        <section class="auth-panel">
            <a class="brand-wordmark auth-brand" href="{{ route('home') }}">AniVibe</a>

            <div class="auth-form-wrap">
                <div class="auth-heading">
                    <h1>Buat akun</h1>
                    <p>Gabung AniVibe dan mulai susun daftar animemu.</p>
                </div>

                @if (session('error'))
                    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        @foreach ($errors->all() as $pesan)
                            <p>{{ $pesan }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="auth-form">
                    @csrf

                    <label class="auth-field">
                        <span class="field-label">NAMA LENGKAP</span>
                        <span class="input-wrap">
                            <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama kamu" required autofocus autocomplete="name" @error('name') aria-invalid="true" @enderror>
                        </span>
                        @error('name')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="auth-field">
                        <span class="field-label">EMAIL</span>
                        <span class="input-wrap">
                            <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email" @error('email') aria-invalid="true" @enderror>
                        </span>
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="auth-field">
                        <span class="field-label">KATA SANDI</span>
                        <span class="input-wrap">
                            <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <input type="password" name="password" placeholder="Minimal 8 karakter" required autocomplete="new-password" data-password @error('password') aria-invalid="true" @enderror>
                            <button type="button" class="pw-toggle" data-toggle-password aria-label="Tampilkan kata sandi">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </span>
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="auth-field">
                        <span class="field-label">KONFIRMASI KATA SANDI</span>
                        <span class="input-wrap">
                            <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <input type="password" name="password_confirmation" placeholder="Ulangi kata sandi" required autocomplete="new-password" data-password>
                            <button type="button" class="pw-toggle" data-toggle-password aria-label="Tampilkan kata sandi">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </span>
                    </label>

                    <label class="check-wrap auth-terms">
                        <input type="checkbox" name="terms" value="1" @checked(old('terms', true))>
                        <span class="check-box" aria-hidden="true"></span>
                        <span>Saya setuju dengan <a class="auth-link" href="{{ route('ketentuan') }}">Ketentuan Penggunaan</a> dan <a class="auth-link" href="{{ route('privasi') }}">Kebijakan Privasi</a></span>
                    </label>
                    @error('terms')
                        <span class="field-error">{{ $message }}</span>
                    @enderror

                    <button type="submit" class="btn btn-primary btn-block">Buat akun</button>
                </form>

                <p class="auth-foot">Sudah punya akun? <a class="auth-link" href="{{ route('login') }}">Masuk</a></p>
            </div>

            <p class="auth-copyright">&copy; {{ date('Y') }} AniVibe. Hak cipta dilindungi.</p>
        </section>

        <aside class="auth-visual" aria-hidden="true" @if (! empty($posters[0])) style="--cover: url('{{ $posters[0] }}')" @endif>
            @foreach ($posisiPoster as $i => [$kiri, $atas])
                @if (! empty($posters[$i]))
                    <span class="auth-poster" style="left: {{ $kiri }}; top: {{ $atas }}">
                        <img src="{{ $posters[$i] }}" alt="" referrerpolicy="no-referrer">
                    </span>
                @endif
            @endforeach

            <div class="auth-quote">
                <p class="auth-quote-eyebrow">MULAI DAFTARMU</p>
                <p class="auth-quote-title">Susun daftar tontonanmu,<br>beri skor tiap anime</p>
                <div class="auth-stats">
                    <div><strong>{{ number_format($totalAnime) }}</strong><span>ANIME</span></div>
                    <div><strong>{{ number_format($totalGenre) }}</strong><span>GENRE</span></div>
                    <div><strong>100%</strong><span>GRATIS</span></div>
                </div>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="@assetVersi('js/auth.js')" defer></script>
@endpush
