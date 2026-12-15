@extends('layouts.app')

@section('title', 'Rak Baru')
@section('main-class', 'page narrow')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('rak.index') }}" class="back-link muted small">&larr; Kembali ke rak</a>
            <h1>Rak Baru</h1>
        </div>
    </div>

    @include('rak._form', ['rak' => null, 'submitLabel' => 'Simpan'])
@endsection
