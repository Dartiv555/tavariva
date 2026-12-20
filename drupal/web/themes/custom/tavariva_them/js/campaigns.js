(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.tavarivaCampaigns = {
    attach(context) {
      once('tavariva-campaigns', '[data-tv-campaigns]', context).forEach((carousel) => {
        const slides = Array.from(carousel.querySelectorAll('[data-tv-slide]'));
        const controls = carousel.querySelector('.tv-campaigns__controls');
        const announcement = carousel.querySelector('[data-tv-announcement]');
        let current = 0;

        controls.addEventListener('click', (event) => {
          const button = event.target.closest('[data-tv-step]');
          if (!button) {
            return;
          }
          slides[current].hidden = true;
          current = (current + Number(button.dataset.tvStep) + slides.length) % slides.length;
          slides[current].hidden = false;
          announcement.textContent = slides[current].querySelector('h2').textContent;
        });
        controls.hidden = false;
      });
    },
  };
})(Drupal, once);
