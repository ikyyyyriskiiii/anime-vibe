(function () {
  'use strict';

  var base = window.ANIME_BASE || '/anime';
  var csrf = window.CSRF_TOKEN || '';
  var badgeMap = {
    'Sedang ditonton': 'info',
    'Selesai': 'success',
    'Ditunda': 'warning',
    'Dibatalkan': 'danger'
  };

  function updateRow(card, status, episodeDitonton, episode) {
    var pill = card.querySelector('[data-status-pill]');
    if (pill && status) {
      pill.className = 'status-pill status-' + (badgeMap[status] || 'muted');
      var text = pill.querySelector('[data-status-text]');
      if (text) text.textContent = status;
    }
    var total = Number(episode || 0);
    var fill = card.querySelector('[data-progress]');
    if (fill) {
      var pct = total > 0 ? Math.min(100, Math.round((Number(episodeDitonton || 0) / total) * 100)) : 0;
      fill.style.width = pct + '%';
    }
  }

  document.addEventListener('click', function (e) {
    var favBtn = e.target.closest('[data-fav]');
    if (favBtn) {
      var card = favBtn.closest('.list-card');
      if (!card) return;
      favBtn.disabled = true;
      fetch(base + '/' + encodeURIComponent(card.dataset.id) + '/favorit', {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          favBtn.setAttribute('aria-pressed', data.favorit ? 'true' : 'false');
          favBtn.textContent = data.favorit ? '★' : '☆';
        })
        .catch(function () {})
        .finally(function () { favBtn.disabled = false; });
      return;
    }

    var saveBtn = e.target.closest('[data-progress-save]');
    if (saveBtn) {
      var row = saveBtn.closest('.list-card');
      if (!row) return;
      var input = row.querySelector('[data-progress-input]');
      var val = input ? input.value.trim() : '';
      saveBtn.disabled = true;
      fetch(base + '/' + encodeURIComponent(row.dataset.id) + '/progres', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ episode_ditonton: val === '' ? null : Number(val) })
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (input && data.episode_ditonton !== undefined) {
            input.value = data.episode_ditonton !== null ? data.episode_ditonton : '';
          }
          updateRow(row, data.status, data.episode_ditonton, input ? input.max : 0);
        })
        .catch(function () {})
        .finally(function () { saveBtn.disabled = false; });
    }
  });
})();
