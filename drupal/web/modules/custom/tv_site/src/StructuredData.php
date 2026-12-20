<?php

namespace Drupal\tv_site;

use Drupal\commerce_product\Entity\ProductInterface;
use Drupal\Core\Cache\CacheableMetadata;

final class StructuredData {
  public static function photos(ProductInterface $product, ?CacheableMetadata $cache = NULL): array {
    $photos = [];
    if (!$product->get('field_product_images')->access('view')) { return []; }
    foreach ($product->get('field_product_images')->referencedEntities() as $media) {
      $access = $media->access('view', NULL, TRUE);
      $cache?->addCacheableDependency($media)->addCacheableDependency($access);
      if (!$access->isAllowed() || $media->getSource()->getPluginId() !== 'image') { continue; }
      $source = $media->getSource()->getConfiguration()['source_field'];
      $file = $media->get($source)->entity;
      if (!$file || !str_starts_with($file->getFileUri(), 'public://')) { continue; }
      $cache?->addCacheableDependency($file);
      $photos[] = SitePolicy::absolute($file->createFileUrl());
    }
    return $photos;
  }

  public static function product(ProductInterface $product, CacheableMetadata $cache): array {
    $canonical = SitePolicy::canonical();
    $data = ['@type' => 'Product', '@id' => $canonical . '#product', 'url' => $canonical, 'name' => $product->label()];
    $description = SitePolicy::summary($product->get('field_short_description')->value ?: $product->get('body')->value ?: '');
    if ($description !== '') { $data['description'] = $description; }
    if ($photos = self::photos($product, $cache)) { $data['image'] = $photos; }
    if ($brand = $product->get('field_brand')->entity) {
      $cache->addCacheableDependency($brand);
      $data['brand'] = ['@type' => 'Brand', 'name' => $brand->label()];
    }
    $facts = \Drupal\tv_catalog\ProductFacts::allRows($product);
    if ($facts) {
      $data['additionalProperty'] = array_map(static function(array $row): array {
        $property = ['@type' => 'PropertyValue', 'name' => $row['label'], 'value' => $row['value']];
        if ($row['unit'] !== '') { $property['unitText'] = $row['unit']; }
        return $property;
      }, $facts);
    }
    $variants = [];
    $variesBy = [];
    foreach (\Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadEnabled($product) as $variation) {
      $access = $variation->access('view', NULL, TRUE);
      $cache->addCacheableDependency($variation)->addCacheableDependency($access);
      if (!$access->isAllowed()) { continue; }
      $variantUrl = SitePolicy::absolute($product->toUrl()->toString()) . '?v=' . $variation->id();
      $variant = $data;
      $variant['@id'] = $canonical . '#variant-' . $variation->id();
      $variant['url'] = $variantUrl;
      $variant['sku'] = $variation->getSku();
      if (\Drupal::moduleHandler()->moduleExists('tv_catalog_facets')) {
        $effective = [];
        foreach ($facts as $row) $effective[\Drupal\tv_catalog_facets\VariantData::normalize($row['label'])] = $row;
        foreach (\Drupal\tv_catalog_facets\VariantData::facts($product, $variation) as $key => $row) $effective[$key] = $row;
        $variant['additionalProperty'] = array_values(array_map(static function(array $row): array {
          $property = ['@type' => 'PropertyValue', 'name' => $row['label'], 'value' => $row['value']];
          if (($row['unit'] ?? '') !== '') $property['unitText'] = $row['unit'];
          return $property;
        }, $effective));
      }
      $labels = [];
      foreach ($variation->getAttributeValues() as $value) {
        $cache->addCacheableDependency($value);
        $attribute = \Drupal\commerce_product\Entity\ProductAttribute::load($value->bundle());
        $cache->addCacheableDependency($attribute);
        $labels[] = $value->label();
        $property = $attribute?->getThirdPartySetting('tv_catalog', 'schema_property');
        if (in_array($property, ['color', 'size', 'material', 'pattern'], TRUE)) {
          $variant[$property] = $value->label();
          $variesBy[] = 'https://schema.org/' . $property;
        }
        else { $variant['additionalProperty'][] = ['@type' => 'PropertyValue', 'name' => $attribute?->label() ?? 'Wariant', 'value' => $value->label()]; }
      }
      $variant['name'] = $product->label() . ($labels ? ' — ' . implode(' / ', $labels) : '');
      if ($variation->get('field_ean')->access('view') && !$variation->get('field_ean')->isEmpty()) {
        $gtin = $variation->get('field_ean')->value;
        if (in_array(strlen($gtin), [8, 12, 13, 14], TRUE)) { $variant['gtin' . strlen($gtin)] = $gtin; }
      }
      if ($variation->get('field_mpn')->access('view') && ($mpn = $variation->get('field_mpn')->value)) { $variant['mpn'] = $mpn; }
      if ($price = $variation->getPrice()) {
        $variant['offers'] = ['@type' => 'Offer', 'url' => $variantUrl, 'price' => $price->getNumber(), 'priceCurrency' => $price->getCurrencyCode()];
        if ($variation->get('field_stock_quantity')->access('view') && !$variation->get('field_stock_quantity')->isEmpty()) {
          $variant['offers']['availability'] = (int) $variation->get('field_stock_quantity')->value > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
        }
      }
      if ($variation->get('field_variant_image')->access('view') && ($media = $variation->get('field_variant_image')->entity)) {
        $access = $media->access('view', NULL, TRUE);
        $cache->addCacheableDependency($media)->addCacheableDependency($access);
        if ($access->isAllowed() && $media->getSource()->getPluginId() === 'image') {
          $field = $media->getSource()->getConfiguration()['source_field'];
          $file = $media->get($field)->entity;
          if ($file) { $cache->addCacheableDependency($file); }
          if ($file && str_starts_with($file->getFileUri(), 'public://')) { $variant['image'] = [SitePolicy::absolute($file->createFileUrl())]; }
        }
      }
      $variants[] = $variant;
    }
    $graph = [];
    if (count($variants) > 1) {
      $group = $data;
      $group['@type'] = 'ProductGroup';
      $group['@id'] = $canonical . '#product';
      $group['productGroupID'] = 'tavariva-' . $product->uuid();
      if ($variesBy) { $group['variesBy'] = array_values(array_unique($variesBy)); }
      $group['hasVariant'] = array_map(static fn(array $variant): array => ['@id' => $variant['@id']], $variants);
      foreach ($variants as &$variant) { $variant['isVariantOf'] = ['@id' => $group['@id']]; }
      unset($variant);
      $graph[] = $group;
    }
    $graph = array_merge($graph, $variants ?: [$data]);
    $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Tavariva', 'item' => SitePolicy::origin() . '/']];
    foreach ($product->get('field_categories')->referencedEntities() as $term) {
      $cache->addCacheableDependency($term);
      $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $term->label(), 'item' => SitePolicy::absolute($term->toUrl()->toString())];
    }
    $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $product->label(), 'item' => $canonical];
    $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];
    return ['@context' => 'https://schema.org', '@graph' => $graph];
  }
}
