(function () {
  var menus = document.querySelectorAll('details.dropdown, details.user-menu');
  if (!menus.length) return;
  var mobile = window.matchMedia('(max-width: 767px)');

  function listOf(menu) {
    for (var i = 0; i < menu.children.length; i++) {
      if (menu.children[i].classList && menu.children[i].classList.contains('dropdown-menu')) return menu.children[i];
    }
    return null;
  }

  function resetMenu(list) {
    if (!list) return;
    list.style.position = '';
    list.style.left = '';
    list.style.top = '';
    list.style.right = '';
    list.style.minWidth = '';
    list.style.maxWidth = '';
    list.style.maxHeight = '';
  }

  // Di layar kecil menu diposisikan fixed agar tidak terpotong overflow baris pill/tab yang bisa di-scroll.
  function placeMenu(menu) {
    var list = listOf(menu);
    if (!list) return;
    if (!menu.open || !mobile.matches) {
      resetMenu(list);
      return;
    }
    var sum = null;
    for (var i = 0; i < menu.children.length; i++) {
      if (menu.children[i].tagName === 'SUMMARY') {
        sum = menu.children[i];
        break;
      }
    }
    if (!sum) return;
    var r = sum.getBoundingClientRect();
    var vw = window.innerWidth;
    var vh = window.innerHeight;
    var w = Math.min(Math.max(r.width, 190), vw - 24);
    var left = Math.min(Math.max(12, r.left), vw - w - 12);
    var bottomNav = document.querySelector('.m-bottom-nav');
    var navReserve = bottomNav && window.getComputedStyle(bottomNav).display !== 'none' ? bottomNav.getBoundingClientRect().height + 12 : 12;
    list.style.position = 'fixed';
    list.style.left = left + 'px';
    list.style.top = (r.bottom + 6) + 'px';
    list.style.right = 'auto';
    list.style.minWidth = w + 'px';
    list.style.maxWidth = (vw - 24) + 'px';
    list.style.maxHeight = Math.max(120, vh - r.bottom - 6 - navReserve) + 'px';
  }

  function placeOpen() {
    menus.forEach(function (m) {
      if (m.open) placeMenu(m);
    });
  }

  // Satu dropdown terbuka pada satu waktu
  menus.forEach(function (menu) {
    menu.addEventListener('toggle', function () {
      if (!menu.open) {
        resetMenu(listOf(menu));
        return;
      }
      menus.forEach(function (lain) {
        if (lain !== menu && lain.open) lain.open = false;
      });
      placeMenu(menu);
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

  window.addEventListener('resize', placeOpen);
  window.addEventListener('scroll', placeOpen, true);
})();
