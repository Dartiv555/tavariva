(function (Drupal, once, $) {
  Drupal.behaviors.tvProductEditor = {
    attach(context) {
      once('tv-product-editor', '[data-tv-product-editor]', context).forEach(form => {
        const reveal = field => {
          const parents = [];
          for (let parent = field.parentElement; parent && parent !== form; parent = parent.parentElement) if (parent.matches('details')) parents.unshift(parent);
          parents.forEach(details => {
            const tab = $(details).data('verticalTab');
            if (tab) tab.focus(); else details.open = true;
          });
        };
        form.addEventListener('invalid', event => reveal(event.target), true);
        form.querySelectorAll('.error, [aria-invalid="true"]').forEach(reveal);
        form.addEventListener('keydown', event => {
          const link = event.target.closest('.vertical-tabs__menu a');
          if (!link || !['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
          const links = Array.from(link.closest('.vertical-tabs__menu').querySelectorAll('a'));
          let index = links.indexOf(link);
          index = event.key === 'Home' ? 0 : event.key === 'End' ? links.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + links.length) % links.length;
          event.preventDefault(); links[index].click(); links[index].focus(); links[index].scrollIntoView({block: 'nearest', inline: 'nearest'});
        });
      });
    },
  };
})(Drupal, once, jQuery);
