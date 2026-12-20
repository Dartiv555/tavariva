<?php
namespace Drupal\tv_catalog_facets\Plugin\search_api\processor;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\search_api\Attribute\SearchApiProcessor;
use Drupal\search_api\Datasource\DatasourceInterface;
use Drupal\search_api\Item\ItemInterface;
use Drupal\search_api\Processor\ProcessorPluginBase;
use Drupal\search_api\Processor\ProcessorProperty;
use Drupal\tv_catalog_facets\VariantData;

#[SearchApiProcessor(id: 'tv_variant_values', label: new TranslatableMarkup('Publiczne dane wariantów Tavariva'), stages: ['alter_items' => 0, 'add_properties' => 0], locked: true)]
final class VariantValues extends ProcessorPluginBase {
  public static function supportsIndex(\Drupal\search_api\IndexInterface $index) { return in_array($index->id(), ['tv_faceted_products', 'tv_variant_filters'], TRUE); }
  public function getPropertyDefinitions(?DatasourceInterface $datasource = NULL) {
    if ($datasource) { return []; }
    $definitions = [];
    $keys = array_merge(['title', 'summary', 'model', 'brand', 'category_name', 'sku', 'ean', 'mpn', 'category', 'status', 'parent_key', 'variation_id'], array_keys(VariantData::definitions()));
    foreach ($keys as $key) {
      $definitions['tv_' . $key] = new ProcessorProperty(['label' => $key, 'type' => in_array($key, ['category', 'variation_id']) ? 'integer' : ($key === 'status' ? 'boolean' : 'string'), 'is_list' => !in_array($key, ['parent_key', 'variation_id', 'status']), 'processor_id' => $this->getPluginId()]);
    }
    return $definitions;
  }
  public function alterIndexedItems(array &$items) {
    foreach ($items as $id => $item) { if (!VariantData::values($item->getOriginalObject()->getValue())) unset($items[$id]); }
  }
  public function addFieldValues(ItemInterface $item) {
    $values = VariantData::values($item->getOriginalObject()->getValue());
    foreach ($item->getFields() as $field) {
      $path = $field->getPropertyPath();
      if (str_starts_with($path, 'tv_')) { foreach ($values[substr($path, 3)] ?? [] as $value) $field->addValue($value); }
    }
  }
}
