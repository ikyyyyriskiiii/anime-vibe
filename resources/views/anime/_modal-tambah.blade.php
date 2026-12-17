@auth
    <div class="modal-backdrop" id="add-modal" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="add-modal-title">
            <div class="modal-head">
                <div>
                    <span class="eyebrow-badge">Add to List</span>
                    <h2 class="display-h3" id="add-modal-title" data-modal-title>Add to My List</h2>
                </div>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>

            <form id="add-modal-form" method="POST" action="#">
                @csrf
                <p class="field">
                    <label for="add-status">Status</label>
                    <select id="add-status" name="status">
                        @foreach (['Belum ditonton', 'Sedang ditonton', 'Selesai', 'Ditunda', 'Dibatalkan'] as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </p>
                <div class="form-grid">
                    <p class="field">
                        <label for="add-episode">Episode ditonton</label>
                        <input id="add-episode" type="number" name="episode_ditonton" min="0" max="10000" placeholder="0">
                    </p>
                    <p class="field">
                        <label for="add-skor">Skor (0 - 10)</label>
                        <input id="add-skor" type="number" name="skor" min="0" max="10" step="0.01" placeholder="-">
                    </p>
                </div>
                <p class="field field-check">
                    <label><input type="checkbox" id="add-favorit" name="favorit" value="1"> Tandai favorit</label>
                </p>
                <p class="field">
                    <label for="add-catatan">Catatan pribadi</label>
                    <textarea id="add-catatan" name="catatan" rows="3" placeholder="Kesan, rekomendasi, atau hal yang ingin diingat..."></textarea>
                </p>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save to List</button>
                    <button type="button" class="btn" data-modal-close>Cancel</button>
                </div>
            </form>
        </div>
    </div>
@endauth
