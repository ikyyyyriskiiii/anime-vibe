(function () {
  var toggle = document.querySelector('[data-episodes-toggle]');
  var list = document.querySelector('[data-episode-list]');
  if (!toggle || !list) return;

  var total = toggle.getAttribute('data-total') || '';

  toggle.addEventListener('click', function () {
    var tampilSemua = list.classList.toggle('is-expanded');
    toggle.textContent = tampilSemua
      ? 'Tampilkan lebih sedikit'
      : 'Lihat semua episode (' + total + ')';
  });
})();
