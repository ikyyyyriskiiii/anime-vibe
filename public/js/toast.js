(function () {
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

  function pasang(toast) {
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
  }

  document.querySelectorAll('[data-toast]').forEach(pasang);

  // Dipakai aksi AJAX (mis. My List) untuk menampilkan notifikasi tanpa reload.
  window.tampilkanToast = function (pesan, tipe) {
    var error = tipe === 'error';
    var stack = document.querySelector('.toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'toast-stack';
      stack.setAttribute('aria-live', 'polite');
      stack.setAttribute('aria-atomic', 'true');
      document.body.appendChild(stack);
    }

    var el = document.createElement('div');
    el.className = 'toast ' + (error ? 'toast-error' : 'toast-sukses');
    el.setAttribute('role', error ? 'alert' : 'status');
    el.setAttribute('data-toast', '');
    el.setAttribute('data-toast-duration', error ? '5000' : '4000');

    var icon = document.createElement('span');
    icon.className = 'toast-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = error
      ? '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5"/><path d="M12 17h.01"/></svg>'
      : '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>';

    var text = document.createElement('span');
    text.className = 'toast-text';
    text.textContent = pesan;

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'toast-close';
    btn.setAttribute('data-toast-close', '');
    btn.setAttribute('aria-label', 'Tutup notifikasi');
    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';

    el.appendChild(icon);
    el.appendChild(text);
    el.appendChild(btn);
    stack.appendChild(el);
    pasang(el);
  };
})();
