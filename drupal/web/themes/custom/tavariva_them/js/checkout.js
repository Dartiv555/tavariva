(function (Drupal, once) {
  'use strict';
  Drupal.behaviors.tvCheckout = {
    attach(context) {
      once('tv-checkout', '[data-tv-checkout-form]', context).forEach(form => {
        form.addEventListener('submit', event => {
          if (event.defaultPrevented || event.submitter?.name !== 'op' || event.submitter.classList.contains('use-ajax')) return;
          if (form.dataset.tvSubmitting === 'true') { event.preventDefault(); return; }
          form.dataset.tvSubmitting = 'true';
          form.classList.add('is-submitting');
          form.setAttribute('aria-busy', 'true');
          const status = form.querySelector('[data-tv-checkout-status]');
          if (status) status.textContent = Drupal.t('Przetwarzanie zamówienia… Poczekaj na przejście do następnego kroku.');
          // Keep the real submit control and its value intact for Drupal Form API.
        });
        const error = form.querySelector('input.error, select.error, textarea.error');
        if (error) error.focus();
        window.addEventListener('pageshow', () => {
          delete form.dataset.tvSubmitting;
          form.classList.remove('is-submitting');
          form.removeAttribute('aria-busy');
          const status = form.querySelector('[data-tv-checkout-status]');
          if (status) status.textContent = '';
        });
      });
    }
  };
})(Drupal, once);
