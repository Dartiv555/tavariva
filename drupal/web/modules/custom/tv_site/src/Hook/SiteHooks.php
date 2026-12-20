<?php

namespace Drupal\tv_site\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\tv_site\SitePolicy;

final class SiteHooks {
  #[Hook('entity_view')]
  public function entityView(array &$build, EntityInterface $entity, EntityViewDisplayInterface $display, $view_mode): void {
    if ($entity->getEntityTypeId() === 'taxonomy_term' && $entity->bundle() === 'tv_categories' && \Drupal::routeMatch()->getRouteName() === 'entity.taxonomy_term.canonical') {
      $build['tv_products'] = ['#type' => 'view', '#name' => 'tavariva_catalog', '#display_id' => 'category', '#arguments' => [$entity->id()], '#weight' => 10];
    }
  }

  #[Hook('metatags_alter')]
  public function metatagsAlter(array &$tags, array &$context): void {
    $entity = $context['entity'] ?? NULL;
    $manual = $entity instanceof \Drupal\Core\Entity\ContentEntityInterface ? \Drupal::service('metatag.manager')->tagsFromEntity($entity) : [];
    $tags['canonical_url'] = SitePolicy::canonical();
    $tags['og_url'] = $tags['canonical_url'];
    $tags['og_site_name'] = 'Tavariva';
    $tags['twitter_cards_type'] = 'summary_large_image';
    if ($entity instanceof \Drupal\commerce_product\Entity\ProductInterface) {
      if (empty($manual['title'])) { $tags['title'] = $entity->label() . ' | Tavariva'; }
      if (empty($manual['description'])) {
        $text = $entity->get('field_short_description')->value ?: $entity->get('body')->value;
        $tags['description'] = SitePolicy::summary($text ?? '');
      }
      $tags['og_type'] = 'product';
      $tags['og_title'] = $tags['title'];
      $tags['og_description'] = $tags['description'] ?? '';
      $photos = \Drupal\tv_site\StructuredData::photos($entity);
      if ($photos) { $tags['og_image'] = $tags['twitter_cards_image'] = $photos[0]; }
    }
    elseif ($entity instanceof \Drupal\taxonomy\TermInterface && $entity->bundle() === 'tv_categories') {
      if (empty($manual['title'])) { $tags['title'] = $entity->label() . ' — produkty | Tavariva'; }
      if (empty($manual['description'])) { $tags['description'] = SitePolicy::summary($entity->getDescription() ?: $entity->label() . ' w sklepie Tavariva. Sprawdź produkty, dostępne warianty i ceny.'); }
    }
    if (!SitePolicy::indexable() || SitePolicy::privateRoute()) { $tags['robots'] = 'noindex, nofollow'; }
    elseif (SitePolicy::filtered()) { $tags['robots'] = 'noindex, follow'; }
    else { $tags['robots'] = 'index, follow, max-image-preview:large'; }
  }

  #[Hook('page_attachments_alter')]
  public function pageAttachments(array &$attachments): void {
    $metadata = CacheableMetadata::createFromRenderArray($attachments);
    $metadata->addCacheTags(['config:tv_site.settings'])->addCacheContexts(['url.site', 'url.path', 'url.query_args:page', 'url.query_args:v', 'url.query_args:search', 'url.query_args:category', 'url.query_args:sort_by', 'url.query_args:sort_order']);
    $product = \Drupal::routeMatch()->getParameter('commerce_product');
    if ($product instanceof \Drupal\commerce_product\Entity\ProductInterface && \Drupal::routeMatch()->getRouteName() === 'entity.commerce_product.canonical') {
      $metadata->addCacheableDependency($product);
      $data = \Drupal\tv_site\StructuredData::product($product, $metadata);
      $attachments['#attached']['html_head'][] = [[
        '#tag' => 'script', '#attributes' => ['type' => 'application/ld+json'],
        '#value' => \Drupal\Core\Render\Markup::create(\Drupal\Component\Serialization\Json::encode($data)),
      ], 'tv_site_product_schema'];
    }
    $metadata->applyTo($attachments);
  }
}
