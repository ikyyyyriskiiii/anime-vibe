@extends('layouts.app')

@section('title', 'Edit Anime')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link muted small">&larr; Kembali ke koleksi</a>
            <h1>Edit Anime</h1>
        </div>
    </div>

    <form class="panel form" action="{{ route('anime.update', $anime) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('anime._form', ['submitLabel' => 'Perbarui'])
    </form>
@endsection
