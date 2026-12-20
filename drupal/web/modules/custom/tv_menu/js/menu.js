(function (Drupal, once) {
  'use strict';

  let instanceCount = 0;
  const selector = '[data-tv-menu]';

  Drupal.behaviors.tvMenu = {
    attach(context) {
      const roots = context.matches?.(selector) ? [context] : context.querySelectorAll(selector);
      once('tv-menu', roots).forEach((menu) => {
        const catalog = menu.querySelector('[data-tv-catalog]');
        const trigger = catalog.querySelector('summary');
        const panel = catalog.querySelector('.tv-menu__panel');
        const sidebar = panel.querySelector('.tv-menu__sidebar');
        const content = panel.querySelector('.tv-menu__sections');
        const buttons = Array.from(sidebar.querySelectorAll('button'));
        const sections = Array.from(content.querySelectorAll('[data-tv-section]'));
        const drawer = menu.querySelector('dialog');
        const back = drawer.querySelector('.tv-menu__back');
        const close = drawer.querySelector('.tv-menu__close');
        const drawerTitle = drawer.querySelector('strong');
        const desktop = window.matchMedia('(min-width: 64rem)');
        const controller = new AbortController();
        const options = { signal: controller.signal };
        const instance = ++instanceCount;
        const initial = sections.findIndex((section) => section.hasAttribute('data-tv-active'));
        let active = initial < 0 ? Math.max(0, sections.findIndex((section) => section.dataset.tvKey === 'Headphones')) : initial;
        let hoverTimer;
        let hoverOpened = false;
        menu.classList.add('tv-menu--enhanced');
        drawer.id = `tv-menu-drawer-${instance}`;

        function show(index) {
          const browsing = !desktop.matches && index === null;
          if (!browsing) {
            if (active !== index) {
              content.scrollTop = 0;
              drawer.querySelector('.tv-menu__drawer-body').scrollTop = 0;
            }
            active = index;
          }
          sidebar.hidden = !desktop.matches && !browsing;
          content.hidden = browsing;
          back.hidden = desktop.matches || browsing;
          drawerTitle.hidden = !back.hidden;
          buttons.forEach((button, position) => {
            const selected = !browsing && position === index;
            button.setAttribute('aria-expanded', String(selected));
            sections[position].hidden = !selected;
            sections[position].open = selected;
          });
        }

        function closeDrawer(restoreFocus = true) {
          if (!drawer.open && panel.parentElement === catalog) {
            return;
          }
          drawer.close();
          catalog.append(panel);
          catalog.open = false;
          if (restoreFocus) {
            trigger.focus();
          }
        }

        function syncLayout() {
          closeDrawer(false);
          clearTimeout(hoverTimer);
          hoverOpened = false;
          catalog.open = false;
          menu.classList.toggle('tv-menu--desktop', desktop.matches);
          if (desktop.matches) {
            trigger.removeAttribute('aria-haspopup');
            trigger.removeAttribute('aria-controls');
          }
          else {
            trigger.setAttribute('aria-haspopup', 'dialog');
            trigger.setAttribute('aria-controls', drawer.id);
          }
          show(desktop.matches ? active : null);
        }

        buttons.forEach((button, index) => {
          sections[index].id = `tv-menu-section-${instance}-${index}`;
          button.setAttribute('aria-controls', sections[index].id);
          button.addEventListener('pointerenter', (event) => {
            if (desktop.matches && event.pointerType === 'mouse' && !content.contains(document.activeElement)) {
              show(index);
            }
          }, options);
          button.addEventListener('click', () => {
            show(index);
            if (!desktop.matches) {
              sections[index].querySelector('h2').focus();
            }
          }, options);
          button.addEventListener('keydown', (event) => {
            if (!desktop.matches) {
              return;
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
              event.preventDefault();
              const offset = event.key === 'ArrowDown' ? 1 : -1;
              const next = (index + offset + buttons.length) % buttons.length;
              buttons[next].focus();
              show(next);
            }
            if (event.key === 'ArrowRight') {
              event.preventDefault();
              show(index);
              const target = sections[index].querySelector('a[href], h2');
              (sections[index].querySelector('a[href]') || target).focus();
            }
          }, options);
        });

        trigger.addEventListener('click', (event) => {
          if (!desktop.matches) {
            event.preventDefault();
            show(null);
            drawer.querySelector('.tv-menu__drawer-body').append(panel);
            drawer.showModal();
            close.focus();
          }
          else if (hoverOpened && catalog.open) {
            event.preventDefault();
            hoverOpened = false;
          }
        }, options);
        trigger.addEventListener('keydown', (event) => {
          if (desktop.matches && event.key === 'ArrowDown') {
            event.preventDefault();
            catalog.open = true;
            buttons[active].focus();
          }
        }, options);
        catalog.addEventListener('pointerenter', (event) => {
          if (desktop.matches && event.pointerType === 'mouse') {
            clearTimeout(hoverTimer);
            if (!catalog.open) {
              catalog.open = true;
              hoverOpened = true;
            }
          }
        }, options);
        catalog.addEventListener('pointerleave', (event) => {
          if (desktop.matches && event.pointerType === 'mouse') {
            hoverTimer = setTimeout(() => {
              if (!panel.contains(document.activeElement)) {
                catalog.open = false;
                hoverOpened = false;
              }
            }, 180);
          }
        }, options);
        close.addEventListener('click', () => closeDrawer(), options);
        back.addEventListener('click', () => {
          show(null);
          buttons[active].focus();
        }, options);
        drawer.addEventListener('cancel', (event) => {
          event.preventDefault();
          closeDrawer();
        }, options);
        menu.addEventListener('keydown', (event) => {
          if (event.key === 'Escape' && catalog.open) {
            event.preventDefault();
            catalog.open = false;
            hoverOpened = false;
            trigger.focus();
          }
        }, options);
        document.addEventListener('pointerdown', (event) => {
          if (!catalog.contains(event.target) && catalog.open) {
            catalog.open = false;
            hoverOpened = false;
          }
        }, options);
        menu.addEventListener('focusout', (event) => {
          if (event.relatedTarget && !menu.contains(event.relatedTarget) && catalog.open) {
            catalog.open = false;
            hoverOpened = false;
          }
        }, options);
        desktop.addEventListener('change', syncLayout, options);
        menu.tvMenuCleanup = () => {
          controller.abort();
          clearTimeout(hoverTimer);
          closeDrawer(false);
        };
        syncLayout();
      });
    },
    detach(context, settings, trigger) {
      if (trigger === 'unload') {
        const roots = context.matches?.(selector) ? [context] : context.querySelectorAll(selector);
        once.remove('tv-menu', roots).forEach((menu) => menu.tvMenuCleanup());
      }
    },
  };
})(Drupal, once);
