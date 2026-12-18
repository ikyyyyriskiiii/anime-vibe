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
    <div class="anilist-row">
        <input id="anilist-q" type="search" placeholder="contoh: Frieren" autocomplete="off">
        <button type="button" id="anilist-btn" class="btn">Cari</button>
    </div>
    <p id="anilist-status" class="small muted" hidden></p>
    <ul id="anilist-results" class="anilist-results"></ul>
</div>

<div class="form-grid">
    <p class="field">
        <label for="judul">Judul</label>
        <input id="judul" type="text" name="judul" maxlength="200"
               value="{{ old('judul', $anime->judul ?? '') }}" required @error('judul') aria-invalid="true" aria-describedby="judul-error" @enderror>
        @error('judul')
            <span class="field-error" id="judul-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="judul_alternatif">Judul Alternatif</label>
        <input id="judul_alternatif" type="text" name="judul_alternatif" maxlength="200"
               value="{{ old('judul_alternatif', $anime->judul_alternatif ?? '') }}" @error('judul_alternatif') aria-invalid="true" aria-describedby="judul_alternatif-error" @enderror>
        @error('judul_alternatif')
            <span class="field-error" id="judul_alternatif-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="tahun">Tahun</label>
        <input id="tahun" type="number" name="tahun" min="1917" max="2100"
               value="{{ old('tahun', $anime->tahun ?? '') }}" @error('tahun') aria-invalid="true" aria-describedby="tahun-error" @enderror>
        @error('tahun')
            <span class="field-error" id="tahun-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="skor">Skor publik (0 - 10)</label>
        <input id="skor" type="number" step="0.01" min="0" max="10" name="skor"
               value="{{ old('skor', $anime->skor ?? '') }}" @error('skor') aria-invalid="true" aria-describedby="skor-error" @enderror>
        @error('skor')
            <span class="field-error" id="skor-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="tipe">Tipe</label>
        <select id="tipe" name="tipe">
            <option value="">-</option>
            @foreach (['TV', 'Movie', 'OVA', 'ONA', 'Special', 'Music'] as $opsi)
                <option value="{{ $opsi }}" @selected(old('tipe', $anime->tipe ?? '') === $opsi)>{{ $opsi }}</option>
            @endforeach
        </select>
        @error('tipe')
            <span class="field-error" id="tipe-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="status_tayang">Status tayang</label>
        <select id="status_tayang" name="status_tayang">
            <option value="">-</option>
            @foreach (['Airing' => 'Sedang Tayang', 'Finished' => 'Selesai', 'Upcoming' => 'Akan Datang'] as $val => $label)
                <option value="{{ $val }}" @selected(old('status_tayang', $anime->status_tayang ?? '') === $val)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status_tayang')
            <span class="field-error" id="status_tayang-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="musim">Musim</label>
        <select id="musim" name="musim">
            <option value="">-</option>
            @foreach (['winter' => 'Winter', 'spring' => 'Spring', 'summer' => 'Summer', 'fall' => 'Fall'] as $val => $label)
                <option value="{{ $val }}" @selected(old('musim', $anime->musim ?? '') === $val)>{{ $label }}</option>
            @endforeach
        </select>
        @error('musim')
            <span class="field-error" id="musim-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="studio">Studio</label>
        <input id="studio" type="text" name="studio" maxlength="120"
               value="{{ old('studio', $anime->studio ?? '') }}" @error('studio') aria-invalid="true" aria-describedby="studio-error" @enderror>
        @error('studio')
            <span class="field-error" id="studio-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="genre">Genre (pisahkan dengan koma)</label>
        <input id="genre" type="text" name="genre" maxlength="200" placeholder="contoh: Adventure, Drama, Fantasy"
               value="{{ old('genre', $anime->genre ?? '') }}" @error('genre') aria-invalid="true" aria-describedby="genre-error" @enderror>
        @error('genre')
            <span class="field-error" id="genre-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="episode">Total episode</label>
        <input id="episode" type="number" min="1" name="episode"
               value="{{ old('episode', $anime->episode ?? '') }}" @error('episode') aria-invalid="true" aria-describedby="episode-error" @enderror>
        @error('episode')
            <span class="field-error" id="episode-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="poster_file">Upload Poster (jpg/png/webp, maks 2 MB)</label>
        <input id="poster_file" type="file" name="poster_file" accept="image/*" @error('poster_file') aria-invalid="true" aria-describedby="poster_file-error" @enderror>
        @error('poster_file')
            <span class="field-error" id="poster_file-error">{{ $message }}</span>
        @enderror
        @if (!empty($anime?->poster_url))
            <img class="ulasan-foto" src="{{ $anime->poster_url }}" alt="Poster saat ini">
        @endif
    </p>

    <p class="field">
        <label for="poster_url">URL Poster</label>
        <input id="poster_url" type="url" name="poster_url" maxlength="500" placeholder="https://..."
               value="{{ old('poster_url', $anime->poster_url ?? '') }}" @error('poster_url') aria-invalid="true" aria-describedby="poster_url-error" @enderror>
        @error('poster_url')
            <span class="field-error" id="poster_url-error">{{ $message }}</span>
        @enderror
    </p>

    <p class="field">
        <label for="trailer_youtube_id">YouTube Trailer ID</label>
        <input id="trailer_youtube_id" type="text" name="trailer_youtube_id" maxlength="32" placeholder="contoh: tR8YH0G67Rk"
               value="{{ old('trailer_youtube_id', $anime->trailer_youtube_id ?? '') }}" @error('trailer_youtube_id') aria-invalid="true" aria-describedby="trailer_youtube_id-error" @enderror>
        @error('trailer_youtube_id')
            <span class="field-error" id="trailer_youtube_id-error">{{ $message }}</span>
        @enderror
    </p>
</div>

<p class="field">
    <label for="sinopsis">Sinopsis</label>
    <textarea id="sinopsis" name="sinopsis" rows="5" @error('sinopsis') aria-invalid="true" aria-describedby="sinopsis-error" @enderror>{{ old('sinopsis', $anime->sinopsis ?? '') }}</textarea>
    @error('sinopsis')
        <span class="field-error" id="sinopsis-error">{{ $message }}</span>
    @enderror
</p>

<div class="form-actions">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a href="{{ route('anime.index') }}" class="btn btn-ghost">Batal</a>
</div>

<script src="@assetVersi('js/anime-form.js')" defer></script>
