(function () {
  function semuaOpsi(dd) {
    return Array.prototype.slice.call(dd.querySelectorAll('[data-select-opsi]'));
  }

  function pilih(dd, btn, fokus) {
    var id = dd.getAttribute('data-field-dropdown');
    var input = document.getElementById(id);
    var label = dd.querySelector('[data-select-label]');
    var opsi = semuaOpsi(dd);

    opsi.forEach(function (b) {
      var aktif = b === btn;
      b.classList.toggle('is-selected', aktif);
      b.setAttribute('aria-selected', aktif ? 'true' : 'false');
    });
    if (input) input.value = btn.getAttribute('data-select-opsi');
    if (label) label.textContent = btn.textContent.trim();
    dd.classList.remove('is-invalid');
    dd.open = false;
    if (fokus !== false) dd.querySelector('summary').focus();
  }

  // Dipakai juga oleh anime-form.js saat mengisi otomatis dari Jikan/AniList
  window.AniSelect = {
    set: function (id, nilai) {
      var dd = document.querySelector('[data-field-dropdown="' + id + '"]');
      if (!dd) return false;
      nilai = nilai == null ? '' : String(nilai);
      var opsi = semuaOpsi(dd);
      var cocok = null;
      opsi.forEach(function (b) {
        if (b.getAttribute('data-select-opsi') === nilai) cocok = b;
      });
      pilih(dd, cocok || opsi[0], false);
      return true;
    }
  };

  document.querySelectorAll('[data-field-dropdown]').forEach(function (dd) {
    var summary = dd.querySelector('summary');
    var menu = dd.querySelector('.dropdown-menu');
    var opsi = semuaOpsi(dd);

    opsi.forEach(function (btn) {
      btn.addEventListener('click', function () { pilih(dd, btn); });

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

    dd.addEventListener('toggle', function () {
      if (!dd.open) return;
      var terpilih = menu.querySelector('.is-selected') || opsi[0];
      if (terpilih) window.setTimeout(function () { terpilih.focus(); }, 0);
    });

    summary.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        dd.open = true;
      }
    });
  });
})();
