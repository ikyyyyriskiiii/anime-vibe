@extends('layouts.app')

@section('title', 'Edit Rak - AniVibe')
@section('main-class', 'page narrow')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('rak.index') }}" class="back-link">&larr; Kembali ke rak</a>
            <span class="eyebrow-badge">Rak pribadi</span>
            <h1>Edit rak</h1>
        </div>
    </div>

    @include('rak._form', ['rak' => $rak, 'submitLabel' => 'Perbarui'])
@endsection
