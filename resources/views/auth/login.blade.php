@extends('layouts.app')

@section('title', 'Masuk')
@section('main-class', 'page narrow')

@section('content')
    <div class="page-head">
        <div>
            <h1>Masuk</h1>
            <p class="muted small">Gunakan akun yang sudah terdaftar.</p>
        </div>
    </div>

    <form class="panel form" action="{{ route('login.store') }}" method="POST">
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
@endsection
