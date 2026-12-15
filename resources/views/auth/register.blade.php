@extends('layouts.app')

@section('title', 'Daftar')
@section('main-class', 'page narrow')

@section('content')
    <div class="page-head">
        <div>
            <h1>Daftar Akun</h1>
            <p class="muted small">Buat akun untuk mengelola koleksi, rak, dan ulasan.</p>
        </div>
    </div>

    <form class="panel form" action="{{ route('register.store') }}" method="POST">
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
            <button type="submit" class="btn btn-primary">Daftar</button>
            <a href="{{ route('login') }}" class="btn btn-ghost">Sudah punya akun? Masuk</a>
        </div>
    </form>
@endsection
