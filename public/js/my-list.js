(function () {
  var rows = document.querySelectorAll('[data-ml-row]');
  if (!rows.length) return;

  var labels = window.MY_LIST_LABELS || {};
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrf = csrfMeta ? csrfMeta.content : '';
  var base = window.location.origin;
  var timers = {};

  function notif(pesan, tipe) {
    if (typeof window.tampilkanToast === 'function') window.tampilkanToast(pesan, tipe);
  }

  function request(url, method, body) {
    return fetch(url, {
      method: method,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf
      },
      body: JSON.stringify(body || {})
    }).then(function (res) {
      if (!res.ok) throw new Error('Request gagal');
      return res.json();
    });
  }

  function statusClass(status) {
    return 'status-' + String(status).toLowerCase().replace(/\s+/g, '-');
  }

  rows.forEach(function (row) {
    var id = row.getAttribute('data-id');
    var totalEpisode = parseInt(row.getAttribute('data-episode-total') || '0', 10) || 0;
    var now = parseInt(row.getAttribute('data-episode-now') || '0', 10) || 0;

    var countEl = row.querySelector('[data-progress-text]');
    var fillEl = row.querySelector('[data-progress-fill]');
    var statusBtn = row.querySelector('[data-add-anime]');
    var statusText = row.querySelector('[data-status-text]');
    var scoreEl = row.querySelector('[data-score-text]');
    var favBtn = row.querySelector('[data-fav]');

    function renderProgress(val) {
      now = val;
      row.setAttribute('data-episode-now', String(val));
      row.setAttribute('data-episode', String(val));
      if (statusBtn) statusBtn.setAttribute('data-episode', String(val));
      if (countEl) countEl.textContent = String(val);
      if (fillEl) {
        var persen = totalEpisode > 0 ? Math.min(100, Math.round(val / totalEpisode * 100)) : 0;
        fillEl.style.width = persen + '%';
      }
    }

    function simpanProgres(val) {
      clearTimeout(timers[id]);
      timers[id] = setTimeout(function () {
        request(base + '/anime/' + id + '/progres', 'PATCH', { episode_ditonton: val })
          .then(function (data) {
            if (data.episode_ditonton !== undefined && data.episode_ditonton !== null) {
              renderProgress(parseInt(data.episode_ditonton, 10));
            }
            if (data.status && statusBtn && statusText) {
              statusText.textContent = labels[data.status] || data.status;
              statusBtn.setAttribute('data-status', data.status);
              statusBtn.className = statusBtn.className.replace(/status-[a-z-]+/, statusClass(data.status));
            }
            notif(labels.progresTersimpan || 'Progress tersimpan');
          })
          .catch(function () {
            if (countEl) countEl.textContent = String(now);
            notif(labels.gagalSimpan || 'Gagal menyimpan, coba lagi', 'error');
          });
      }, 250);
    }

    row.querySelectorAll('[data-step]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var step = parseInt(btn.getAttribute('data-step'), 10) || 0;
        var baru = now + step;
        if (baru < 0) baru = 0;
        if (totalEpisode > 0 && baru > totalEpisode) baru = totalEpisode;
        if (baru === now) return;
        renderProgress(baru);
        simpanProgres(baru);
      });
    });

    if (favBtn) {
      favBtn.addEventListener('click', function () {
        request(base + '/anime/' + id + '/favorit', 'POST', {})
          .then(function (data) {
            var aktif = !!data.favorit;
            favBtn.classList.toggle('is-fav', aktif);
            favBtn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            var icon = favBtn.querySelector('svg');
            if (icon) icon.setAttribute('fill', aktif ? 'currentColor' : 'none');
            row.setAttribute('data-favorit', aktif ? '1' : '');
            notif(aktif ? (labels.favoritDitambah || 'Ditambahkan ke favorit') : (labels.favoritDihapus || 'Dihapus dari favorit'));
          })
          .catch(function () {
            notif(labels.gagalSimpan || 'Gagal menyimpan, coba lagi', 'error');
          });
      });
    }

    // Sinkronkan teks skor bila status diubah lewat modal lalu halaman di-reload ulang.
    if (scoreEl) {
      var skor = row.getAttribute('data-skor');
      scoreEl.textContent = skor !== null && skor !== '' ? String(Math.round(parseFloat(skor))) : '-';
    }
  });
})();
