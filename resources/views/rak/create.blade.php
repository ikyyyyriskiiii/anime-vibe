@extends('layouts.app')

@section('title', 'Rak Baru - AniVibe')
@section('main-class', 'page narrow')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('rak.index') }}" class="back-link">&larr; Kembali ke rak</a>
            <span class="eyebrow-badge">Rak pribadi</span>
            <h1>Rak baru</h1>
        </div>
    </div>

    @include('rak._form', ['rak' => null, 'submitLabel' => 'Simpan'])
@endsection
