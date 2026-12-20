(function (Drupal, once) {
  'use strict';
  const controllers = new WeakMap();

  function enhance(view) {
    const lifetime = new AbortController();
    const events = { signal: lifetime.signal };
    let request = null;
    let timer = null;
    let generation = 0;
    view.classList.add('tv-catalog--ajax');

    function status(message, error = false, url = null) {
      const region = view.querySelector('[data-tv-catalog-status]');
      if (!region) return;
      region.classList.toggle('visually-hidden', !error);
      region.classList.toggle('is-error', error);
      region.textContent = message;
      if (url) {
        const link = document.createElement('a');
        link.href = url;
        link.textContent = Drupal.t('Otwórz wyniki');
        region.append(' ', link);
      }
      const inline = view.querySelector('[data-tv-catalog-error]');
      if (inline) {
        inline.hidden = !error;
        inline.replaceChildren(...[...region.childNodes].map(node => node.cloneNode(true)));
      }
    }

    function cancel() {
      clearTimeout(timer);
      request?.abort();
      generation++;
    }

    function formUrl(reset = false) {
      const form = view.querySelector('form.views-exposed-form');
      const url = new URL(form.action, window.location.href);
      url.search = '';
      if (!reset) {
        for (const [name, value] of new FormData(form)) {
          if (typeof value !== 'string' || value === '' || name === 'page' || name === 'reset') continue;
          if (name === 'category' && value === 'All') continue;
          url.searchParams.append(name, value);
        }
      }
      return url;
    }

    function focusSnapshot() {
      const active = document.activeElement;
      if (!view.contains(active)) return null;
      if (active.matches('summary')) return { group: active.closest('[data-tv-facet-key]')?.dataset.tvFacetKey ?? null, summary: true };
      if (!active.name) return null;
      return { name: active.name, value: active.value, type: active.type, start: active.selectionStart, end: active.selectionEnd };
    }

    function restoreFocus(snapshot) {
      if (!snapshot) return;
      let target;
      if (snapshot.summary) {
        target = snapshot.group
          ? [...view.querySelectorAll('[data-tv-facet-key]')].find(group => group.dataset.tvFacetKey === snapshot.group)?.querySelector('summary')
          : view.querySelector('.tv-facet-sidebar > summary');
      } else {
        target = [...view.querySelectorAll('input, select, button')].find(input => input.name === snapshot.name && (!['checkbox', 'radio'].includes(snapshot.type) || input.value === snapshot.value));
      }
      if (!target || !target.getClientRects().length) return;
      target.focus({ preventScroll: true });
      if (snapshot.start != null && typeof target.setSelectionRange === 'function') target.setSelectionRange(snapshot.start, snapshot.end);
    }

    async function load(url, historyMode = 'push', closePanel = false, scrollResults = false) {
      if (url.origin !== window.location.origin) return;
      cancel();
      const current = generation;
      const controller = new AbortController();
      request = controller;
      view.classList.add('is-loading');
      view.setAttribute('aria-busy', 'true');
      status(Drupal.t('Aktualizuję produkty…'));
      try {
        // The normal GET route retains Search API/Facets cache, access and URLs.
        const response = await fetch(url.href, { signal: controller.signal, credentials: 'same-origin', headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
        if (!response.ok || new URL(response.url).origin !== window.location.origin) throw new Error('Catalog response unavailable');
        const html = await response.text();
        if (current !== generation || !view.isConnected) return;
        const next = new DOMParser().parseFromString(html, 'text/html').querySelector('.tv-faceted-catalog');
        if (!next) throw new Error('Catalog missing in response');
        const panel = view.querySelector('.tv-facet-sidebar');
        const panelOpen = !closePanel && panel?.open;
        const panelScroll = view.querySelector('.tv-facet-panel')?.scrollTop ?? 0;
        const groups = new Map([...view.querySelectorAll('[data-tv-facet-key]')].map(group => [group.dataset.tvFacetKey, group.open]));
        const focus = focusSnapshot();
        const position = { x: window.scrollX, y: window.scrollY };
        for (const child of view.children) Drupal.detachBehaviors(child, window.drupalSettings, 'unload');
        view.replaceChildren(...[...next.childNodes].map(node => document.importNode(node, true)));
        const replacementPanel = view.querySelector('.tv-facet-sidebar');
        if (replacementPanel) replacementPanel.open = Boolean(panelOpen);
        for (const group of view.querySelectorAll('[data-tv-facet-key]')) if (groups.has(group.dataset.tvFacetKey)) group.open = groups.get(group.dataset.tvFacetKey);
        Drupal.attachBehaviors(view, window.drupalSettings);
        if (historyMode === 'push' && url.href !== window.location.href) window.history.pushState({ ...window.history.state, tvCatalog: true }, '', url.href);
        const replacementScroll = view.querySelector('.tv-facet-panel');
        if (replacementScroll) replacementScroll.scrollTop = panelScroll;
        if (closePanel) replacementPanel?.querySelector('summary').focus({ preventScroll: true });
        else restoreFocus(focus);
        window.scrollTo(position.x, position.y);
        if (scrollResults) (view.querySelector('.view-header') ?? view).scrollIntoView({ block: 'start' });
        status(Drupal.t('Zaktualizowano wyniki.') + ' ' + (view.querySelector('.view-header')?.textContent.trim().replace(/\s+/g, ' ') ?? ''));
      } catch (error) {
        if (error.name !== 'AbortError' && current === generation) status(Drupal.t('Nie udało się odświeżyć produktów. Spróbuj ponownie.'), true, url.href);
      } finally {
        if (current === generation) {
          request = null;
          view.classList.remove('is-loading');
          view.setAttribute('aria-busy', 'false');
        }
      }
    }

    view.addEventListener('change', event => {
      if (event.target.matches('form.views-exposed-form input[type=checkbox], form.views-exposed-form input[type=radio], form.views-exposed-form select')) load(formUrl());
    }, events);
    view.addEventListener('input', event => {
      if (!event.target.matches('form.views-exposed-form input[type=text], form.views-exposed-form input[type=search]') || event.isComposing) return;
      cancel();
      timer = setTimeout(() => load(formUrl()), 450);
    }, events);
    view.addEventListener('submit', event => {
      if (!event.target.matches('form.views-exposed-form')) return;
      event.preventDefault();
      load(formUrl(event.submitter?.name === 'reset'), 'push', true);
    }, events);
    view.addEventListener('click', event => {
      const close = event.target.closest('[data-tv-facets-close]');
      if (close) {
        const panel = close.closest('.tv-facet-sidebar');
        panel.open = false;
        panel.querySelector('summary').focus();
      }
      const reset = event.target.closest('form.views-exposed-form [name=reset]');
      if (reset) { event.preventDefault(); load(formUrl(true), 'push', true); }
      const link = event.target.closest('.pager a');
      if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0) {
        const url = new URL(link.href);
        if (url.origin === window.location.origin) { event.preventDefault(); load(url, 'push', true, true); }
      }
    }, events);
    view.addEventListener('keydown', event => {
      const panel = event.target.closest('.tv-facet-sidebar');
      if (event.key === 'Escape' && panel?.open) {
        panel.open = false;
        panel.querySelector('summary').focus();
        event.preventDefault();
        event.stopPropagation();
      }
    }, events);
    document.addEventListener('pointerdown', event => {
      const panel = view.querySelector('.tv-facet-sidebar');
      if (panel?.open && !panel.contains(event.target)) panel.open = false;
    }, events);
    window.addEventListener('popstate', () => load(new URL(window.location.href), 'none'), events);
    return () => { cancel(); lifetime.abort(); };
  }

  Drupal.behaviors.tvCatalogFacets = {
    attach(context) { once('tv-catalog-ajax', '.tv-faceted-catalog', context).forEach(view => controllers.set(view, enhance(view))); },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') return;
      const views = [...context.querySelectorAll('.tv-faceted-catalog')];
      if (context.matches?.('.tv-faceted-catalog')) views.push(context);
      views.forEach(view => controllers.get(view)?.());
    },
  };
})(Drupal, once);
