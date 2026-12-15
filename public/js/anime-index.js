(function () {
  'use strict';

  var all = Array.isArray(window.ANIME_DATA) ? window.ANIME_DATA : [];
  var base = window.ANIME_BASE || '/anime';
  var csrf = window.CSRF_TOKEN || '';

  var el = {};
  var currentId = null;
  var ytPlayer = null;
  var videoToken = 0;

  function $(id) { return document.getElementById(id); }

  function findById(id) {
    for (var i = 0; i < all.length; i++) {
      if (String(all[i].id) === String(id)) return all[i];
    }
    return null;
  }

  function text(v, fallback) {
    if (v === null || v === undefined || String(v).trim() === '') return fallback || '';
    return String(v);
  }

  function scoreOf(a) {
    if (a.skor === null || a.skor === undefined || a.skor === '') return '';
    return Number(a.skor).toFixed(2).replace(/\.?0+$/, '');
  }

  // ---------- Latar: poster + trailer YouTube ----------

  function setPoster(url) {
    var wrap = document.querySelector('.bg-poster');
    var img = el.bgPosterImg;
    if (!url) { wrap.classList.remove('is-visible'); img.removeAttribute('src'); return; }
    img.onload = function () { wrap.classList.add('is-visible'); };
    img.onerror = function () { wrap.classList.remove('is-visible'); };
    if (img.getAttribute('src') !== url) img.src = url;
  }

  function destroyPlayer() {
    if (ytPlayer && typeof ytPlayer.destroy === 'function') {
      try { ytPlayer.destroy(); } catch (e) {}
    }
    ytPlayer = null;
    el.bgVideo.textContent = '';
  }

  function stopAllVideo() {
    videoToken += 1;
    destroyPlayer();
    el.bgVideo.classList.remove('is-ready');
  }

  function loadYouTubeApi() {
    if (window.YT && window.YT.Player) return Promise.resolve();
    return new Promise(function (resolve, reject) {
      var timer = setTimeout(function () { reject(new Error('YouTube API timeout')); }, 8000);
      window.onYouTubeIframeAPIReady = function () { clearTimeout(timer); resolve(); };
      var tag = document.createElement('script');
      tag.src = 'https://www.youtube.com/iframe_api';
      tag.async = true;
      tag.onerror = function () { clearTimeout(timer); reject(new Error('YouTube API gagal dimuat')); };
      document.head.appendChild(tag);
    });
  }

  function playTrailer(videoId) {
    stopAllVideo();
    if (!videoId) return;
    var token = videoToken;
    var visible = false;
    var timer = setTimeout(function () {
      if (!visible && token === videoToken) stopAllVideo();
    }, 6000);

    loadYouTubeApi().then(function () {
      if (token !== videoToken) return;
      var host = document.createElement('div');
      el.bgVideo.appendChild(host);
      ytPlayer = new window.YT.Player(host, {
        width: '100%', height: '100%', videoId: videoId,
        playerVars: {
          autoplay: 1, mute: 1, controls: 0, loop: 1, playlist: videoId,
          playsinline: 1, modestbranding: 1, rel: 0, iv_load_policy: 3, disablekb: 1, fs: 0
        },
        events: {
          onReady: function (e) {
            if (token !== videoToken) return;
            try { e.target.mute(); e.target.playVideo(); } catch (err) {}
          },
          onStateChange: function (e) {
            if (token !== videoToken) return;
            if (e.data === window.YT.PlayerState.PLAYING) {
              visible = true; clearTimeout(timer);
              el.bgVideo.classList.add('is-ready');
            }
          },
          onError: function () {
            if (token !== videoToken) return;
            clearTimeout(timer); stopAllVideo();
          }
        }
      });
    }).catch(function () {
      if (token === videoToken) { clearTimeout(timer); stopAllVideo(); }
    });
  }

  // ---------- Pilih anime ----------

  function selectAnime(a) {
    currentId = a.id;
    Array.prototype.forEach.call(el.grid.querySelectorAll('.card'), function (c) {
      if (c.dataset.id === String(a.id)) c.setAttribute('aria-current', 'true');
      else c.removeAttribute('aria-current');
    });

    setPoster(a.poster_url || '');
    playTrailer(a.trailer_youtube_id || '');

    el.detailEmpty.hidden = true;
    el.detailContent.hidden = false;

    el.detailTitle.textContent = text(a.judul, 'Tanpa judul');
    el.detailScore.textContent = scoreOf(a) || '-';
    el.detailEpisodes.textContent = a.episode ? a.episode + ' episode' : 'Belum diketahui';
    el.detailStatus.textContent = text(a.status, '-');
    el.detailYear.textContent = a.tahun || '-';

    el.detailAlt.textContent = a.judul_alternatif || '';
    el.detailAlt.hidden = !a.judul_alternatif;

    el.detailGenres.textContent = '';
    var genres = Array.isArray(a.genre_list) ? a.genre_list : [];
    if (!genres.length) {
      var none = document.createElement('span');
      none.className = 'genre-chip';
      none.textContent = 'Tanpa genre';
      el.detailGenres.appendChild(none);
    } else {
      genres.forEach(function (g) {
        var chip = document.createElement('span');
        chip.className = 'genre-chip';
        chip.textContent = g;
        el.detailGenres.appendChild(chip);
      });
    }

    el.detailSynopsis.textContent = text(a.sinopsis, 'Sinopsis belum diisi.');

    el.detailProgres.max = a.episode || '';
    el.detailProgres.value = a.episode_ditonton != null ? a.episode_ditonton : '';
    el.detailProgresTotal.textContent = '/ ' + (a.episode || '?') + ' episode';

    el.detailCatatan.textContent = a.catatan || '';
    el.detailCatatanWrap.hidden = !a.catatan;

    el.detailFavorit.textContent = (a.favorit ? '★ Favorit' : '☆ Favorit');
    el.detailFavorit.setAttribute('aria-pressed', a.favorit ? 'true' : 'false');

    el.detailLink.href = base + '/' + encodeURIComponent(a.id);
    el.detailLink.textContent = 'Lihat halaman';
    el.detailEdit.href = base + '/' + encodeURIComponent(a.id) + '/edit';
    el.detailDelete.action = base + '/' + encodeURIComponent(a.id);

    try { window.localStorage.setItem('animevibe.lastId', String(a.id)); } catch (e) {}
  }

  function init() {
    el.form = $('search-form');
    el.grid = $('results-grid');

    el.bgPosterImg = $('bg-poster-img');
    el.bgVideo = $('bg-video');

    el.detailEmpty = $('detail-empty');
    el.detailContent = $('detail-content');
    el.detailTitle = $('detail-title');
    el.detailScore = $('detail-score');
    el.detailEpisodes = $('detail-episodes');
    el.detailStatus = $('detail-status');
    el.detailYear = $('detail-year');
    el.detailAlt = $('detail-alt');
    el.detailGenres = $('detail-genres');
    el.filterGenre = $('filter-genre');
    el.filterStatus = $('filter-status');
    el.sortBy = $('sort-by');
    el.filterFavorit = $('filter-favorit');
    el.detailProgres = $('detail-progres');
    el.detailProgresTotal = $('detail-progres-total');
    el.detailProgresSave = $('detail-progres-save');
    el.detailCatatan = $('detail-catatan');
    el.detailCatatanWrap = $('detail-catatan-wrap');
    el.detailFavorit = $('detail-favorit');
    el.detailSynopsis = $('detail-synopsis');
    el.detailLink = $('detail-link');
    el.detailEdit = $('detail-edit');
    el.detailDelete = $('detail-delete');

    Array.prototype.forEach.call(el.grid.querySelectorAll('.card'), function (card) {
      card.addEventListener('click', function () {
        var a = findById(card.dataset.id);
        if (a) selectAnime(a);
      });
    });

    if (el.filterGenre) el.filterGenre.addEventListener('change', function () { el.form.submit(); });
    if (el.filterStatus) el.filterStatus.addEventListener('change', function () { el.form.submit(); });
    if (el.sortBy) el.sortBy.addEventListener('change', function () { el.form.submit(); });
    if (el.filterFavorit) el.filterFavorit.addEventListener('change', function () { el.form.submit(); });

    el.detailFavorit.addEventListener('click', function () {
      var a = findById(currentId);
      if (!a) return;
      el.detailFavorit.disabled = true;
      fetch(base + '/' + encodeURIComponent(a.id) + '/favorit', {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          a.favorit = !!data.favorit;
          el.detailFavorit.textContent = (a.favorit ? '★ Favorit' : '☆ Favorit');
          el.detailFavorit.setAttribute('aria-pressed', a.favorit ? 'true' : 'false');
          var title = el.grid.querySelector('.card[data-id="' + String(a.id) + '"] .card-title');
          if (title) title.textContent = (a.favorit ? '★ ' : '') + text(a.judul, 'Tanpa judul');
        })
        .catch(function () {})
        .finally(function () { el.detailFavorit.disabled = false; });
    });

    el.detailProgresSave.addEventListener('click', function () {
      var a = findById(currentId);
      if (!a) return;
      var val = el.detailProgres.value.trim();
      el.detailProgresSave.disabled = true;
      fetch(base + '/' + encodeURIComponent(a.id) + '/progres', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ episode_ditonton: val === '' ? null : Number(val) })
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          a.episode_ditonton = data.episode_ditonton;
          a.status = data.status;
          el.detailProgres.value = data.episode_ditonton != null ? data.episode_ditonton : '';
          el.detailStatus.textContent = text(a.status, '-');
        })
        .catch(function () {})
        .finally(function () { el.detailProgresSave.disabled = false; });
    });

    var randomBtn = $('random-btn');
    if (randomBtn) {
      randomBtn.addEventListener('click', function () {
        randomBtn.disabled = true;
        fetch(window.ANIME_ACAK_URL || (base + '/acak'), { headers: { Accept: 'application/json' } })
          .then(function (res) { return res.json(); })
          .then(function (a) {
            if (!a || !a.id) return;
            var existing = findById(a.id);
            if (existing) { selectAnime(existing); return; }
            all.push(a);
            selectAnime(a);
          })
          .catch(function () {})
          .finally(function () { randomBtn.disabled = false; });
      });
    }

    var lastId = null;
    try { lastId = window.localStorage.getItem('animevibe.lastId'); } catch (e) {}
    if (lastId) {
      for (var i = 0; i < all.length; i++) {
        if (String(all[i].id) === String(lastId)) { selectAnime(all[i]); break; }
      }
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
