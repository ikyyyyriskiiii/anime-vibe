@extends('layouts.app')

@section('title', 'Edit Rak')
@section('main-class', 'page narrow')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('rak.index') }}" class="back-link muted small">&larr; Kembali ke rak</a>
            <h1>Edit Rak</h1>
        </div>
    </div>

    @include('rak._form', ['rak' => $rak, 'submitLabel' => 'Perbarui'])
@endsection
