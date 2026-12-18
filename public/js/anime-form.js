(function () {
  var searchUrl = document.body.getAttribute('data-jikan-search-url');
  var qInput = document.getElementById('anilist-q');
  var btn = document.getElementById('anilist-btn');
  var status = document.getElementById('anilist-status');
  var list = document.getElementById('anilist-results');

  if (!searchUrl || !qInput || !btn || !list) return;

  function setStatus(text) {
    status.textContent = text || '';
    status.hidden = !text;
  }

  function fill(item) {
    document.getElementById('judul').value = item.judul || '';
    document.getElementById('judul_alternatif').value = item.judul_alternatif || '';
    document.getElementById('tahun').value = item.tahun != null ? item.tahun : '';
    var setSelect = function (id, val) {
      if (window.AniSelect && window.AniSelect.set(id, val)) return;
      var el = document.getElementById(id);
      if (el) el.value = val || '';
    };
    setSelect('tipe', item.tipe || '');
    setSelect('status_tayang', item.status_tayang || '');
    setSelect('musim', item.musim || '');
    var elStudio = document.getElementById('studio');
    if (elStudio) elStudio.value = item.studio || '';
    document.getElementById('skor').value = item.skor != null ? item.skor : '';
    document.getElementById('episode').value = item.episode != null ? item.episode : '';
    document.getElementById('genre').value = item.genre || '';
    document.getElementById('poster_url').value = item.poster_url || '';
    document.getElementById('trailer_youtube_id').value = item.trailer_youtube_id || '';
    document.getElementById('sinopsis').value = item.sinopsis || '';
    list.textContent = '';
    setStatus('Data terisi dari Jikan / AniList. Periksa lalu simpan.');
  }

  function render(results) {
    list.textContent = '';
    if (!results.length) {
      setStatus('Tidak ada hasil di Jikan maupun AniList.');
      return;
    }
    results.forEach(function (item) {
      var li = document.createElement('li');
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'anilist-item';

      if (item.poster_url) {
        var img = document.createElement('img');
        img.src = item.poster_url;
        img.alt = '';
        img.loading = 'lazy';
        img.referrerPolicy = 'no-referrer';
        button.appendChild(img);
      }

      var label = document.createElement('span');
      label.textContent = item.judul + (item.tahun ? ' (' + item.tahun + ')' : '');
      button.appendChild(label);

      button.addEventListener('click', function () { fill(item); });
      li.appendChild(button);
      list.appendChild(li);
    });
  }

  btn.addEventListener('click', function () {
    var q = qInput.value.trim();
    if (!q) return;
    setStatus('Mencari di Jikan...');
    list.textContent = '';
    fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.error) { setStatus(data.error); return; }
        render(data.results || []);
        if ((data.results || []).length) setStatus('Pilih salah satu hasil untuk mengisi form.');
      })
      .catch(function () { setStatus('Gagal menghubungi server.'); });
  });

  qInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); btn.click(); }
  });
})();
