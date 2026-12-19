(function () {
  var modal = document.getElementById('m-search');
  if (!modal) return;
  var openers = document.querySelectorAll('[data-search-open]');
  var input = modal.querySelector('[data-search-input]');
  var form = modal.querySelector('.m-search-form');
  var lastFocus = null;

  function setExpanded(state) {
    openers.forEach(function (b) { b.setAttribute('aria-expanded', state ? 'true' : 'false'); });
  }

  function open() {
    lastFocus = document.activeElement;
    modal.hidden = false;
    document.body.classList.add('search-open');
    setExpanded(true);
    if (input) {
      input.focus();
      input.select();
    }
  }

  function close() {
    if (modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('search-open');
    setExpanded(false);
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
    lastFocus = null;
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-search-open]')) {
      e.preventDefault();
      open();
      return;
    }
    if (!modal.hidden && e.target.closest('[data-search-close]')) close();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hidden) {
      close();
      return;
    }
    if (e.key !== 'Tab' || modal.hidden) return;
    var items = Array.prototype.filter.call(
      modal.querySelectorAll('input, button, a[href]'),
      function (el) { return el.offsetParent !== null; }
    );
    if (!items.length) return;
    var first = items[0];
    var last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  });

  // Jangan kirim pencarian kosong
  if (form) {
    form.addEventListener('submit', function (e) {
      if (input && !input.value.trim()) {
        e.preventDefault();
        input.focus();
      }
    });
  }

  window.addEventListener('resize', function () {
    if (window.innerWidth > 767) close();
  });
})();
