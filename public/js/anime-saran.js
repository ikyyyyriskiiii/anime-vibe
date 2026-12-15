(function () {
  'use strict';

  var url = window.SARAN_URL;
  var grid = document.getElementById('saran-grid');
  var btn = document.getElementById('saran-refresh');
  var limitSel = document.getElementById('saran-limit');
  var status = document.getElementById('saran-status');
  var note = document.getElementById('saran-note');
  var acuanBox = document.getElementById('saran-acuan');
  if (!url || !grid || !btn) return;

  function setStatus(t) {
    status.textContent = t || '';
    status.hidden = !t;
  }

  function renderAcuan(acuan) {
    if (!acuanBox) return;
    acuanBox.textContent = '';
    if (!acuan) { acuanBox.hidden = true; return; }

    var row = document.createElement('div');
    row.className = 'acuan-row';

    function cell(label, value, isChips) {
      var div = document.createElement('div');
      div.className = 'acuan-cell';
      var span = document.createElement('span');
      span.className = 'acuan-label';
      span.textContent = label;
      div.appendChild(span);
      if (isChips && value && value.length) {
        var chips = document.createElement('div');
        chips.className = 'genres';
        value.forEach(function (v) {
          var chip = document.createElement('span');
          chip.className = 'genre-chip';
          chip.textContent = v;
          chips.appendChild(chip);
        });
        div.appendChild(chips);
      } else {
        var strong = document.createElement('strong');
        strong.className = 'acuan-value';
        strong.textContent = value || '-';
        div.appendChild(strong);
      }
      row.appendChild(div);
    }

    cell('Jumlah sudah ditonton', String(acuan.jumlah_ditonton || 0) + ' judul');
    cell('Genre favorit', acuan.genre_favorit, true);
    cell('Contoh patokan', (acuan.contoh_judul || []).join(', '));
    acuanBox.appendChild(row);

    if (acuan.cara_kerja) {
      var how = document.createElement('p');
      how.className = 'small muted acuan-cara';
      how.textContent = acuan.cara_kerja;
      acuanBox.appendChild(how);
    }
    acuanBox.hidden = false;
  }

  function render(items) {
    grid.textContent = '';
    items.forEach(function (a) {
      var card = document.createElement('article');
      card.className = 'panel saran-card';

      var link = document.createElement('a');
      link.className = 'saran-poster';
      link.href = a.url;
      link.setAttribute('aria-label', 'Lihat ' + a.judul);
      if (a.poster_url) {
        var img = document.createElement('img');
        img.src = a.poster_url;
        img.alt = 'Poster ' + a.judul;
        img.loading = 'lazy';
        img.referrerPolicy = 'no-referrer';
        img.addEventListener('error', function () {
          var ph = document.createElement('span');
          ph.className = 'thumb-empty';
          ph.textContent = 'Tanpa poster';
          img.replaceWith(ph);
        });
        link.appendChild(img);
      } else {
        var ph = document.createElement('span');
        ph.className = 'thumb-empty';
        ph.textContent = 'Tanpa poster';
        link.appendChild(ph);
      }
      card.appendChild(link);

      var body = document.createElement('div');
      body.className = 'saran-body';

      var title = document.createElement('h3');
      title.className = 'saran-title';
      var aTitle = document.createElement('a');
      aTitle.href = a.url;
      aTitle.textContent = a.judul;
      title.appendChild(aTitle);
      body.appendChild(title);

      var meta = document.createElement('p');
      meta.className = 'saran-meta muted small';
      var parts = [];
      if (a.tahun) parts.push(a.tahun);
      if (a.skor != null) parts.push('★ ' + Number(a.skor).toFixed(1));
      if (a.episode) parts.push(a.episode + ' eps');
      meta.textContent = parts.join(' · ') || '-';
      body.appendChild(meta);

      if (a.genre) {
        var genres = document.createElement('div');
        genres.className = 'genres';
        String(a.genre).split(',').map(function (g) { return g.trim(); }).filter(Boolean).slice(0, 4).forEach(function (g) {
          var chip = document.createElement('span');
          chip.className = 'genre-chip';
          chip.textContent = g;
          genres.appendChild(chip);
        });
        body.appendChild(genres);
      }

      var why = document.createElement('p');
      why.className = 'saran-alasan';
      why.textContent = a.alasan || '';
      body.appendChild(why);

      card.appendChild(body);
      grid.appendChild(card);
    });
  }

  function load(forceLokal) {
    btn.disabled = true;
    setStatus('Menyusun saran...');
    note.hidden = true;
    grid.textContent = '';

    var qs = '?limit=' + encodeURIComponent(limitSel ? limitSel.value : '6') + (forceLokal ? '&lokal=1' : '');
    fetch(url + qs, { headers: { Accept: 'application/json' } })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        setStatus('');
        if (data.catatan) {
          note.textContent = data.catatan;
          note.hidden = false;
        }
        renderAcuan(data.acuan);
        if (!data.saran || !data.saran.length) {
          setStatus(data.catatan || 'Belum ada saran yang bisa diberikan.');
          return;
        }
        render(data.saran);
      })
      .catch(function () { setStatus('Gagal mengambil saran dari server.'); })
      .finally(function () { btn.disabled = false; });
  }

  btn.addEventListener('click', function () { load(false); });
  if (limitSel) limitSel.addEventListener('change', function () { load(false); });
  load(false);
})();
