(function (Drupal, once) {
  'use strict';
  const instances = new WeakMap();
  Drupal.behaviors.hsSlider = {
    attach(context) {
      once('hs-slider', '.hs-slider', context).forEach((root) => {
        const slides = [...root.querySelectorAll('.hs-slider__slide')];
        if (slides.length < 2) return;
        const controls = root.querySelector('.hs-slider__controls');
        const dots = [...root.querySelectorAll('[data-slide]')];
        const pause = root.querySelector('.hs-slider__pause');
        const status = root.querySelector('.hs-slider__status');
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const abort = new AbortController();
        const options = { signal: abort.signal };
        let index = 0;
        let timer = null;
        let paused = false;
        let hovered = false;
        let focused = false;
        let visible = true;
        let touch = null;
        let animations = [];
        const effect = ['none', 'fade', 'slide', 'vertical', 'zoom'].includes(root.dataset.effect) ? root.dataset.effect : 'fade';
        const duration = Math.max(100, Math.min(2000, Number(root.dataset.duration) || 600));
        const normalize = () => {
          slides.forEach((slide, i) => {
            slide.hidden = i !== index;
            slide.inert = i !== index;
            if (i === index) slide.removeAttribute('aria-hidden');
            else slide.setAttribute('aria-hidden', 'true');
          });
        };
        const cancelTransition = () => {
          if (!animations.length) return;
          animations.forEach((animation) => animation.cancel());
          animations = [];
          normalize();
        };
        const delay = Math.max(3000, Number(root.dataset.interval) || 6000);
        const stop = () => { window.clearTimeout(timer); timer = null; };
        const schedule = () => {
          stop();
          if (root.dataset.autoplay === 'true' && !paused && !hovered && !focused && visible && !document.hidden && !motion.matches) {
            timer = window.setTimeout(() => { show(index + 1, false); }, delay);
          }
        };
        const show = (next, announce = true) => {
          cancelTransition();
          const previous = index;
          const direction = next < index ? -1 : 1;
          index = (next + slides.length) % slides.length;
          if (slides[previous].contains(document.activeElement)) {
            controls.querySelector('[data-direction="1"]').focus();
          }
          normalize();
          if (previous !== index && effect !== 'none' && !motion.matches && typeof slides[index].animate === 'function') {
            const outgoing = slides[previous];
            const incoming = slides[index];
            outgoing.hidden = false;
            let enter = [{ opacity: 0 }, { opacity: 1 }];
            let leave = [{ opacity: 1 }, { opacity: 0 }];
            if (effect === 'slide' || effect === 'vertical') {
              const axis = effect === 'slide' ? 'X' : 'Y';
              enter = [{ transform: `translate${axis}(${direction * 100}%)` }, { transform: `translate${axis}(0)` }];
              leave = [{ transform: `translate${axis}(0)` }, { transform: `translate${axis}(${-direction * 100}%)` }];
            }
            if (effect === 'zoom') {
              enter = [{ opacity: 0, transform: 'scale(1.06)' }, { opacity: 1, transform: 'scale(1)' }];
              leave = [{ opacity: 1, transform: 'scale(1)' }, { opacity: 0, transform: 'scale(.98)' }];
            }
            const timing = { duration, easing: 'cubic-bezier(.22,.61,.36,1)', fill: 'both' };
            animations = [outgoing.animate(leave, timing), incoming.animate(enter, timing)];
            const currentAnimation = animations[1];
            currentAnimation.addEventListener('finish', () => {
              if (animations[1] === currentAnimation) cancelTransition();
            }, { once: true });
          }
          dots.forEach((dot, i) => { dot.setAttribute('aria-current', String(i === index)); });
          if (announce) status.textContent = Drupal.t('Slajd @current z @total', { '@current': index + 1, '@total': slides.length });
          schedule();
        };
        controls.hidden = false;
        controls.addEventListener('click', (event) => {
          const button = event.target.closest('button');
          if (!button) return;
          if (button.hasAttribute('data-slide')) show(Number(button.dataset.slide));
          if (button.hasAttribute('data-direction')) show(index + Number(button.dataset.direction));
          if (button === pause) {
            paused = !paused;
            pause.textContent = paused ? Drupal.t('Wznów') : Drupal.t('Pauza');
            pause.setAttribute('aria-label', paused ? Drupal.t('Wznów przewijanie') : Drupal.t('Wstrzymaj przewijanie'));
            pause.setAttribute('aria-pressed', String(paused));
            schedule();
          }
        }, options);
        root.addEventListener('keydown', (event) => {
          if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            show(index + (event.key === 'ArrowRight' ? 1 : -1));
          }
        }, options);
        root.addEventListener('mouseenter', () => { hovered = true; stop(); }, options);
        root.addEventListener('mouseleave', () => { hovered = false; schedule(); }, options);
        root.addEventListener('focusin', () => { focused = true; stop(); }, options);
        root.addEventListener('focusout', (event) => { focused = root.contains(event.relatedTarget); schedule(); }, options);
        root.addEventListener('touchstart', (event) => {
          touch = event.touches.length === 1 ? { x: event.touches[0].clientX, y: event.touches[0].clientY } : null;
          stop();
        }, { ...options, passive: true });
        root.addEventListener('touchend', (event) => {
          if (touch && event.changedTouches.length) {
            const dx = event.changedTouches[0].clientX - touch.x;
            const dy = event.changedTouches[0].clientY - touch.y;
            if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) show(index + (dx < 0 ? 1 : -1));
          }
          touch = null;
          schedule();
        }, { ...options, passive: true });
        root.addEventListener('touchcancel', () => { touch = null; schedule(); }, options);
        motion.addEventListener('change', () => { cancelTransition(); schedule(); }, options);
        let observer = null;
        if (root.dataset.autoplay === 'true') {
          document.addEventListener('visibilitychange', schedule, options);
          observer = new IntersectionObserver((entries) => {
            visible = entries[0].isIntersecting;
            schedule();
          });
          observer.observe(root);
        }
        instances.set(root, () => { stop(); cancelTransition(); abort.abort(); if (observer) observer.disconnect(); });
        schedule();
      });
    },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') return;
      once.remove('hs-slider', '.hs-slider', context).forEach((root) => {
        const cleanup = instances.get(root);
        if (cleanup) cleanup();
        instances.delete(root);
      });
    }
  };
})(Drupal, once);
