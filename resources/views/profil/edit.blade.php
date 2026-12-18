@extends('layouts.app')

@section('title', 'Profil - AniVibe')

@section('content')
    <div class="container page-narrow">
        <div class="page-head">
            <div>
                <span class="eyebrow-badge">Akun</span>
                <h1>Profil</h1>
                <p class="muted">Ubah nama tampilan dan kata sandi akun AniVibe kamu.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Periksa kembali isian berikut:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="form panel" action="{{ route('profil.update') }}" method="POST">
            @csrf
            @method('PUT')

            <p class="field">
                <label for="name">Nama</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
            </p>

            <p class="field">
                <label for="email">Email</label>
                <input id="email" type="email" value="{{ $user->email }}" disabled>
            </p>

            <p class="field">
                <label for="password_lama">Kata sandi lama</label>
                <input id="password_lama" type="password" name="password_lama" autocomplete="current-password" placeholder="Isi hanya jika ingin mengganti kata sandi">
            </p>

            <p class="field">
                <label for="password">Kata sandi baru</label>
                <input id="password" type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter">
            </p>

            <p class="field">
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
            </p>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('home') }}" class="btn btn-ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
