(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.hsSliderColors = {
    attach(context) {
      once('hs-slider-color', '[data-hs-color]', context).forEach((input) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'hs-editor-color';
        const picker = document.createElement('input');
        picker.type = 'color';
        picker.setAttribute('aria-label', Drupal.t('Wybierz kolor — @label', { '@label': input.dataset.hsColor }));
        input.before(wrapper);
        wrapper.append(picker, input);
        const sync = () => {
          picker.value = /^#[0-9a-f]{6}$/i.test(input.value) ? input.value : '#ffffff';
        };
        sync();
        input.addEventListener('input', sync);
        picker.addEventListener('input', () => {
          input.value = picker.value;
          input.dispatchEvent(new Event('input', { bubbles: true }));
        });
        picker.addEventListener('change', () => {
          input.value = picker.value;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        });
      });
    },
  };

  Drupal.behaviors.hsSliderSlideOrder = {
    attach(context) {
      const selector = '[data-hs-slider-order]';
      const lists = context.matches?.(selector) ? [context] : context.querySelectorAll(selector);
      once('hs-slider-slide-order', lists).forEach((list) => {
        const rows = Array.from(list.querySelectorAll(':scope > [data-hs-slider-row]'));
        const addButton = list.querySelector('[data-hs-slider-add-slide]');
        const status = document.createElement('span');
        status.className = 'visually-hidden';
        status.setAttribute('role', 'status');
        list.append(status);
        let dragged = null;

        function announce(row) {
          const visibleRows = rowsInOrder();
          const position = visibleRows.indexOf(row) + 1;
          status.textContent = Drupal.t('Przeniesiono slajd na pozycję @position z @total.', {
            '@position': position,
            '@total': visibleRows.length,
          });
        }

        function rowsInOrder() {
          return Array.from(list.querySelectorAll(':scope > [data-hs-slider-row]:not([hidden])'));
        }

        rows.forEach((row) => {
          const summary = row.querySelector(':scope > summary');
          const removed = row.querySelector('[data-hs-slider-removed]');
          const remove = row.querySelector('[data-hs-slider-remove-slide]');
          function hideSlide() {
            removed.value = '1';
            row.hidden = true;
            row.querySelectorAll('input, button, select, textarea').forEach((input) => {
              if (input !== removed) input.disabled = true;
            });
            addButton.hidden = rowsInOrder().length >= Number(addButton.dataset.hsSliderAddSlide);
          }
          if (removed.value === '1') {
            hideSlide();
            return;
          }
          remove.addEventListener('click', () => {
            const visibleRows = rowsInOrder();
            const index = visibleRows.indexOf(row);
            hideSlide();
            const neighbour = visibleRows[index + 1] || visibleRows[index - 1];
            (neighbour?.querySelector(':scope > summary') || addButton).focus();
            status.textContent = Drupal.t('Usunięto slajd z listy. Zapisz blok, aby zatwierdzić zmianę.');
          });
          const controls = document.createElement('span');
          controls.className = 'hs-slider-order-controls';
          const handle = document.createElement('span');
          handle.className = 'hs-slider-order-handle';
          handle.draggable = true;
          handle.textContent = '⠿';
          handle.title = Drupal.t('Przeciągnij slajd');
          handle.setAttribute('aria-hidden', 'true');
          handle.addEventListener('dragstart', (event) => {
            dragged = row;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', row.id);
          });
          handle.addEventListener('dragend', () => { dragged = null; });
          controls.append(handle);

          [[-1, '↑', Drupal.t('Przesuń slajd w górę')], [1, '↓', Drupal.t('Przesuń slajd w dół')]].forEach(([direction, symbol, label]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = symbol;
            button.title = label;
            button.setAttribute('aria-label', label);
            button.addEventListener('click', (event) => {
              event.preventDefault();
              event.stopPropagation();
              const visibleRows = rowsInOrder();
              const neighbour = visibleRows[visibleRows.indexOf(row) + direction];
              if (!neighbour) return;
              neighbour.insertAdjacentElement(direction < 0 ? 'beforebegin' : 'afterend', row);
              button.focus();
              announce(row);
            });
            controls.append(button);
          });
          controls.addEventListener('click', (event) => event.preventDefault());
          summary.append(controls);

          row.addEventListener('dragover', (event) => {
            if (dragged && dragged !== row) {
              event.preventDefault();
              event.dataTransfer.dropEffect = 'move';
            }
          });
          row.addEventListener('drop', (event) => {
            if (!dragged || dragged === row) return;
            event.preventDefault();
            const bounds = summary.getBoundingClientRect();
            row.insertAdjacentElement(event.clientY < bounds.top + bounds.height / 2 ? 'beforebegin' : 'afterend', dragged);
            announce(dragged);
            dragged = null;
          });
        });
      });
    },
  };
})(Drupal, once);
