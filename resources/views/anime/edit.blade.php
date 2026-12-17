@extends('layouts.app')

@section('title', 'Edit Anime - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link">&larr; Catalog</a>
            <span class="eyebrow-badge">Admin</span>
            <h1>Edit Anime</h1>
        </div>
    </div>

    <form class="form" action="{{ route('anime.update', $anime) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('anime._form', ['submitLabel' => 'Update'])
    </form>
@endsection
