@extends('layouts.app')

@section('title', 'Edit Ulasan')
@section('main-class', 'page narrow')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.show', $ulasan->anime_id) }}" class="back-link muted small">&larr; Kembali ke detail anime</a>
            <h1>Edit Ulasan</h1>
        </div>
    </div>

    @include('ulasan._form', ['ulasan' => $ulasan, 'action' => route('ulasan.update', $ulasan), 'method' => 'PUT', 'submitLabel' => 'Perbarui'])
@endsection
