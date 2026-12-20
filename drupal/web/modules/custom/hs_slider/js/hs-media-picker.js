(function (Drupal, once, drupalSettings) {
  'use strict';
  Drupal.behaviors.hsSliderMediaPicker = {
    attach(context) {
      once('hs-slider-media-picker', '.hs-slider-media-picker', context).forEach((picker) => {
        const slot = picker.dataset.mediaSlot;
        const form = picker.closest('form');
        const input = form && form.querySelector(`input[data-hs-media-slot="${slot}"]`);
        const preview = picker.querySelector('[data-hs-media-preview]');
        const remove = picker.querySelector('[data-hs-media-remove]');
        if (!input || !preview || !remove) return;
        const open = picker.querySelector('[data-hs-media-open]');
        if (open) open.addEventListener('click', () => {
          document.querySelectorAll('[data-hs-media-active]').forEach((element) => element.removeAttribute('data-hs-media-active'));
          input.setAttribute('data-hs-media-active', 'true');
          preview.setAttribute('data-hs-media-active', 'true');
        }, true);
        remove.addEventListener('click', () => {
          input.value = '0';
          input.dispatchEvent(new Event('change', { bubbles: true }));
          Drupal.detachBehaviors(preview, drupalSettings, 'unload');
          preview.textContent = Drupal.t('Nie wybrano zdjęcia.');
        });
      });
    }
  };
})(Drupal, once, drupalSettings);
