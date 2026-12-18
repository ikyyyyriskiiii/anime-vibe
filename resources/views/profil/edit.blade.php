@extends('layouts.app')

@section('title', 'Profil — AniVibe')

@section('content')
    <div class="container page-form">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <span aria-hidden="true">/</span>
            <span>Profil</span>
        </nav>

        <header class="page-head">
            <span class="eyebrow-badge">Akun</span>
            <h1 class="page-title">Profil</h1>
            <p class="page-subtitle">Ubah nama tampilan dan kata sandi akun AniVibe kamu.</p>
        </header>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <strong>Periksa kembali isian berikut:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="panel profile-panel" action="{{ route('profil.update') }}" method="POST">
            @csrf
            @method('PUT')

            <section class="profile-section">
                <h2 class="profile-section-title">Data Akun</h2>

                <div class="profile-fields">
                <p class="field">
                    <label for="name">Nama</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')
                        <span class="field-error" id="name-error">{{ $message }}</span>
                    @enderror
                </p>

                <p class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" value="{{ $user->email }}" disabled>
                    <span class="profile-hint">Email tidak dapat diubah.</span>
                </p>
                </div>
            </section>

            <div class="profile-divider" aria-hidden="true"></div>

            <section class="profile-section">
                <h2 class="profile-section-title">Ganti Kata Sandi</h2>

                <div class="profile-fields profile-fields-3">
                <p class="field">
                    <label for="password_lama">Kata sandi lama</label>
                    <span class="input-wrap">
                        <input id="password_lama" type="password" name="password_lama" autocomplete="current-password" placeholder="Isi hanya jika ingin mengganti kata sandi" data-password @error('password_lama') aria-invalid="true" aria-describedby="password-lama-error" @enderror>
                        <button type="button" class="pw-toggle" data-toggle-password aria-label="Tampilkan kata sandi">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                    @error('password_lama')
                        <span class="field-error" id="password-lama-error">{{ $message }}</span>
                    @enderror
                </p>

                <p class="field">
                    <label for="password">Kata sandi baru</label>
                    <span class="input-wrap">
                        <input id="password" type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" data-password @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="pw-toggle" data-toggle-password aria-label="Tampilkan kata sandi">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                    @error('password')
                        <span class="field-error" id="password-error">{{ $message }}</span>
                    @enderror
                </p>

                <p class="field">
                    <label for="password_confirmation">Ulangi kata sandi baru</label>
                    <span class="input-wrap">
                        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" data-password>
                        <button type="button" class="pw-toggle" data-toggle-password aria-label="Tampilkan kata sandi">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                </p>
                </div>
            </section>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('home') }}" class="btn btn-ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="@assetVersi('js/auth.js')" defer></script>
@endpush
