const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

test('Removing one image clears its reference and preview without changing another field', () => {
  const elements = new Map();
  const pickers = ['desktop', 'mobile'].map((name) => {
    const id = `hs-slider-media-0-${name}`;
    const input = { value: '42', events: [], attrs: {}, setAttribute(key, value) { this.attrs[key] = value; }, removeAttribute(key) { delete this.attrs[key]; }, dispatchEvent(event) { this.events.push(event); } };
    const preview = { textContent: 'Image preview', attrs: {}, setAttribute(key, value) { this.attrs[key] = value; }, removeAttribute(key) { delete this.attrs[key]; } };
    const button = { addEventListener(type, fn) { this.click = fn; } };
    const open = { addEventListener(type, fn) { this.click = fn; } };
    elements.set(id, input);
    elements.set(`${id}-preview`, preview);
    return { dataset: { selectionId: id, mediaSlot: name }, closest: () => ({ querySelector: () => input }), querySelector: (selector) => selector === '[data-hs-media-preview]' ? preview : selector === '[data-hs-media-open]' ? open : button, input, preview, button, open };
  });
  const detached = [];
  const Drupal = { behaviors: {}, t: (text) => text, detachBehaviors: (element) => detached.push(element) };
  vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../js/hs-media-picker.js'), 'utf8'), {
    Drupal, once: () => pickers, drupalSettings: {},
    document: { querySelectorAll: () => pickers.flatMap((picker) => [picker.input, picker.preview]) },
    Event: class { constructor(type, options) { this.type = type; this.bubbles = options.bubbles; } }
  });
  Drupal.behaviors.hsSliderMediaPicker.attach({});
  pickers[0].open.click();
  assert.equal(pickers[0].input.attrs['data-hs-media-active'], 'true');
  assert.equal(pickers[0].preview.attrs['data-hs-media-active'], 'true');
  pickers[1].open.click();
  assert.equal(pickers[0].input.attrs['data-hs-media-active'], undefined);
  assert.equal(pickers[1].input.attrs['data-hs-media-active'], 'true');
  pickers[0].button.click();
  assert.equal(pickers[0].input.value, '0');
  assert.equal(pickers[0].input.events[0].type, 'change');
  assert.equal(pickers[0].preview.textContent, 'Nie wybrano zdjęcia.');
  assert.deepEqual(detached, [pickers[0].preview]);
  assert.equal(pickers[1].input.value, '42');
  assert.equal(pickers[1].preview.textContent, 'Image preview');
});
