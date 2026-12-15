@extends('layouts.app')

@section('title', 'Akses Ditolak')
@section('main-class', 'page narrow')

@section('content')
    <article class="panel detail">
        <h1>403 &mdash; Akses Ditolak</h1>
        <p class="muted">Anda tidak memiliki izin untuk membuka halaman ini.</p>
        <div class="form-actions">
            <a href="{{ route('home') }}" class="btn btn-primary">Kembali ke Beranda</a>
        </div>
    </article>
@endsection
