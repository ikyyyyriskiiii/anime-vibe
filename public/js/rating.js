(function () {
  document.querySelectorAll('[data-rating-dropdown]').forEach(function (dd) {
    var form = dd.closest('form');
    var input = form ? form.querySelector('[data-rating-input]') : null;
    var label = dd.querySelector('[data-rating-label]');
    var opsi = dd.querySelectorAll('[data-rating-opsi]');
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
        dd.querySelector('summary').focus();
      });
    });
  });
})();
