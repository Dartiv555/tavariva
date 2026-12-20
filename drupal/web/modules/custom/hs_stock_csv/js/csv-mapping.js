(function (Drupal, once) {
  'use strict';

  function headers(text, delimiter) {
    const columns = [];
    let field = '';
    let quoted = false;
    text = text.replace(/^\uFEFF/, '');
    for (let i = 0; i < text.length; i++) {
      const character = text[i];
      if (character === '"' && quoted && text[i + 1] === '"') {
        field += '"';
        i++;
      }
      else if (character === '"' && (quoted || !field.trim())) {
        quoted = !quoted;
      }
      else if (!quoted && character === delimiter) {
        columns.push(field.trim());
        field = '';
      }
      else if (!quoted && /[\r\n]/.test(character)) {
        return [...columns, field.trim()];
      }
      else {
        field += character;
      }
    }
    return quoted ? [] : [...columns, field.trim()];
  }

  Drupal.behaviors.hsCsvMapping = {
    attach(context) {
      once('hs-csv-mapping', '[data-hs-csv-file]', context).forEach((input) => {
        const form = input.form;
        const delimiter = form.querySelector('[data-hs-csv-delimiter]');
        const list = document.createElement('datalist');
        list.id = input.id + '-headers';
        input.after(list);
        form.querySelectorAll('[data-hs-csv-column]').forEach((field) => field.setAttribute('list', list.id));
        let revision = 0;
        async function update() {
          const current = ++revision;
          list.replaceChildren();
          if (!input.files.length) return;
          try {
            const text = await input.files[0].slice(0, 65536).text();
            if (current !== revision) return;
            for (const name of new Set(headers(text, delimiter.value).filter(Boolean))) {
              const option = document.createElement('option');
              option.value = name;
              list.append(option);
            }
          }
          catch (error) {
            // Manual mapping remains available when reading suggestions fails.
          }
        }
        input.addEventListener('change', update);
        delimiter.addEventListener('change', update);
      });
    }
  };
})(Drupal, once);
