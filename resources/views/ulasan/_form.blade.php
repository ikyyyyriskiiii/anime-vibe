@if ($errors->any())
    <div class="alert alert-error">
        <strong>Periksa kembali isian berikut:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form class="form panel form-panel" action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="form-grid">
        <p class="field">
            <label for="rating">Rating (1 - 10)</label>
            <input id="rating" type="number" name="rating" min="1" max="10" value="{{ old('rating', $ulasan->rating ?? 8) }}" required>
            @error('rating')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </p>
        <p class="field">
            <label for="tanggal_tonton">Tanggal tonton</label>
            <input id="tanggal_tonton" type="date" name="tanggal_tonton"
                   value="{{ old('tanggal_tonton', isset($ulasan) && $ulasan->tanggal_tonton ? $ulasan->tanggal_tonton->toDateString() : '') }}">
            @error('tanggal_tonton')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </p>
    </div>
    <p class="field">
        <label for="komentar">Komentar</label>
        <textarea id="komentar" name="komentar" rows="4" maxlength="1000">{{ old('komentar', $ulasan->komentar ?? '') }}</textarea>
        @error('komentar')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </p>
    <p class="field">
        <label for="foto_hasil">Foto hasil tonton (jpg/png/webp, maks 2 MB)</label>
        <input id="foto_hasil" type="file" name="foto_hasil" accept="image/*">
        @error('foto_hasil')
            <span class="field-error">{{ $message }}</span>
        @enderror
        @if (!empty($ulasan?->foto_hasil))
            <img class="ulasan-foto" src="{{ asset('storage/' . $ulasan->foto_hasil) }}" alt="Foto ulasan">
        @endif
    </p>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ route('anime.show', $ulasan->anime_id ?? '#') }}" class="btn btn-ghost">Batal</a>
    </div>
</form>
