/**
 * Opens Drupal account pages in a dialog from the Tavariva header.
 */
(function (Drupal, drupalSettings) {
  'use strict';

  const settings = drupalSettings.tvAuth || {};
  let pending = false;

  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey ||
        event.ctrlKey || event.shiftKey || event.altKey || !(event.target instanceof Element)) {
      return;
    }

    const link = event.target.closest('a[href]');
    if (!link || link.target || link.hasAttribute('download')) {
      return;
    }

    let url = link.href;
    if (link.matches('.tv-header__actions > a') && link.getAttribute('href') === settings.accountUrl) {
      url = settings.loginUrl;
    }
    else if (!link.hasAttribute('data-tv-auth-open')) {
      return;
    }

    if (new URL(url, location.href).origin !== location.origin) {
      return;
    }

    event.preventDefault();
    if (pending) {
      return;
    }

    pending = true;
    link.setAttribute('aria-busy', 'true');
    const ajax = Drupal.ajax({
      url,
      dialogType: 'modal',
      dialog: { width: 464 },
      httpMethod: 'GET',
      progress: false,
    });
    ajax.execute()
      .fail(() => window.location.assign(url))
      .always(() => {
        pending = false;
        link.removeAttribute('aria-busy');
        Drupal.ajax.instances[ajax.instanceIndex] = null;
      });
  });
})(Drupal, drupalSettings);
