@extends('layouts.app')

@section('title', 'Tambah Anime')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link muted small">&larr; Kembali ke koleksi</a>
            <h1>Tambah Anime</h1>
        </div>
    </div>

    <form class="panel form" action="{{ route('anime.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('anime._form', ['submitLabel' => 'Simpan'])
    </form>
@endsection
