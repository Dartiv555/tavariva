(function (Drupal, once) {
  'use strict';
  // Six decimal places, using integers throughout money calculations.
  const scale = 1000000n;
  function parse(value) {
    const text = value.trim().replace(',', '.');
    if (!/^[+-]?\d{1,13}(?:\.\d{1,6})?$/.test(text)) throw new Error('Podaj poprawną liczbę, maks. 6 miejsc po przecinku.');
    const negative = text.startsWith('-');
    const parts = text.replace(/^[+-]/, '').split('.');
    const number = BigInt(parts[0]) * scale + BigInt((parts[1] || '').padEnd(6, '0'));
    return negative ? -number : number;
  }
  function rounded(value, divisor) {
    return value >= 0n ? (value + divisor / 2n) / divisor : -((-value + divisor / 2n) / divisor);
  }
  function format(value) {
    return (value / scale).toString() + (value % scale ? '.' + (value % scale).toString().padStart(6, '0').replace(/0+$/, '') : '');
  }
  Drupal.behaviors.hsWorksheet = {
    attach(context) {
      once('hs-worksheet', 'form.hs-stock-csv-variations, form:has(.hs-worksheet)', context).forEach((form) => {
        const all = form.querySelector('[data-hs-all]');
        all.addEventListener('change', () => form.querySelectorAll('[data-hs-select]').forEach((box) => { box.checked = all.checked; }));
        form.querySelector('[data-hs-apply]').addEventListener('click', () => {
          const status = form.querySelector('[data-hs-status]');
          try {
            const amount = parse(form.querySelector('[data-hs-amount]').value);
            const column = form.querySelector('[data-hs-column]').value;
            const operation = form.querySelector('[data-hs-operation]').value;
            const changes = [];
            form.querySelectorAll('[data-hs-select]:checked').forEach((box) => {
              const input = box.closest('tr').querySelector('[data-hs-price="' + column + '"]');
              if (!input || input.disabled) return;
              if (operation !== 'set' && !input.value.trim()) return;
              const current = operation === 'set' ? 0n : parse(input.value);
              let value = operation === 'set' ? amount : operation === 'add' ? current + amount : current + rounded(current * amount, 100n * scale);
              // Stock precision is 2; monetary calculations preserve 6 decimals.
              if (column === 'quantity') value = rounded(value, 10000n) * 10000n;
              if (value < 0n || value >= (column === 'quantity' ? 1000000000n : 10000000000000n) * scale) throw new Error('Wynik poza dozwolonym zakresem. Nie zastosowano operacji.');
              changes.push([input, format(value)]);
            });
            changes.forEach(([input, value]) => { input.value = value; input.dispatchEvent(new Event('change', { bubbles: true })); });
            status.textContent = 'Zmieniono pola: ' + changes.length + '. Zapisz zmiany przyciskiem pod tabelą.';
          }
          catch (error) { status.textContent = error.message; }
        });
      });
    }
  };
})(Drupal, once);
