<?php
namespace Drupal\tv_catalog_facets;

use Drupal\commerce_product\Entity\ProductVariation;

final class ProductView {
  public static function prepare(array &$variables, $product): void {
    $matched = $variables['elements']['#tv_matching_variation'] ?? NULL;
    $variation = $matched ? ProductVariation::load($matched) : \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadFromContext($product);
    if (!$variation || !$variation->access('view') || (string) $variation->getProductId() !== (string) $product->id()) return;
    $rows = [];
    foreach ($variables['tv_spec_rows'] as $row) $rows[VariantData::normalize($row['label'])] = $row;
    $facts = VariantData::facts($product, $variation);
    foreach ($facts as $name => $row) $rows[$name] = $row;
    $variables['tv_spec_rows'] = array_values($rows);
    $variables['tv_key_facts'] = array_slice(array_values($facts), 0, 3);
    if ($matched) {
      $variables['product_url'] = $product->toUrl('canonical', ['query' => ['v' => $variation->id()]])->toString();
      $labels = array_map(static fn($value) => $value->label(), $variation->getAttributeValues());
      $variables['tv_matching_label'] = implode(' · ', $labels);
      if (!$variation->get('field_variant_image')->isEmpty()) $variables['tv_matching_image'] = $variation->get('field_variant_image')->view(['type' => 'tv_gallery', 'label' => 'hidden', 'settings' => ['card' => TRUE]]);
    }
  }
}
