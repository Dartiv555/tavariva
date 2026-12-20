(function (Drupal, once) {
  'use strict';
  Drupal.behaviors.tvConsentSettings = {
    attach(context) {
      once('tv-consent-settings', '[data-tv-consent-settings]', context).forEach(button => {
        button.addEventListener('click', () => {
          if (window.klaro?.show && Drupal.behaviors.klaro?.config) window.klaro.show(Drupal.behaviors.klaro.config, true);
          else window.location.href = Drupal.url('informacje/cookies');
        });
      });
    }
  };
})(Drupal, once);
