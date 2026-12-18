@php
    $opsiStatus = [
        'Sedang ditonton' => 'Sedang ditonton',
        'Selesai' => 'Selesai',
        'Belum ditonton' => 'Belum ditonton',
        'Ditunda' => 'Ditunda',
        'Dibatalkan' => 'Dibatalkan',
    ];
@endphp

<div class="modal-overlay" id="add-modal" data-base="{{ url('/anime') }}" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="add-modal-title">
        <div class="modal-head">
            <h2 class="modal-title" id="add-modal-title" data-modal-title>Tambah ke Daftar Saya</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="#" id="add-modal-form">
            @csrf

            <div class="modal-preview">
                <span class="modal-poster" data-modal-poster-wrap>
                    <span class="poster-fallback" data-modal-fallback data-fb-hue="" aria-hidden="true" hidden><span data-modal-fallback-text>A</span></span>
                    <img src="" alt="" data-modal-poster>
                </span>
                <div class="modal-preview-info">
                    <p class="modal-anime-title" data-modal-judul>&mdash;</p>
                    <p class="modal-anime-meta" data-modal-meta></p>
                </div>
            </div>

            <div class="modal-divider" aria-hidden="true"></div>

            <div class="modal-field">
                <span class="modal-label">STATUS</span>
                <div class="opt-pills" data-status-group>
                    @foreach ($opsiStatus as $val => $label)
                        <label class="opt-pill">
                            <input type="radio" name="status" value="{{ $val }}">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="modal-field">
                <span class="modal-label">SKOR KAMU</span>
                <div class="score-grid" data-score-group>
                    @for ($i = 1; $i <= 10; $i++)
                        <button type="button" class="score-btn" data-score="{{ $i }}" aria-label="Skor {{ $i }}">{{ $i }}</button>
                    @endfor
                    <input type="hidden" name="skor" value="" data-skor-input>
                </div>
            </div>

            <div class="modal-field">
                <span class="modal-label">EPISODE DITONTON</span>
                <div class="episode-stepper">
                    <button type="button" class="step-btn step-lg" data-modal-step="-1" aria-label="Kurangi episode">-</button>
                    <button type="button" class="step-btn step-lg" data-modal-step="1" aria-label="Tambah episode">+</button>
                    <input type="number" name="episode_ditonton" class="episode-input" min="0" value="" placeholder="0" data-episode-input aria-label="Episode ditonton">
                    <span class="episode-total">/ <span data-modal-total>0</span> episode</span>
                </div>
            </div>

            <label class="modal-toggle-row">
                <span>
                    <span class="modal-label">FAVORIT</span>
                    <span class="modal-toggle-sub">Tandai sebagai favorit</span>
                </span>
                <input type="checkbox" name="favorit" value="1" class="switch" data-favorit-toggle>
            </label>

            <div class="modal-field">
                <label class="modal-label" for="add-modal-catatan">CATATAN</label>
                <textarea id="add-modal-catatan" name="catatan" rows="2" maxlength="500" placeholder="Catatan pribadi (opsional)" data-catatan-input></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan ke Daftar</button>
            </div>
        </form>
    </div>
</div>
