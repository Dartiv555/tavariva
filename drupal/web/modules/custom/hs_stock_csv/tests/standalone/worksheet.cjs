'use strict';
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const callbacks = {};
const inputs = [{value: '9999999999999.000001', disabled: false, dispatchEvent() {}}];
const controls = {
  '[data-hs-all]': {addEventListener() {}},
  '[data-hs-apply]': {addEventListener(event, callback) { callbacks.apply = callback; }},
  '[data-hs-status]': {textContent: ''},
  '[data-hs-amount]': {value: '0.000001'},
  '[data-hs-column]': {value: 'price'},
  '[data-hs-operation]': {value: 'add'},
};
const form = {
  querySelector(selector) { return controls[selector]; },
  querySelectorAll() { return inputs.map(input => ({closest() { return {querySelector() { return input; }}; }})); },
};
const Drupal = {behaviors: {}};
vm.runInNewContext(fs.readFileSync('js/worksheet.js', 'utf8'), {Drupal, once() {return [form];}, Event: class {}});
Drupal.behaviors.hsWorksheet.attach({});
callbacks.apply();
assert.equal(inputs[0].value, '9999999999999.000002');
controls['[data-hs-amount]'].value = '-10';
controls['[data-hs-operation]'].value = 'percent';
inputs[0].value = '12.345678';
callbacks.apply();
assert.equal(inputs[0].value, '11.11111');
inputs[0].value = '0.01';
controls['[data-hs-column]'].value = 'quantity';
controls['[data-hs-amount]'].value = '50';
callbacks.apply();
assert.equal(inputs[0].value, '0.02');
controls['[data-hs-column]'].value = 'price';
controls['[data-hs-operation]'].value = 'set';
controls['[data-hs-amount]'].value = '0';
callbacks.apply();
assert.equal(inputs[0].value, '0');
inputs[0].value = '1';
inputs.push({value: '2', disabled: false, dispatchEvent() {}});
controls['[data-hs-operation]'].value = 'add';
controls['[data-hs-amount]'].value = '-1.5';
callbacks.apply();
assert.equal(inputs[0].value, '1');
assert.equal(inputs[1].value, '2');
controls['[data-hs-amount]'].value = '1e3';
callbacks.apply();
assert.equal(inputs[0].value, '1');
inputs[1].disabled = true;
controls['[data-hs-operation]'].value = 'set';
controls['[data-hs-amount]'].value = '3,25';
callbacks.apply();
assert.equal(inputs[0].value, '3.25');
assert.equal(inputs[1].value, '2');
console.log('8 worksheet arithmetic checks passed');
