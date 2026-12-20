/**
 * @file
 * Adds a mobile disclosure for the administrative navigation.
 */

(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.tavarivaAdminSidebar = {
    attach(context) {
      once('tavariva-admin-sidebar', '[data-ta-shell]', context).forEach((shell) => {
        const toggle = shell.querySelector('.ta-menu-toggle');
        const sidebar = shell.querySelector('.ta-sidebar');

        if (!toggle || !sidebar) {
          return;
        }

        function setExpanded(expanded) {
          shell.classList.toggle('ta-sidebar-open', expanded);
          toggle.setAttribute('aria-expanded', String(expanded));
        }

        toggle.addEventListener('click', () => {
          setExpanded(toggle.getAttribute('aria-expanded') === 'false');
        });

        shell.addEventListener('keydown', (event) => {
          if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true'
            && toggle.getClientRects().length && (sidebar.contains(event.target) || event.target === toggle)) {
            setExpanded(false);
            toggle.focus();
          }
        });

        shell.classList.add('ta-sidebar-enhanced');
        toggle.hidden = false;
      });
    },
  };
})(Drupal, once);
