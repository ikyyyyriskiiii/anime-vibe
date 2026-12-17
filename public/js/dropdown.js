(function () {
  var menus = document.querySelectorAll('details.dropdown, details.user-menu');
  if (!menus.length) return;

  // Satu dropdown terbuka pada satu waktu
  menus.forEach(function (menu) {
    menu.addEventListener('toggle', function () {
      if (!menu.open) return;
      menus.forEach(function (lain) {
        if (lain !== menu && lain.open) lain.open = false;
      });
    });
  });

  // Klik di luar menu menutup dropdown
  document.addEventListener('click', function (e) {
    menus.forEach(function (menu) {
      if (menu.open && !menu.contains(e.target)) menu.open = false;
    });
  });

  // Escape menutup dropdown
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    menus.forEach(function (menu) {
      if (menu.open) menu.open = false;
    });
  });
})();
