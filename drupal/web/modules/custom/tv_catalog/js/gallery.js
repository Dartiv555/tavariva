(function (Drupal, once) {
  let lightbox;
  function openLightbox(opener) {
    if (!lightbox) {
      lightbox = document.createElement('dialog');
      lightbox.className = 'tv-lightbox';
      lightbox.setAttribute('aria-label', Drupal.t('Galeria zdjęć produktu'));
      lightbox.innerHTML = '<div class="tv-lightbox__panel"><div class="tv-lightbox__toolbar"><span class="tv-lightbox__counter" aria-live="polite"></span><button type="button" class="tv-lightbox__close"></button></div><div class="tv-lightbox__stage"><button type="button" class="tv-lightbox__prev">‹</button><img class="tv-lightbox__image" alt=""><button type="button" class="tv-lightbox__next">›</button></div><p class="tv-lightbox__caption"></p><p class="tv-lightbox__status" role="status"></p></div>';
      document.body.append(lightbox);
      const image = lightbox.querySelector('img');
      const prev = lightbox.querySelector('.tv-lightbox__prev');
      const next = lightbox.querySelector('.tv-lightbox__next');
      const close = lightbox.querySelector('.tv-lightbox__close');
      close.textContent = Drupal.t('Zamknij') + ' ×';
      prev.setAttribute('aria-label', Drupal.t('Poprzednie zdjęcie'));
      next.setAttribute('aria-label', Drupal.t('Następne zdjęcie'));
      close.addEventListener('click', () => lightbox.close());
      prev.addEventListener('click', () => lightbox.showPhoto(lightbox.index - 1));
      next.addEventListener('click', () => lightbox.showPhoto(lightbox.index + 1));
      lightbox.addEventListener('click', event => { if (event.target === lightbox) lightbox.close(); });
      lightbox.addEventListener('keydown', event => {
        if (event.key === 'Tab') {
          const buttons = Array.from(lightbox.querySelectorAll('button')).filter(button => !button.hidden && !button.disabled);
          const first = buttons[0];
          const last = buttons[buttons.length - 1];
          if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
          else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
          event.preventDefault();
          lightbox.showPhoto(lightbox.index + (event.key === 'ArrowRight' ? 1 : -1));
        }
      });
      lightbox.addEventListener('close', () => {
        document.documentElement.classList.remove('tv-lightbox-open');
        image.removeAttribute('src');
        lightbox.photos = [];
      });
      image.addEventListener('load', () => { lightbox.querySelector('.tv-lightbox__status').textContent = ''; });
      image.addEventListener('error', () => { if (lightbox.open) lightbox.querySelector('.tv-lightbox__status').textContent = Drupal.t('Nie udało się wczytać zdjęcia. Spróbuj ponownie.'); });
      let touch;
      image.addEventListener('pointerdown', event => { if (event.pointerType === 'touch') touch = { x: event.clientX, y: event.clientY }; });
      image.addEventListener('pointercancel', () => { touch = null; });
      image.addEventListener('pointerup', event => {
        if (touch) {
          const dx = event.clientX - touch.x;
          if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(event.clientY - touch.y)) lightbox.showPhoto(lightbox.index + (dx < 0 ? 1 : -1));
          touch = null;
        }
      });
      lightbox.showPhoto = index => {
        const photos = lightbox.photos;
        lightbox.index = (index + photos.length) % photos.length;
        const photo = photos[lightbox.index];
        image.alt = photo.alt;
        image.src = photo.url;
        lightbox.querySelector('.tv-lightbox__counter').textContent = Drupal.t('Zdjęcie @current z @total', { '@current': lightbox.index + 1, '@total': photos.length });
        lightbox.querySelector('.tv-lightbox__caption').textContent = photo.alt;
        lightbox.querySelector('.tv-lightbox__status').textContent = Drupal.t('Wczytywanie zdjęcia…');
        prev.hidden = next.hidden = photos.length < 2;
      };
    }
    const root = opener.closest('.tv-product__visual') || opener.closest('[data-tv-gallery]');
    const photos = [];
    root.querySelectorAll('[data-tv-gallery-main], [data-tv-gallery-thumbnail]').forEach(link => {
      const url = new URL(link.dataset.tvGalleryOriginal || link.href, document.baseURI).href;
      if (!photos.some(photo => photo.url === url)) photos.push({ url, alt: link.dataset.tvGalleryAlt || link.dataset.tvImageAlt || '' });
    });
    if (!photos.some(photo => photo.url === opener.href)) photos.push({ url: opener.href, alt: opener.querySelector('img').alt });
    lightbox.photos = photos;
    lightbox.showPhoto(photos.findIndex(photo => photo.url === opener.href));
    lightbox.showModal();
    document.documentElement.classList.add('tv-lightbox-open');
  }
  Drupal.behaviors.tvProductGallery = {
    attach(context) {
      once('tv-gallery', '[data-tv-gallery]', context).forEach((gallery) => {
        if (!gallery.querySelector('[data-tv-gallery-main] img')) return;
        gallery.querySelector('[data-tv-gallery-main]').addEventListener('click', event => {
          if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !window.HTMLDialogElement) return;
          event.preventDefault();
          openLightbox(event.currentTarget);
        });
        gallery.querySelectorAll('[data-tv-gallery-thumbnail]').forEach((thumbnail) => {
          thumbnail.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const visual = gallery.closest('.tv-product__visual');
            const main = visual?.querySelector('.field--name-field-variant-image [data-tv-gallery-main]') || gallery.querySelector('[data-tv-gallery-main]');
            const image = main.querySelector('img');
            image.src = thumbnail.dataset.tvImageSrc;
            image.removeAttribute('srcset');
            image.alt = thumbnail.dataset.tvImageAlt;
            main.href = thumbnail.href;
            (visual || gallery).querySelectorAll('[data-tv-gallery-thumbnail]').forEach((item) => item.removeAttribute('aria-current'));
            thumbnail.setAttribute('aria-current', 'true');
          });
        });
      });
    },
  };
})(Drupal, once);
