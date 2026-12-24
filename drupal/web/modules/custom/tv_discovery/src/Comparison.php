<?php

namespace Drupal\tv_discovery;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\tv_merchandising\Products;
use Drupal\tv_catalog\ProductFacts;

/** Compare only public, available products using recorded catalogue facts. */
final class Comparison {
  public static function build($node): array {
    $cache = (new CacheableMetadata())->addCacheableDependency($node)->addCacheContexts(['user.permissions', 'languages:language_interface', 'url.site'])->addCacheTags(['commerce_product_list', 'commerce_product_variation_list'])->setCacheMaxAge(900);
    $products = $facts = $labels = [];
    if ($node->get('field_article_products')->access('view')) foreach ($node->get('field_article_products')->referencedEntities() as $product) {
      if (!$data = Products::data($product, $cache, FALSE)) continue;
      $products[] = $data;
      $rows = ProductFacts::allRows($product);
      if (\Drupal::moduleHandler()->moduleExists('tv_catalog_facets')) {
        $v = \Drupal\commerce_product\Entity\ProductVariation::load($data['variation_id']);
        foreach (\Drupal\tv_catalog_facets\VariantData::facts($product, $v) as $row) $rows[] = $row;
      }
      $values = [];
      foreach ($rows as $row) {
        $key = mb_strtolower(trim($row['label']));
        $labels[$key] = $row['label'];
        $values[$key] = trim($row['value'] . ' ' . ($row['unit'] ?? ''));
      }
      $facts[] = $values;
    }
    if (!$products) { $build = []; $cache->applyTo($build); return $build; }
    if ($node->get('field_article_kind')->value !== 'comparison') {
      $build = ['#theme' => 'tv_discovery_page', '#nested' => TRUE, '#heading' => t('Produkty z poradnika'), '#cards' => array_map(static fn($data) => ['type' => 'product', 'data' => $data], $products)];
    }
    else {
      $rows = [];
      foreach (array_slice($labels, 0, 40, TRUE) as $key => $label) $rows[] = ['label' => $label, 'values' => array_map(static fn($values) => $values[$key] ?? t('Brak danych'), $facts)];
      $build = ['#theme' => 'tv_product_comparison', '#products' => $products, '#rows' => $rows];
    }
    $cache->applyTo($build);
    return $build;
  }
}
