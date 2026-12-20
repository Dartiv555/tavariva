// Behavior checks with a small DOM substitute; no external dependencies.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');

class Element {
  constructor(dataset = {}) { this.dataset = dataset; this.hidden = false; this.events = {}; this.attrs = {}; }
  addEventListener(name, callback) { (this.events[name] ??= []).push(callback); }
  emit(name, event = {}) { (this.events[name] ?? []).forEach((fn) => fn(event)); }
  setAttribute(name, value) { this.attrs[name] = value; }
  removeAttribute(name) { delete this.attrs[name]; }
  hasAttribute(name) { return name.slice(5) in this.dataset; }
  closest() { return this; }
  contains() { return false; }
}

function setup({ autoplay = true, reduced = false, count = 3, effect = 'fade', animate = false } = {}) {
  const slides = Array.from({ length: count }, () => new Element());
  const animations = [];
  if (animate) slides.forEach((slide) => {
    slide.animate = (frames, timing) => {
      const animation = new Element();
      animation.frames = frames;
      animation.timing = timing;
      animation.cancel = () => { animation.cancelled = true; };
      animations.push(animation);
      return animation;
    };
  });
  slides.forEach((slide, i) => { slide.hidden = i > 0; });
  const dots = slides.map((_, i) => new Element({ slide: String(i) }));
  const controls = new Element();
  controls.hidden = true;
  const pause = new Element();
  const status = new Element();
  const root = new Element({ autoplay: String(autoplay), interval: '6000', effect, duration: '750' });
  const next = new Element({ direction: '1' });
  controls.querySelector = () => next;
  root.querySelectorAll = (query) => query === '.hs-slider__slide' ? slides : dots;
  root.querySelector = (query) => ({ '.hs-slider__controls': controls, '.hs-slider__pause': pause, '.hs-slider__status': status }[query]);
  const motion = new Element();
  motion.matches = reduced;
  const document = new Element();
  document.hidden = false;
  let timerId = 0;
  const timers = new Map();
  const window = {
    matchMedia: () => motion,
    setTimeout: (fn) => { timers.set(++timerId, fn); return timerId; },
    clearTimeout: (id) => timers.delete(id)
  };
  let observer;
  class IntersectionObserver {
    constructor(callback) { this.callback = callback; observer = this; }
    observe() {}
    disconnect() { this.disconnected = true; }
  }
  const once = () => [root];
  once.remove = () => [root];
  const Drupal = { behaviors: {}, t: (text, args = {}) => Object.entries(args).reduce((s, [key, val]) => s.replace(key, val), text) };
  vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname, '../js/hs-slider.js'), 'utf8'), { Drupal, once, window, document, IntersectionObserver, AbortController });
  Drupal.behaviors.hsSlider.attach({});
  return { root, slides, dots, controls, pause, status, motion, document, timers, observer, Drupal, next, animations,
    tick() { const [id, callback] = timers.entries().next().value; timers.delete(id); callback(); },
    click(button) { controls.emit('click', { target: button }); }
  };
}

test('Manual controls wrap and announce the current slide', () => {
  const s = setup({ autoplay: false });
  assert.equal(s.controls.hidden, false);
  s.click(new Element({ direction: '-1' }));
  assert.equal(s.slides[2].hidden, false);
  assert.equal(s.slides[0].hidden, true);
  assert.equal(s.dots[2].attrs['aria-current'], 'true');
  assert.equal(s.status.textContent, 'Slajd 3 z 3');
  s.click(s.dots[1]);
  assert.equal(s.slides[1].hidden, false);
  let prevented = false;
  s.root.emit('keydown', { key: 'ArrowRight', preventDefault() { prevented = true; } });
  assert.equal(prevented, true);
  assert.equal(s.slides[2].hidden, false);
  assert.equal(s.timers.size, 0);
});

test('Autoplay pauses for hover, focus, visibility, reduced motion and explicit pause', () => {
  const s = setup();
  assert.equal(s.timers.size, 1);
  s.tick();
  assert.equal(s.slides[1].hidden, false);
  assert.equal(s.status.textContent, undefined);
  s.root.emit('mouseenter'); assert.equal(s.timers.size, 0);
  s.root.emit('mouseleave'); assert.equal(s.timers.size, 1);
  s.root.emit('focusin'); assert.equal(s.timers.size, 0);
  s.root.emit('focusout', { relatedTarget: null }); assert.equal(s.timers.size, 1);
  s.document.hidden = true; s.document.emit('visibilitychange'); assert.equal(s.timers.size, 0);
  s.document.hidden = false; s.document.emit('visibilitychange'); assert.equal(s.timers.size, 1);
  s.observer.callback([{ isIntersecting: false }]); assert.equal(s.timers.size, 0);
  s.observer.callback([{ isIntersecting: true }]); assert.equal(s.timers.size, 1);
  s.motion.matches = true; s.motion.emit('change'); assert.equal(s.timers.size, 0);
  s.motion.matches = false; s.motion.emit('change'); assert.equal(s.timers.size, 1);
  s.click(s.pause); assert.equal(s.timers.size, 0); assert.equal(s.pause.attrs['aria-pressed'], 'true');
  s.root.emit('mouseleave'); assert.equal(s.timers.size, 0);
  s.click(s.pause); assert.equal(s.timers.size, 1);
  s.Drupal.behaviors.hsSlider.detach({}, {}, 'unload');
  assert.equal(s.timers.size, 0);
  assert.equal(s.observer.disconnected, true);
});

test('Horizontal swipe changes slides; vertical swipe permits page scrolling', () => {
  const s = setup({ autoplay: false });
  s.root.emit('touchstart', { touches: [{ clientX: 200, clientY: 100 }] });
  s.root.emit('touchend', { changedTouches: [{ clientX: 100, clientY: 105 }] });
  assert.equal(s.slides[1].hidden, false);
  s.root.emit('touchstart', { touches: [{ clientX: 200, clientY: 100 }] });
  s.root.emit('touchend', { changedTouches: [{ clientX: 100, clientY: 350 }] });
  assert.equal(s.slides[1].hidden, false);
});

test('Single slide hides controls; reduced motion prevents autoplay', () => {
  const single = setup({ count: 1 });
  assert.equal(single.controls.hidden, true);
  assert.equal(single.timers.size, 0);
  assert.equal(setup({ reduced: true }).timers.size, 0);
});

test('Manual slider does not create autoplay observers or timers', () => {
  const s = setup({ autoplay: false });
  assert.equal(s.observer, undefined);
  assert.equal(s.timers.size, 0);
  s.click(s.next);
  assert.equal(s.slides[1].hidden, false);
  assert.equal(s.timers.size, 0);
});

for (const effect of ['fade', 'slide', 'vertical', 'zoom']) {
  test(`${effect}: outgoing content is inert; completion keeps only the selected slide`, () => {
    const s = setup({ autoplay: false, animate: true, effect });
    s.click(s.next);
    assert.equal(s.animations.length, 2);
    assert.equal(s.animations[1].timing.duration, 750);
    assert.equal(s.slides[0].hidden, false);
    assert.equal(s.slides[0].inert, true);
    assert.equal(s.slides[0].attrs['aria-hidden'], 'true');
    assert.equal(s.slides[1].inert, false);
    s.animations[1].emit('finish');
    assert.equal(s.slides[0].hidden, true);
    assert.equal(s.slides[1].hidden, false);
    assert.equal(s.animations.every((a) => a.cancelled), true);
  });
}

test('Rapid navigation cancels the previous transition; stale finish cannot hide the new slide', () => {
  const s = setup({ autoplay: false, animate: true, effect: 'slide' });
  s.click(s.next);
  const stale = s.animations[1];
  s.click(s.next);
  assert.equal(stale.cancelled, true);
  stale.emit('finish');
  assert.equal(s.slides[2].hidden, false);
  assert.equal(s.animations[3].cancelled, undefined);
  s.animations[3].emit('finish');
  assert.deepEqual(s.slides.map((slide) => slide.hidden), [true, true, false]);
});

test('Reduced motion and none disable effects; preference change cancels an active effect', () => {
  for (const options of [{ reduced: true }, { effect: 'none' }]) {
    const s = setup({ autoplay: false, animate: true, ...options });
    s.click(s.next);
    assert.equal(s.animations.length, 0);
    assert.equal(s.slides[0].hidden, true);
  }
  const s = setup({ autoplay: false, animate: true });
  s.click(s.next);
  s.motion.matches = true;
  s.motion.emit('change');
  assert.equal(s.animations.every((a) => a.cancelled), true);
  assert.equal(s.slides[0].hidden, true);
});

test('Previous navigation reverses slide direction; detach cancels active animations', () => {
  const s = setup({ autoplay: false, animate: true, effect: 'slide' });
  s.click(new Element({ direction: '-1' }));
  assert.equal(s.animations[1].frames[0].transform, 'translateX(-100%)');
  s.Drupal.behaviors.hsSlider.detach({}, {}, 'unload');
  assert.equal(s.animations.every((a) => a.cancelled), true);
  assert.equal(s.slides[2].hidden, false);
  assert.equal(s.slides[0].hidden, true);
});
