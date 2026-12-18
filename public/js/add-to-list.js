(function () {
  var modal = document.getElementById('add-modal');
  if (!modal) return;

  var form = document.getElementById('add-modal-form');
  var base = modal.getAttribute('data-base') || '';
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var titleEl = modal.querySelector('[data-modal-title]');
  var judulEl = modal.querySelector('[data-modal-judul]');
  var metaEl = modal.querySelector('[data-modal-meta]');
  var posterWrap = modal.querySelector('[data-modal-poster-wrap]');
  var posterImg = modal.querySelector('[data-modal-poster]');
  var totalEl = modal.querySelector('[data-modal-total]');
  var episodeInput = modal.querySelector('[data-episode-input]');
  var skorInput = modal.querySelector('[data-skor-input]');
  var favToggle = modal.querySelector('[data-favorit-toggle]');
  var catatanInput = modal.querySelector('[data-catatan-input]');
  var pemicu = null;
  var statusRadios = modal.querySelectorAll('input[name="status"]');
  var scoreBtns = modal.querySelectorAll('[data-score]');
  var stepBtns = modal.querySelectorAll('[data-modal-step]');
  var totalEpisode = 0;

  function setScore(val) {
    var nilai = val !== null && val !== undefined && val !== '' ? String(val) : '';
    skorInput.value = nilai;
    scoreBtns.forEach(function (b) {
      b.classList.toggle('is-active', b.getAttribute('data-score') === nilai);
    });
  }

  function setStatus(val) {
    statusRadios.forEach(function (r) {
      r.checked = r.value === val;
    });
  }

  function clampEpisode() {
    var v = parseInt(episodeInput.value, 10);
    if (isNaN(v) || v < 0) v = 0;
    if (totalEpisode > 0 && v > totalEpisode) v = totalEpisode;
    if (episodeInput.value !== '') episodeInput.value = v;
    return v;
  }

  function openModal(btn) {
    var id = btn.getAttribute('data-id');
    if (!id) return;

    form.action = base + '/' + id + '/tambah';
    var isEdit = !!btn.getAttribute('data-status');
    titleEl.textContent = isEdit ? 'Ubah Daftar Saya' : 'Tambah ke Daftar Saya';

    judulEl.textContent = btn.getAttribute('data-judul') || '-';
    var meta = [];
    var tipe = btn.getAttribute('data-tipe');
    var tahun = btn.getAttribute('data-tahun');
    totalEpisode = parseInt(btn.getAttribute('data-episode-total') || '0', 10) || 0;
    if (tipe) meta.push(tipe);
    if (tahun) meta.push(tahun);
    if (totalEpisode) meta.push(totalEpisode + ' eps');
    metaEl.textContent = meta.join(' · ');

    var poster = btn.getAttribute('data-poster');
    var judulAnime = btn.getAttribute('data-judul') || 'Anime';
    var fallbackEl = modal.querySelector('[data-modal-fallback]');
    if (poster) {
      posterImg.src = poster;
      posterImg.alt = 'Poster ' + judulAnime;
      posterImg.hidden = false;
      if (fallbackEl) fallbackEl.hidden = true;
    } else {
      posterImg.removeAttribute('src');
      posterImg.hidden = true;
      if (fallbackEl) {
        var teks = judulAnime.trim().charAt(0).toUpperCase() || 'A';
        var teksEl = fallbackEl.querySelector('[data-modal-fallback-text]');
        if (teksEl) teksEl.textContent = teks;
        var hue = 0;
        for (var i = 0; i < judulAnime.length; i++) hue = (hue * 31 + judulAnime.charCodeAt(i)) % 360;
        fallbackEl.style.setProperty('--fb-hue', String(hue));
        fallbackEl.hidden = false;
      }
    }
    posterWrap.hidden = false;

    totalEl.textContent = totalEpisode > 0 ? String(totalEpisode) : '?';
    if (totalEpisode > 0) {
      episodeInput.max = String(totalEpisode);
    } else {
      episodeInput.removeAttribute('max');
    }

    var statusAwal = btn.getAttribute('data-status') || 'Sedang ditonton';
    setStatus(statusAwal);

    var skor = btn.getAttribute('data-skor');
    setScore(skor !== null && skor !== '' ? Math.round(parseFloat(skor)) : '');

    episodeInput.value = btn.getAttribute('data-episode') || '';
    favToggle.checked = btn.getAttribute('data-favorit') === '1';
    if (catatanInput) catatanInput.value = btn.getAttribute('data-catatan') || '';

    pemicu = btn;
    modal.hidden = false;
    document.body.classList.add('modal-open');
    episodeInput.focus({ preventScroll: true });
  }

  function closeModal() {
    modal.hidden = true;
    document.body.classList.remove('modal-open');
    if (pemicu) {
      pemicu.focus({ preventScroll: true });
      pemicu = null;
    }
  }

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-add-anime]');
    if (trigger) {
      e.preventDefault();
      openModal(trigger);
      return;
    }
    if (e.target.closest('[data-modal-close]')) {
      closeModal();
    } else if (e.target === modal) {
      closeModal();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (modal.hidden) return;
    if (e.key === 'Escape') {
      closeModal();
      return;
    }
    if (e.key !== 'Tab') return;

    var items = Array.prototype.filter.call(
      modal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea'),
      function (el) { return el.offsetParent !== null; }
    );
    if (!items.length) return;

    var first = items[0];
    var last = items[items.length - 1];
    if (!modal.contains(document.activeElement)) {
      e.preventDefault();
      first.focus();
    } else if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  });

  scoreBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var val = btn.getAttribute('data-score');
      if (btn.classList.contains('is-active')) {
        setScore('');
      } else {
        setScore(val);
      }
    });
  });

  stepBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var step = parseInt(btn.getAttribute('data-modal-step'), 10) || 0;
      var cur = parseInt(episodeInput.value, 10);
      if (isNaN(cur)) cur = 0;
      cur += step;
      if (cur < 0) cur = 0;
      if (totalEpisode > 0 && cur > totalEpisode) cur = totalEpisode;
      episodeInput.value = String(cur);
    });
  });

  episodeInput.addEventListener('blur', clampEpisode);
  episodeInput.addEventListener('change', clampEpisode);
  episodeInput.addEventListener('input', function () {
    if (totalEpisode > 0) {
      var v = parseInt(episodeInput.value, 10);
      if (!isNaN(v) && v > totalEpisode) episodeInput.value = String(totalEpisode);
    }
  });

  form.addEventListener('submit', function () {
    clampEpisode();
    if (csrf) {
      var token = form.querySelector('input[name="_token"]');
      if (token) token.value = csrf;
    }
  });
})();
