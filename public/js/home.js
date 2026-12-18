(function () {
  // Hero slider (dipanggil ulang setelah konten musim dimuat lewat JS)
  function initHero(scope) {
    var hero = scope.querySelector('[data-hero]');
    if (!hero) return;
    var slides = hero.querySelectorAll('[data-slide]');
    var bars = hero.querySelectorAll('[data-bar]');
    // Fallback thumbnail YouTube: bila maxresdefault tidak ada, pakai poster
    slides.forEach(function (slide) {
      var bg = slide.style.getPropertyValue('--hero-bg');
      if (!bg || bg.indexOf('i.ytimg.com') === -1) return;
      var poster = slide.getAttribute('data-poster');
      if (!poster) return;
      var probe = new Image();
      probe.onerror = function () {
        slide.classList.remove('is-trailer');
        slide.classList.add('is-poster');
        slide.style.setProperty('--hero-bg', "url('" + poster + "')");
      };
      probe.src = bg.replace(/^url\(['"]?/, '').replace(/['"]?\)$/, '');
    });

    if (slides.length > 1) {
      var idx = 0;
      var timer = null;
      var tanpaGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      var go = function (n) {
        idx = (n + slides.length) % slides.length;
        slides.forEach(function (s, i) { s.classList.toggle('is-active', i === idx); });
        bars.forEach(function (b, i) { b.classList.toggle('is-active', i === idx); });
      };

      var stop = function () {
        clearInterval(timer);
        timer = null;
      };

      var start = function () {
        stop();
        if (tanpaGerak || document.hidden) return;
        timer = setInterval(function () { go(idx + 1); }, 7000);
      };

      // Berhenti saat kursor di atas hero, lanjut setelah ditinggalkan
      hero.addEventListener('mouseenter', stop);
      hero.addEventListener('mouseleave', start);
      document.addEventListener('visibilitychange', function () {
        if (document.hidden) stop();
        else start();
      });

      bars.forEach(function (bar, i) {
        bar.parentElement.style.pointerEvents = 'auto';
        bar.addEventListener('click', function () { go(i); start(); });
      });

      start();
    }
  }

  initHero(document);

  // Skeleton beranda: ambil hero + Musim Ini setelah halaman tampil
  var wrap = document.querySelector('[data-home-season]');
  if (!wrap) return;

  var url = wrap.getAttribute('data-season-url');
  if (!url) return;

  function tampilkanFallback() {
    var tpl = document.getElementById('season-fallback');
    if (tpl) wrap.innerHTML = tpl.innerHTML;
    wrap.removeAttribute('aria-busy');
  }

  fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function (res) {
      if (!res.ok) throw new Error('gagal memuat musim');
      return res.text();
    })
    .then(function (html) {
      wrap.innerHTML = html;
      wrap.removeAttribute('aria-busy');
      initHero(wrap);
    })
    .catch(tampilkanFallback);
})();
