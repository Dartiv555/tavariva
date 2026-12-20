<?php
namespace Drupal\tv_catalog_facets;

use Drupal\commerce_product\Entity\ProductInterface;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\tv_catalog\ProductFacts;

/** Public, effective technical values of one concrete variant. */
final class VariantData {
  public static function normalize(string $label): string { return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $label))); }
  public static function key(string $label): string { return 'spec_' . hash('xxh64', self::normalize($label)); }
  public static function definitions(): array {
    $fields = ['facet_brand' => ['label' => 'Marka', 'source' => 'brand'], 'facet_stock' => ['label' => 'Dostępność', 'source' => 'stock'], 'facet_delivery' => ['label' => 'Czas wysyłki', 'source' => 'delivery']];
    $attributeNames = [];
    $selected = \Drupal::config('tv_catalog_facets.settings')->get('attributes');
    foreach (\Drupal\commerce_product\Entity\ProductAttribute::loadMultiple() as $attribute) {
      if (is_array($selected) && !in_array($attribute->id(), $selected, TRUE)) continue;
      $property = $attribute->getThirdPartySetting('tv_catalog', 'schema_property', '');
      $property = is_string($property) ? $property : '';
      $label = ['color' => 'Kolor', 'size' => 'Rozmiar', 'material' => 'Materiał', 'pattern' => 'Wzór'][$property] ?? $attribute->label();
      $fields['attr_' . $attribute->id()] = ['label' => $label, 'source' => 'attribute', 'name' => $attribute->id()];
      $attributeNames[self::normalize($label)] = TRUE;
    }
    foreach (\Drupal::config('tv_catalog_facets.settings')->get('parameters') ?? [] as $label) { if (!isset($attributeNames[self::normalize($label)])) $fields[self::key($label)] = ['label' => $label, 'source' => 'spec', 'name' => self::normalize($label)]; }
    return $fields;
  }
  public static function facts(ProductInterface $product, ?ProductVariationInterface $variation = NULL): array {
    $anonymous = new AnonymousUserSession();
    $rows = [];
    if ($product->get('field_product_facts')->access('view', $anonymous) && $product->get('field_specifications')->access('view', $anonymous)) {
      foreach (ProductFacts::rows($product) as $row) { $rows[self::normalize($row['label'])] = $row; }
    }
    if ($variation?->hasField('field_variant_facts') && $variation->get('field_variant_facts')->access('view', $anonymous)) {
      foreach ($variation->get('field_variant_facts')->getValue() as $row) { $rows[self::normalize($row['label'])] = $row + ['unit' => '']; }
    }
    return $rows;
  }
  public static function publicVariants(ProductInterface $product): array {
    if (!$product->isPublished()) { return []; }
    $anonymous = new AnonymousUserSession();
    return array_filter($product->getVariations(), static fn($variant) => $variant->isPublished() && $variant->access('view', $anonymous));
  }
  public static function values($entity): array {
    $variation = $entity instanceof ProductVariationInterface ? $entity : NULL;
    $product = $variation ? $variation->getProduct() : $entity;
    if (!$product instanceof ProductInterface || !$product->isPublished()) { return []; }
    $anonymous = new AnonymousUserSession();
    $variants = $variation ? ($variation->isPublished() && $variation->access('view', $anonymous) ? [$variation] : []) : self::publicVariants($product);
    if (!$variants) { return []; }
    $read = static function($entity, string $field) use ($anonymous): array {
      if (!$entity->hasField($field) || !$entity->get($field)->access('view', $anonymous)) { return []; }
      return $entity->get($field)->getValue();
    };
    $values = ['parent_key' => ['entity:commerce_product/' . $product->id() . ':' . $product->language()->getId()], 'status' => [1], 'title' => [$product->label()], 'variation_id' => $variation ? [$variation->id()] : []];
    foreach (['summary' => 'field_short_description', 'model' => 'field_model'] as $name => $field) { $values[$name] = array_column($read($product, $field), 'value'); }
    $values['brand'] = $values['facet_brand'] = [];
    if ($read($product, 'field_brand') && ($brand = $product->get('field_brand')->entity) && $brand->access('view', $anonymous)) { $values['brand'][] = $values['facet_brand'][] = $brand->label(); }
    $values['category'] = $values['category_name'] = [];
    foreach ($read($product, 'field_categories') as $reference) {
      $term = \Drupal\taxonomy\Entity\Term::load($reference['target_id']);
      if ($term && $term->access('view', $anonymous)) { $values['category'][] = $term->id(); $values['category_name'][] = $term->label(); }
    }
    $definitions = self::definitions();
    foreach ($variants as $variant) {
      foreach (['sku' => 'sku', 'ean' => 'field_ean', 'mpn' => 'field_mpn'] as $name => $field) { foreach ($read($variant, $field) as $value) { if (isset($value['value'])) $values[$name][] = $value['value']; } }
      $facts = self::facts($product, $variant);
      foreach ($definitions as $key => $definition) {
        switch ($definition['source']) {
          case 'stock':
            if ($stock = $read($variant, 'field_stock_quantity')) { $values[$key][] = (float) $stock[0]['value'] > 0 ? 'Dostępny' : 'Brak w magazynie'; }
            break;
          case 'delivery':
            if ($days = $read($variant, 'field_delivery_days')) { $values[$key][] = 'Do ' . (int) $days[0]['value'] . ' dni roboczych'; }
            break;
          case 'attribute':
            $field = 'attribute_' . $definition['name'];
            if ($read($variant, $field)) { foreach ($variant->get($field)->referencedEntities() as $value) { if ($value->access('view', $anonymous)) $values[$key][] = $value->label(); } }
            elseif (isset($facts[self::normalize($definition['label'])])) { $row = $facts[self::normalize($definition['label'])]; $values[$key][] = trim($row['value'] . ' ' . ($row['unit'] ?? '')); }
            break;
          case 'spec':
            if (isset($facts[$definition['name']])) { $row = $facts[$definition['name']]; $values[$key][] = trim(preg_replace('/\s+/u', ' ', $row['value'] . ' ' . ($row['unit'] ?? ''))); }
            break;
        }
      }
    }
    foreach ($values as &$items) { $items = array_values(array_unique(array_filter($items, static fn($item) => $item !== '' && $item !== NULL))); }
    return $values;
  }
}
