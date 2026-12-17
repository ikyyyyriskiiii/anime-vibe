(function () {
  var toasts = document.querySelectorAll('[data-toast]');
  if (!toasts.length) return;

  function tutup(el) {
    if (!el || el.classList.contains('is-hiding')) return;
    el.classList.add('is-hiding');
    var dihapus = false;
    var hapus = function () {
      if (dihapus) return;
      dihapus = true;
      el.remove();
    };
    el.addEventListener('animationend', hapus, { once: true });
    setTimeout(hapus, 450);
  }

  toasts.forEach(function (toast) {
    var durasi = parseInt(toast.getAttribute('data-toast-duration') || '4000', 10);
    var timer = setTimeout(function () {
      tutup(toast);
    }, durasi);

    toast.querySelectorAll('[data-toast-close]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        clearTimeout(timer);
        tutup(toast);
      });
    });

    // Tahan sebentar saat kursor diarahkan ke notifikasi
    toast.addEventListener('mouseenter', function () {
      clearTimeout(timer);
    });
    toast.addEventListener('mouseleave', function () {
      clearTimeout(timer);
      timer = setTimeout(function () {
        tutup(toast);
      }, 1500);
    });
  });
})();
