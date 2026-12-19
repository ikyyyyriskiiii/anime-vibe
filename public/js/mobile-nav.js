(function () {
  var drawer = document.getElementById('mobile-drawer');
  if (!drawer) return;
  var openers = document.querySelectorAll('[data-drawer-open]');
  var lastFocus = null;

  function setExpanded(state) {
    openers.forEach(function (b) { b.setAttribute('aria-expanded', state ? 'true' : 'false'); });
  }

  function open() {
    lastFocus = document.activeElement;
    drawer.hidden = false;
    document.body.classList.add('drawer-open');
    setExpanded(true);
    var closeBtn = drawer.querySelector('.m-drawer-close');
    if (closeBtn) closeBtn.focus();
  }

  function close() {
    if (drawer.hidden) return;
    drawer.hidden = true;
    document.body.classList.remove('drawer-open');
    setExpanded(false);
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
    lastFocus = null;
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-drawer-open]')) {
      e.preventDefault();
      open();
      return;
    }
    if (!drawer.hidden && e.target.closest('[data-drawer-close]')) close();
  });

  // Focus trap sederhana + Escape menutup drawer
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      close();
      return;
    }
    if (e.key !== 'Tab' || drawer.hidden) return;
    var items = Array.prototype.filter.call(
      drawer.querySelectorAll('a[href], button:not([disabled])'),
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

  window.addEventListener('resize', function () {
    if (window.innerWidth > 767) close();
  });
})();
