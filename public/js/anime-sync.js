(function () {
  'use strict';

  var url = window.SYNC_URL;
  var btn = document.getElementById('sync-btn');
  var status = document.getElementById('sync-status');
  if (!url || !btn || !status) return;

  function setStatus(t) {
    status.textContent = t || '';
    status.hidden = !t;
  }

  btn.addEventListener('click', function () {
    btn.disabled = true;
    setStatus('Menyinkronkan dari Jikan (cadangan AniList)... ini bisa memakan waktu beberapa puluh detik.');
    fetch(url, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN || '' }
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.errors) { setStatus('Gagal sinkron: ' + (data.message || 'kesalahan validasi')); return; }
        setStatus((data.output || 'Sinkron selesai.'));
        setTimeout(function () { window.location.reload(); }, 1200);
      })
      .catch(function () { setStatus('Gagal menghubungi server.'); })
      .finally(function () { btn.disabled = false; });
  });
})();
