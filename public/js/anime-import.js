(function () {
  'use strict';

  var cariUrl = window.IMPORT_CARI_URL;
  var simpanUrl = window.IMPORT_SIMPAN_URL;
  var csrf = window.CSRF_TOKEN || '';

  var qInput = document.getElementById('import-q');
  var btn = document.getElementById('import-btn');
  var status = document.getElementById('import-status');
  var list = document.getElementById('import-results');
  var submit = document.getElementById('import-submit');
  if (!cariUrl || !qInput || !btn || !list || !submit) return;

  var results = [];

  function setStatus(text) {
    status.textContent = text || '';
    status.hidden = !text;
  }

  function render(items) {
    list.textContent = '';
    results = items;
    submit.hidden = !items.length;
    items.forEach(function (item, i) {
      var li = document.createElement('li');
      var label = document.createElement('label');
      label.className = 'import-item';

      var cb = document.createElement('input');
      cb.type = 'checkbox';
      cb.value = String(i);
      cb.checked = true;
      label.appendChild(cb);

      if (item.poster_url) {
        var img = document.createElement('img');
        img.src = item.poster_url;
        img.alt = '';
        img.loading = 'lazy';
        img.referrerPolicy = 'no-referrer';
        label.appendChild(img);
      }

      var span = document.createElement('span');
      span.textContent = item.judul + (item.tahun ? ' (' + item.tahun + ')' : '') + (item.genre ? ' — ' + item.genre : '');
      label.appendChild(span);

      li.appendChild(label);
      list.appendChild(li);
    });
  }

  btn.addEventListener('click', function () {
    var q = qInput.value.trim();
    if (!q) return;
    setStatus('Mencari di Jikan...');
    list.textContent = '';
    submit.hidden = true;
    fetch(cariUrl + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.error) { setStatus(data.error); return; }
        render(data.results || []);
        setStatus((data.results || []).length ? 'Centang anime yang ingin diimpor.' : 'Tidak ada hasil di Jikan maupun AniList.');
      })
      .catch(function () { setStatus('Gagal menghubungi server.'); });
  });

  qInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); btn.click(); }
  });

  submit.addEventListener('click', function () {
    var dipilih = Array.prototype.slice.call(list.querySelectorAll('input[type="checkbox"]:checked'))
      .map(function (cb) { return results[Number(cb.value)]; })
      .filter(Boolean);
    if (!dipilih.length) { setStatus('Pilih minimal satu anime.'); return; }

    submit.disabled = true;
    setStatus('Mengimpor...');
    fetch(simpanUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrf
      },
      body: JSON.stringify({ items: dipilih })
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.errors || data.message) {
          setStatus(data.message || 'Gagal mengimpor.');
          submit.disabled = false;
          return;
        }
        setStatus('Selesai: ' + data.tersimpan + ' ditambahkan, ' + data.dilewati + ' dilewati (sudah ada).');
        window.location.href = window.IMPORT_BASE || '/anime';
      })
      .catch(function () {
        setStatus('Gagal menghubungi server.');
        submit.disabled = false;
      });
  });
})();
