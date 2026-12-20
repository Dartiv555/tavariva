(function (Drupal, once) {
  'use strict';
  Drupal.behaviors.hsCustomer = {
    attach(context) {
      once('hs-customer-copy', '[data-hs-copy]', context).forEach((button) => {
        button.addEventListener('click', async () => {
          const root = button.closest('.hs-customer');
          const name = button.getAttribute('data-hs-copy');
          const source = Array.from(root.querySelectorAll('[data-hs-copy-source]')).find((item) => item.getAttribute('data-hs-copy-source') === name);
          const status = root.querySelector('[data-hs-copy-status]');
          if (!source || !status) return;
          button.disabled = true;
          try {
            if (!navigator.clipboard) throw new Error('Clipboard unavailable');
            await navigator.clipboard.writeText('value' in source ? source.value : source.textContent);
            status.textContent = Drupal.t('Skopiowano do schowka.');
          }
          catch (error) {
            if ('select' in source) source.select();
            else {
              const range = document.createRange();
              range.selectNodeContents(source);
              const selection = window.getSelection();
              selection.removeAllRanges();
              selection.addRange(range);
            }
            status.textContent = Drupal.t('Zaznaczono tekst. Skopiuj go ręcznie.');
          }
          finally { button.disabled = false; }
        });
      });
    }
  };
})(Drupal, once);
