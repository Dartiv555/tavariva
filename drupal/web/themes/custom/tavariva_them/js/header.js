(function (Drupal, once) {
  Drupal.behaviors.tvHeaderMenus = {
    attach(context) {
      once('tv-header-menu', '[data-tv-header-menu]', context).forEach(menu => {
        menu.addEventListener('toggle', () => {
          if (menu.open) document.querySelectorAll('[data-tv-header-menu]').forEach(other => { if (other !== menu) other.open = false; });
        });
        menu.addEventListener('keydown', event => {
          if (event.key === 'Escape') { menu.open = false; menu.querySelector('summary').focus(); event.stopPropagation(); }
        });
        menu.addEventListener('focusout', event => { if (event.relatedTarget && !menu.contains(event.relatedTarget)) menu.open = false; });
      });
      once('tv-header-outside', 'html').forEach(() => {
        document.addEventListener('click', event => document.querySelectorAll('[data-tv-header-menu][open]').forEach(menu => { if (!menu.contains(event.target)) menu.open = false; }));
      });
    },
  };
})(Drupal, once);
