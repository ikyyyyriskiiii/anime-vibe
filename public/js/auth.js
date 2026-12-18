(function () {
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var wrap = btn.closest('.input-wrap');
      var input = wrap ? wrap.querySelector('[data-password]') : null;
      if (!input) return;
      var tampil = input.type === 'password';
      input.type = tampil ? 'text' : 'password';
      btn.setAttribute('aria-label', tampil ? 'Hide password' : 'Show password');
      btn.classList.toggle('is-open', tampil);
    });
  });
})();
