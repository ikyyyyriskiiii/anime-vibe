(function () {
  document.querySelectorAll('[data-rating-dropdown]').forEach(function (dd) {
    var form = dd.closest('form');
    var input = form ? form.querySelector('[data-rating-input]') : null;
    var label = dd.querySelector('[data-rating-label]');
    var summary = dd.querySelector('summary');
    var opsi = Array.prototype.slice.call(dd.querySelectorAll('[data-rating-opsi]'));
    if (!input) return;

    opsi.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-rating-opsi');
        input.value = val;
        if (label) label.textContent = val + ' / 10';
        opsi.forEach(function (b) {
          var dipilih = b === btn;
          b.classList.toggle('is-selected', dipilih);
          b.setAttribute('aria-checked', dipilih ? 'true' : 'false');
        });
        dd.open = false;
        summary.focus();
      });

      // Navigasi keyboard di dalam menu
      btn.addEventListener('keydown', function (e) {
        var i = opsi.indexOf(btn);
        var next = null;
        if (e.key === 'ArrowDown') next = opsi[(i + 1) % opsi.length];
        else if (e.key === 'ArrowUp') next = opsi[(i - 1 + opsi.length) % opsi.length];
        else if (e.key === 'Home') next = opsi[0];
        else if (e.key === 'End') next = opsi[opsi.length - 1];
        else if (e.key === 'Escape') {
          dd.open = false;
          summary.focus();
          return;
        }
        if (next) {
          e.preventDefault();
          next.focus();
        }
      });
    });

    // Fokus otomatis ke opsi terpilih saat menu dibuka (keyboard maupun klik)
    dd.addEventListener('toggle', function () {
      if (!dd.open) return;
      var terpilih = dd.querySelector('[data-rating-opsi].is-selected') || opsi[0];
      if (terpilih) {
        window.setTimeout(function () { terpilih.focus(); }, 0);
      }
    });

    // Panah atas/bawah pada trigger membuka menu
    summary.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        dd.open = true;
      }
    });
  });
})();
