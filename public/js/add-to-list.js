(function () {
  'use strict';

  var modal = document.getElementById('add-modal');
  var form = document.getElementById('add-modal-form');
  if (!modal || !form) return;

  var base = window.ANIME_BASE || '/anime';
  var title = modal.querySelector('[data-modal-title]');
  var status = document.getElementById('add-status');
  var episode = document.getElementById('add-episode');
  var skor = document.getElementById('add-skor');
  var favorit = document.getElementById('add-favorit');
  var catatan = document.getElementById('add-catatan');

  function open(btn) {
    var id = btn.getAttribute('data-id');
    if (!id) return;

    form.action = base + '/' + encodeURIComponent(id) + '/tambah';
    if (title) title.textContent = btn.getAttribute('data-judul') || 'Add to My List';
    if (status) status.value = btn.getAttribute('data-status') || 'Belum ditonton';
    if (episode) episode.value = btn.getAttribute('data-episode') || '';
    if (skor) skor.value = btn.getAttribute('data-skor') || '';
    if (favorit) favorit.checked = btn.getAttribute('data-favorit') === '1';
    if (catatan) catatan.value = btn.getAttribute('data-catatan') || '';

    modal.hidden = false;
    document.body.classList.add('modal-open');
    if (status) status.focus();
  }

  function close() {
    modal.hidden = true;
    document.body.classList.remove('modal-open');
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-add-anime]');
    if (opener) {
      e.preventDefault();
      open(opener);
      return;
    }
    if (e.target.closest('[data-modal-close]') || e.target === modal) close();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hidden) close();
  });
})();
