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

<div class="anilist-search">
    <label for="anilist-q">Cari dari Jikan / MyAnimeList (cadangan AniList, isi otomatis)</label>
    <div class="field-search">
        <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input id="anilist-q" type="search" placeholder="Cari anime..." autocomplete="off" aria-label="Cari anime di Jikan / MyAnimeList">
        <button type="button" id="anilist-btn" class="visually-hidden" tabindex="-1" aria-hidden="true">Cari</button>
    </div>
    <p id="anilist-status" class="small muted" hidden></p>
    <ul id="anilist-results" class="anilist-results"></ul>
</div>

<div class="form-grid">
    <div class="field">
        <label for="judul">Judul</label>
        <input id="judul" type="text" name="judul" maxlength="200"
               value="{{ old('judul', $anime->judul ?? '') }}" required @error('judul') aria-invalid="true" aria-describedby="judul-error" @enderror>
        @error('judul')
            <span class="field-error" id="judul-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="judul_alternatif">Judul Alternatif</label>
        <input id="judul_alternatif" type="text" name="judul_alternatif" maxlength="200"
               value="{{ old('judul_alternatif', $anime->judul_alternatif ?? '') }}" @error('judul_alternatif') aria-invalid="true" aria-describedby="judul_alternatif-error" @enderror>
        @error('judul_alternatif')
            <span class="field-error" id="judul_alternatif-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="tahun">Tahun</label>
        <input id="tahun" type="number" name="tahun" min="1917" max="2100"
               value="{{ old('tahun', $anime->tahun ?? '') }}" @error('tahun') aria-invalid="true" aria-describedby="tahun-error" @enderror>
        @error('tahun')
            <span class="field-error" id="tahun-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="skor">Skor publik (0 - 10)</label>
        <input id="skor" type="number" step="0.01" min="0" max="10" name="skor"
               value="{{ old('skor', $anime->skor ?? '') }}" @error('skor') aria-invalid="true" aria-describedby="skor-error" @enderror>
        @error('skor')
            <span class="field-error" id="skor-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label id="tipe-label">Tipe</label>
        @include('anime._select-dropdown', [
            'id' => 'tipe',
            'options' => collect(['TV', 'Movie', 'OVA', 'ONA', 'Special', 'Music'])->mapWithKeys(fn ($o) => [$o => $o])->all(),
            'value' => $anime->tipe ?? '',
            'placeholder' => '-',
        ])
        @error('tipe')
            <span class="field-error" id="tipe-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label id="status_tayang-label">Status tayang</label>
        @include('anime._select-dropdown', [
            'id' => 'status_tayang',
            'options' => ['Airing' => 'Sedang Tayang', 'Finished' => 'Selesai', 'Upcoming' => 'Akan Datang'],
            'value' => $anime->status_tayang ?? '',
            'placeholder' => '-',
        ])
        @error('status_tayang')
            <span class="field-error" id="status_tayang-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label id="musim-label">Musim</label>
        @include('anime._select-dropdown', [
            'id' => 'musim',
            'options' => ['winter' => 'Winter', 'spring' => 'Spring', 'summer' => 'Summer', 'fall' => 'Fall'],
            'value' => $anime->musim ?? '',
            'placeholder' => '-',
        ])
        @error('musim')
            <span class="field-error" id="musim-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="studio">Studio</label>
        <input id="studio" type="text" name="studio" maxlength="120"
               value="{{ old('studio', $anime->studio ?? '') }}" @error('studio') aria-invalid="true" aria-describedby="studio-error" @enderror>
        @error('studio')
            <span class="field-error" id="studio-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="genre">Genre (pisahkan dengan koma)</label>
        <input id="genre" type="text" name="genre" maxlength="200" placeholder="contoh: Adventure, Drama, Fantasy"
               value="{{ old('genre', $anime->genre ?? '') }}" @error('genre') aria-invalid="true" aria-describedby="genre-error" @enderror>
        @error('genre')
            <span class="field-error" id="genre-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="episode">Total episode</label>
        <input id="episode" type="number" min="1" name="episode"
               value="{{ old('episode', $anime->episode ?? '') }}" @error('episode') aria-invalid="true" aria-describedby="episode-error" @enderror>
        @error('episode')
            <span class="field-error" id="episode-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="poster_file">Upload Poster (jpg/png/webp, maks 2 MB)</label>
        <input id="poster_file" type="file" name="poster_file" accept="image/*" @error('poster_file') aria-invalid="true" aria-describedby="poster_file-error" @enderror>
        @error('poster_file')
            <span class="field-error" id="poster_file-error">{{ $message }}</span>
        @enderror
        @if (!empty($anime?->poster_url))
            <img class="ulasan-foto" src="{{ $anime->poster_url }}" alt="Poster saat ini">
        @endif
    </div>

    <div class="field">
        <label for="poster_url">URL Poster</label>
        <input id="poster_url" type="url" name="poster_url" maxlength="500" placeholder="https://..."
               value="{{ old('poster_url', $anime->poster_url ?? '') }}" @error('poster_url') aria-invalid="true" aria-describedby="poster_url-error" @enderror>
        @error('poster_url')
            <span class="field-error" id="poster_url-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field field-full">
        <label for="trailer_youtube_id">YouTube Trailer ID</label>
        <input id="trailer_youtube_id" type="text" name="trailer_youtube_id" maxlength="32" placeholder="contoh: tR8YH0G67Rk"
               value="{{ old('trailer_youtube_id', $anime->trailer_youtube_id ?? '') }}" @error('trailer_youtube_id') aria-invalid="true" aria-describedby="trailer_youtube_id-error" @enderror>
        @error('trailer_youtube_id')
            <span class="field-error" id="trailer_youtube_id-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field field-full">
        <label for="sinopsis">Sinopsis</label>
        <textarea id="sinopsis" name="sinopsis" rows="5" @error('sinopsis') aria-invalid="true" aria-describedby="sinopsis-error" @enderror>{{ old('sinopsis', $anime->sinopsis ?? '') }}</textarea>
        @error('sinopsis')
            <span class="field-error" id="sinopsis-error">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="form-actions">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a href="{{ route('anime.index') }}" class="btn btn-ghost">Batal</a>
</div>

<script src="@assetVersi('js/select-dropdown.js')" defer></script>
<script src="@assetVersi('js/anime-form.js')" defer></script>
