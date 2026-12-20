((Drupal, once) => {
  Drupal.behaviors.hsUnitsQuantity = {
    attach(context) {
      once('quantity-widget', '[data-quantity-widget]', context).forEach(widget => {
        const input = widget.querySelector('input[type="number"]');
        const minus = widget.querySelector('[data-quantity-minus]');
        const plus = widget.querySelector('[data-quantity-plus]');
        if (!input || !minus || !plus) return;
        if (!input.min) input.min = '1';
        if (!input.step || input.step === 'any') input.step = '1';
        const change = direction => {
          if (input.disabled || input.readOnly) return;
          const previous = input.value;
          if (!previous) input.value = input.min;
          else if (direction > 0) input.stepUp();
          else input.stepDown();
          if (previous !== input.value) {
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
          }
        };
        minus.setAttribute('aria-label', 'Zmniejsz ilość');
        plus.setAttribute('aria-label', 'Zwiększ ilość');
        minus.addEventListener('click', () => change(-1));
        plus.addEventListener('click', () => change(1));
      });
    },
  };
})(Drupal, once);