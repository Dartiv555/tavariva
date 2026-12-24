<?php

namespace Drupal\tv_merchandising;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\commerce_product\Entity\Product;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\tv_inventory\Stock;

/** Public merchandising data only. Purchase costs never enter this class. */
final class Products {

  public static function load(string $uuid): ?Product {
    if (!$uuid) return NULL;
    $items = \Drupal::entityTypeManager()->getStorage('commerce_product')->loadByProperties(['uuid' => $uuid]);
    return $items ? reset($items) : NULL;
  }

  public static function media(int $id, CacheableMetadata $cache): ?array {
    $media = Media::load($id);
    if (!$media) { $cache->addCacheTags(['media_list']); return NULL; }
    $cache->addCacheableDependency($media);
    $access = $media->access('view', new AnonymousUserSession(), TRUE);
    $cache->addCacheableDependency($access);
    if (!$media->isPublished() || !$access->isAllowed() || $media->getSource()->getPluginId() !== 'image') return NULL;
    $field = $media->getSource()->getSourceFieldDefinition(MediaType::load($media->bundle()))->getName();
    $file = $media->get($field)->entity;
    if (!$file || !str_starts_with($file->getFileUri(), 'public://') || !is_file($file->getFileUri())) return NULL;
    $cache->addCacheableDependency($file);
    $style = ImageStyle::load('tv_promotion');
    if ($style) $cache->addCacheableDependency($style);
    return ['id' => $id, 'url' => $style ? $style->buildUrl($file->getFileUri()) : \Drupal::service('file_url_generator')->generateString($file->getFileUri())];
  }

  public static function data(?Product $product, CacheableMetadata $cache, bool $requireStock = TRUE): ?array {
    if (!$product) { $cache->addCacheTags(['commerce_product_list']); return NULL; }
    $cache->addCacheableDependency($product);
    $access = $product->access('view', new AnonymousUserSession(), TRUE);
    $cache->addCacheableDependency($access);
    if (!$product->isPublished() || !$access->isAllowed()) return NULL;
    $variants = $product->getVariations();
    $default = $product->getDefaultVariation();
    // Keep default first without relying on entity object property names.
    $variants = $default ? array_merge([$default], $product->getVariations()) : $variants;
    foreach ($variants as $variant) {
      $cache->addCacheableDependency($variant);
      $view = $variant->access('view', new AnonymousUserSession(), TRUE);
      $cache->addCacheableDependency($view);
      if (!$variant->isPublished() || !$view->isAllowed() || !$variant->getPrice()) continue;
      $stock = Stock::level($variant);
      if ($requireStock && $stock < 1) continue;
      $mids = [];
      if ($variant->hasField('field_variant_image')) foreach ($variant->get('field_variant_image') as $item) $mids[] = (int) $item->target_id;
      if ($product->hasField('field_product_images')) foreach ($product->get('field_product_images') as $item) $mids[] = (int) $item->target_id;
      $image = NULL;
      foreach (array_unique($mids) as $mid) if ($image = self::media($mid, $cache)) break;
      if (!$image) continue;
      $description = $product->hasField('field_short_description') ? (string) $product->get('field_short_description')->value : '';
      $description = mb_substr(trim(html_entity_decode(strip_tags($description), ENT_QUOTES, 'UTF-8')), 0, 170);
      return ['id' => (int) $product->id(), 'variation_id' => (int) $variant->id(), 'available' => $stock > 0, 'uuid' => $product->uuid(), 'title' => $product->label(), 'description' => $description, 'image' => $image['url'], 'media_id' => $image['id'], 'url' => $product->toUrl()->setOption('query', ['v' => $variant->id()])->toString(), 'price' => \Drupal::service('commerce_price.currency_formatter')->format($variant->getPrice()->getNumber(), $variant->getPrice()->getCurrencyCode())];
    }
    return NULL;
  }

  /** Bounded candidate pool and 15-minute cached selection, no full catalog scan. */
  public static function automatic(int $category, CacheableMetadata $cache): ?array {
    $tags = ['commerce_product_list', 'commerce_product_variation_list', 'media_list', 'commerce_order_list'];
    $cache->addCacheTags($tags)->setCacheMaxAge(900);
    $cid = 'tv_merchandising:auto:' . $category . ':' . \Drupal::languageManager()->getCurrentLanguage()->getId();
    if ($hit = \Drupal::cache()->get($cid)) {
      $cache->addCacheTags($hit->tags);
      return self::data($hit->data ? Product::load($hit->data) : NULL, $cache);
    }
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product');
    $ids = [];
    foreach (['ASC', 'DESC'] as $direction) {
      $query = $storage->getQuery()->accessCheck(FALSE)->condition('status', 1)->sort('product_id', $direction)->range(0, 50);
      if ($category) $query->condition('field_categories.target_id', $category);
      $ids += $query->execute();
    }
    $best = NULL; $score = -1;
    foreach ($storage->loadMultiple($ids) as $product) {
      if (!$data = self::data($product, $cache)) continue;
      // Transparent editorial heuristic: a complete description and gallery.
      // No claims about probability or bestseller status without sales evidence.
      $value = ($data['description'] !== '' ? 20 : 0) + min(5, $product->get('field_product_images')->count());
      if ($value > $score) { $score = $value; $best = $data; }
    }
    \Drupal::cache()->set($cid, $best['id'] ?? 0, time() + 900, $cache->getCacheTags());
    return $best;
  }

  public static function menu($link): array {
    $config = \Drupal::config('tv_merchandising.menu');
    $cache = (new CacheableMetadata())->addCacheableDependency($config)->addCacheContexts(['languages:language_interface', 'url.site']);
    $row = $config->get('departments.' . str_replace(':', '__', $link->getPluginId())) ?? [];
    $mode = $row['mode'] ?? 'auto';
    if ($mode === 'original') return ['original' => TRUE, 'build' => [], 'cache' => $cache];
    $data = NULL;
    if ($mode === 'manual') $data = self::data(self::load($row['product_uuid'] ?? ''), $cache);
    elseif ($mode === 'auto') {
      $url = $link->getUrlObject();
      $category = $url->isRouted() ? (int) ($url->getRouteParameters()['arg_0'] ?? $url->getRouteParameters()['taxonomy_term'] ?? 0) : 0;
      // Root menu may use an alias rather than a routed URL.
      if (!$category && !$url->isRouted()) {
        $path = \Drupal::service('path_alias.manager')->getPathByAlias($url->toString());
        if (preg_match('~/kategoria/(\d+)$~', $path, $match)) $category = (int) $match[1];
      }
      // Resolve by the department term name if its menu route is generic.
      if (!$category) {
        $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'tv_categories', 'name' => $link->getTitle()]);
        if ($terms) { $term = reset($terms); $category = (int) $term->id(); $cache->addCacheableDependency($term); }
      }
      if ($category) $data = self::automatic($category, $cache);
    }
    $build = $data ? ['#theme' => 'tv_product_promotion', '#product' => $data, '#heading' => $row['heading'] ?? 'Polecamy w tym dziale'] : [];
    $cache->applyTo($build);
    return ['original' => FALSE, 'build' => $build, 'cache' => $cache];
  }
}
