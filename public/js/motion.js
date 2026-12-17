(function () {
  var root = document.documentElement;
  var items = document.querySelectorAll('[data-reveal]');
  if (!items.length) return;

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function tampilkan(el) {
    el.classList.add('is-visible');
  }

  // Tanpa animasi: langsung tampil semua
  if (reduceMotion || !('IntersectionObserver' in window)) {
    items.forEach(tampilkan);
    return;
  }

  // Elemen dalam satu grup dapat jeda bertingkat kecil (maks 6 item, 40ms)
  document.querySelectorAll('[data-reveal-group]').forEach(function (group) {
    var anak = Array.prototype.slice.call(group.querySelectorAll('[data-reveal]'));
    anak.slice(0, 6).forEach(function (el, i) {
      el.style.setProperty('--reveal-delay', (i * 40) + 'ms');
    });
  });

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting) return;
      tampilkan(entry.target);
      observer.unobserve(entry.target);
    });
  }, {
    threshold: 0.08,
    rootMargin: '0px 0px -5% 0px'
  });

  items.forEach(function (el) {
    observer.observe(el);
  });

  // Elemen yang sudah berada di viewport saat load langsung tampil
  requestAnimationFrame(function () {
    items.forEach(function (el) {
      var rect = el.getBoundingClientRect();
      if (rect.top < window.innerHeight && rect.bottom > 0) tampilkan(el);
    });
  });
})();
