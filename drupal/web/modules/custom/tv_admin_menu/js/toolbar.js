(function (Drupal, once) {
  'use strict';
  const controllers = new WeakMap();
  Drupal.behaviors.tvAdminMenu = {
    attach(context) {
      once('tv-admin-menu', '[data-tv-admin-menu]', context).forEach((menu) => {
        const controller = new AbortController();
        controllers.set(menu, controller);
        const options = { signal: controller.signal };
        const groups = [...menu.querySelectorAll('[data-tv-admin-dropdown]')];
        groups.forEach((group) => group.addEventListener('toggle', () => {
          if (group.open) groups.forEach((other) => { if (other !== group) other.open = false; });
        }, options));
        menu.addEventListener('keydown', (event) => {
          if (event.key === 'Escape') {
            const opened = groups.find((group) => group.open);
            if (opened) { opened.open = false; opened.querySelector('summary').focus(); event.stopPropagation(); }
          }
        }, options);
        document.addEventListener('pointerdown', (event) => {
          if (!menu.contains(event.target)) groups.forEach((group) => { group.open = false; });
        }, options);
      });
    },
    detach(context, settings, trigger) {
      if (trigger === 'unload') once.filter('tv-admin-menu', '[data-tv-admin-menu]', context).forEach((menu) => controllers.get(menu)?.abort());
    },
  };
})(Drupal, once);
