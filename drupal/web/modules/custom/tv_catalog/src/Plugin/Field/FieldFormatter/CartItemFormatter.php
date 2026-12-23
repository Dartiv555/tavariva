<?php

namespace Drupal\tv_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\Plugin\Field\FieldFormatter\EntityReferenceFormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\image\Entity\ImageStyle;

#[FieldFormatter(id: 'tv_cart_item', label: new TranslatableMarkup('Produkt w koszyku Tavariva'), field_types: ['entity_reference'])]
final class CartItemFormatter extends EntityReferenceFormatterBase {
  public static function isApplicable(FieldDefinitionInterface $definition): bool {
    return $definition->getSetting('target_type') === 'commerce_product_variation';
  }

  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];
    foreach ($this->getEntitiesToView($items, $langcode) as $delta => $variation) {
      if (!$variation instanceof ProductVariationInterface || !$product = $variation->getProduct()) continue;
      $cache = (new CacheableMetadata())->addCacheableDependency($variation)->addCacheableDependency($product);
      $media = $variation->hasField('field_variant_image') && $variation->get('field_variant_image')->access('view') ? $variation->get('field_variant_image')->entity : NULL;
      if (!$media && $product->hasField('field_product_images') && $product->get('field_product_images')->access('view')) $media = $product->get('field_product_images')->entity;
      $image = [];
      if ($media) {
        $access = $media->access('view', NULL, TRUE);
        $cache->addCacheableDependency($media)->addCacheableDependency($access);
        if ($media->isPublished() && $access->isAllowed() && $media->getSource()->getPluginId() === 'image') {
          $field = $media->getSource()->getConfiguration()['source_field'];
          $item = $media->get($field)->first();
          $file = $item?->entity;
          $style = ImageStyle::load('tv_product_thumb');
          if ($file && $style && str_starts_with($file->getFileUri(), 'public://')) {
            $cache->addCacheableDependency($file)->addCacheableDependency($style);
            $image = ['#theme' => 'image_style', '#style_name' => 'tv_product_thumb', '#uri' => $file->getFileUri(), '#alt' => '', '#width' => $item->width, '#height' => $item->height, '#attributes' => ['loading' => 'lazy', 'decoding' => 'async']];
          }
        }
      }
      $attributes = [];
      foreach ($variation->getAttributeValues() as $value) {
        $cache->addCacheableDependency($value);
        $attributes[] = $value->label();
      }
      $elements[$delta] = ['#theme' => 'tv_cart_item', '#title' => $product->label(), '#url' => $product->toUrl()->setOption('query', ['v' => $variation->id()]), '#sku' => $variation->getSku(), '#variant' => implode(' · ', $attributes), '#image' => $image, '#attached' => ['library' => ['tavariva_them/cart']]];
      $cache->applyTo($elements[$delta]);
    }
    return $elements;
  }
}
