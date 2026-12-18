@extends('layouts.app')

@section('title', 'Profile — AniVibe')

@section('content')
    <div class="container page-narrow">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span aria-hidden="true">/</span>
            <span>Profile</span>
        </nav>

        <header class="page-head">
            <span class="eyebrow-badge">Account</span>
            <h1 class="page-title">Profile</h1>
            <p class="page-subtitle">Update your display name and password.</p>
        </header>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <strong>Please check the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="panel profile-panel" action="{{ route('profil.update') }}" method="POST">
            @csrf
            @method('PUT')

            <section class="profile-section">
                <h2 class="profile-section-title">Account data</h2>

                <p class="field">
                    <label for="name">Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')
                        <span class="field-error" id="name-error">{{ $message }}</span>
                    @enderror
                </p>

                <p class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" value="{{ $user->email }}" disabled>
                    <span class="profile-hint">Email cannot be changed.</span>
                </p>
            </section>

            <div class="profile-divider" aria-hidden="true"></div>

            <section class="profile-section">
                <h2 class="profile-section-title">Change password</h2>

                <p class="field">
                    <label for="password_lama">Current password</label>
                    <input id="password_lama" type="password" name="password_lama" autocomplete="current-password" placeholder="Leave blank to keep your current password" @error('password_lama') aria-invalid="true" aria-describedby="password-lama-error" @enderror>
                    @error('password_lama')
                        <span class="field-error" id="password-lama-error">{{ $message }}</span>
                    @enderror
                </p>

                <p class="field">
                    <label for="password">New password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" placeholder="Minimum 8 characters" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')
                        <span class="field-error" id="password-error">{{ $message }}</span>
                    @enderror
                </p>

                <p class="field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                </p>
            </section>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('home') }}" class="btn btn-ghost">Cancel</a>
            </div>
        </form>
    </div>
@endsection
