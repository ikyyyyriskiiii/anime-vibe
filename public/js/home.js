(function () {
  // Hero slider
  var hero = document.querySelector('[data-hero]');
  if (hero) {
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

  // Tabs Top Anime (Weekly / Monthly)
  var tabWrap = document.querySelector('[data-top-tabs]');
  if (tabWrap) {
    var tabs = tabWrap.querySelectorAll('[data-top-tab]');
    var panels = document.querySelectorAll('[data-top-panel]');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var target = tab.getAttribute('data-top-tab');
        tabs.forEach(function (t) {
          var aktif = t === tab;
          t.classList.toggle('is-active', aktif);
          t.setAttribute('aria-selected', aktif ? 'true' : 'false');
        });
        panels.forEach(function (p) {
          p.classList.toggle('is-active', p.getAttribute('data-top-panel') === target);
        });
      });
    });
  }
})();
