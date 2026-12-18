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
        <div class="field">
            <label for="rating">Rating (1 - 10)</label>
            @include('ulasan._rating-dropdown', ['nilai' => (int) old('rating', $ulasan->rating ?? 8), 'id' => 'rating'])
            @error('rating')
                <span class="field-error" id="rating-error">{{ $message }}</span>
            @enderror
        </div>
        <p class="field">
            <label for="tanggal_tonton">Tanggal tonton</label>
            <input id="tanggal_tonton" type="date" name="tanggal_tonton"
                   value="{{ old('tanggal_tonton', isset($ulasan) && $ulasan->tanggal_tonton ? $ulasan->tanggal_tonton->toDateString() : '') }}" @error('tanggal_tonton') aria-invalid="true" aria-describedby="tanggal_tonton-error" @enderror>
            @error('tanggal_tonton')
                <span class="field-error" id="tanggal_tonton-error">{{ $message }}</span>
            @enderror
        </p>
    </div>
    <p class="field">
        <label for="komentar">Komentar</label>
        <textarea id="komentar" name="komentar" rows="4" maxlength="1000" @error('komentar') aria-invalid="true" aria-describedby="komentar-error" @enderror>{{ old('komentar', $ulasan->komentar ?? '') }}</textarea>
        @error('komentar')
            <span class="field-error" id="komentar-error">{{ $message }}</span>
        @enderror
    </p>
    <p class="field">
        <label for="foto_hasil">Foto hasil tonton (jpg/png/webp, maks 2 MB)</label>
        <input id="foto_hasil" type="file" name="foto_hasil" accept="image/*" @error('foto_hasil') aria-invalid="true" aria-describedby="foto_hasil-error" @enderror>
        @error('foto_hasil')
            <span class="field-error" id="foto_hasil-error">{{ $message }}</span>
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
