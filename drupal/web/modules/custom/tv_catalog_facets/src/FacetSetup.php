<?php
namespace Drupal\tv_catalog_facets;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\search_api\Entity\Index;
use Drupal\search_api\Entity\Server;
use Drupal\views\Entity\View;

final class FacetSetup {
  public static function install(): void {
    $storage = FieldStorageConfig::loadByName('commerce_product_variation', 'field_variant_facts');
    if (!$storage) { $storage = FieldStorageConfig::create(['entity_type' => 'commerce_product_variation', 'field_name' => 'field_variant_facts', 'type' => 'tv_product_fact', 'cardinality' => -1]); $storage->save(); }
    if (!FieldConfig::loadByName('commerce_product_variation', 'default', 'field_variant_facts')) {
      FieldConfig::create(['field_storage' => $storage, 'bundle' => 'default', 'label' => 'Parametry techniczne wariantu', 'description' => 'Podaj różnice względem produktu. Parametr o tej samej nazwie zastępuje wspólną wartość; pozostałe są dziedziczone. Wartość i jednostka pojawią się w filtrach po aktualizacji indeksu.'])->save();
    }
    $repository = \Drupal::service('entity_display.repository');
    $repository->getFormDisplay('commerce_product_variation', 'default', 'default')->setComponent('field_variant_facts', ['type' => 'tv_product_fact', 'weight' => 12])->save();
    $repository->getViewDisplay('commerce_product_variation', 'default', 'default')->removeComponent('field_variant_facts')->save();
    $config = \Drupal::configFactory()->getEditable('tv_catalog_facets.settings');
    if ($config->isNew()) { $config->set('parameters', array_slice(self::discoverParameters(), 0, 20))->save(); }
    self::indexes();
    self::view();
  }
  public static function discoverParameters(): array {
    $labels = [];
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product');
    $offset = 0;
    do {
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', 'default')->condition('status', 1)->sort('product_id')->range($offset, 100)->execute();
      foreach ($storage->loadMultiple($ids) as $product) {
        foreach (VariantData::publicVariants($product) as $variation) {
          foreach (VariantData::facts($product, $variation) as $name => $row) { $labels[$name] = $row['label']; }
        }
      }
      $offset += 100;
    } while (count($ids) === 100);
    natcasesort($labels);
    return array_values($labels);
  }
  public static function indexes(): void {
    if (!Server::load('tv_faceted_database')) Server::create(['id' => 'tv_faceted_database', 'name' => 'Tavariva — filtrowanie wariantów', 'status' => TRUE, 'backend' => 'tv_variant_database', 'backend_config' => ['database' => 'default:default', 'min_chars' => 2, 'matching' => 'partial', 'phrase' => 'bigram']])->save();
    $definitions = VariantData::definitions();
    foreach (['tv_variant_filters' => 'commerce_product_variation', 'tv_faceted_products' => 'commerce_product'] as $id => $entityType) {
      $fields = [];
      foreach (['title', 'summary', 'model', 'brand', 'category_name', 'sku', 'ean', 'mpn'] as $key) $fields[$key] = ['label' => $key, 'type' => 'text', 'property_path' => 'tv_' . $key, 'datasource_id' => NULL, 'boost' => in_array($key, ['sku', 'ean']) ? 8 : 1];
      $textFields = array_keys($fields);
      foreach (['category' => 'integer', 'status' => 'boolean', 'parent_key' => 'string', 'variation_id' => 'integer'] as $key => $type) $fields[$key] = ['label' => $key, 'type' => $type, 'property_path' => 'tv_' . $key, 'datasource_id' => NULL];
      $fields['category']['datasource_id'] = 'entity:' . $entityType;
      $fields['category']['property_path'] = $entityType === 'commerce_product' ? 'field_categories' : 'product_id:entity:field_categories';
      foreach ($definitions as $key => $definition) $fields[$key] = ['label' => $definition['label'], 'type' => 'string', 'property_path' => 'tv_' . $key, 'datasource_id' => NULL];
      $index = Index::load($id) ?? Index::create(['id' => $id]);
      $index->set('name', $id === 'tv_variant_filters' ? 'Warianty do filtracji Tavariva' : 'Katalog fasetowy Tavariva')->set('status', TRUE)->set('server', 'tv_faceted_database')->set('field_settings', $fields)
        ->set('datasource_settings', ['entity:' . $entityType => ['bundles' => ['default' => FALSE, 'selected' => ['default']], 'languages' => ['default' => TRUE, 'selected' => []]]])
        ->set('tracker_settings', ['default' => []])->set('processor_settings', [
          'tv_variant_values' => ['weights' => ['alter_items' => 0]],
          'ignorecase' => ['fields' => $textFields, 'weights' => ['preprocess_index' => -5, 'preprocess_query' => -8]],
          'transliteration' => ['fields' => $textFields, 'weights' => ['preprocess_index' => -4, 'preprocess_query' => -7]],
          'tokenizer' => ['fields' => $textFields, 'spaces' => '', 'overlap_cjk' => 1, 'minimum_word_size' => '2', 'weights' => ['preprocess_index' => -2, 'preprocess_query' => -5]],
        ])->set('options', ['cron_limit' => 50, 'index_directly' => TRUE, 'track_changes_in_references' => TRUE])->save();
    }
  }
  public static function view(): void {
    $view = View::load('tavariva_catalog');
    if (!$view) throw new \RuntimeException('Catalog view is missing.');
    $displays = $view->get('display');
    $options = &$displays['default']['display_options'];
    $table = 'search_api_index_tv_faceted_products';
    foreach ($options['filters'] as &$filter) if (str_starts_with($filter['table'], 'search_api_index_')) $filter['table'] = $table;
    foreach ($displays['category']['display_options']['arguments'] as &$argument) if (str_starts_with($argument['table'], 'search_api_index_')) $argument['table'] = $table;
    foreach (array_keys($options['filters']) as $key) if (str_starts_with($key, 'facets_')) unset($options['filters'][$key]);
    $bef = [];
    foreach (VariantData::definitions() as $key => $definition) {
      $options['filters']['facets_' . $key] = ['id' => 'facets_' . $key, 'table' => $table, 'field' => 'facets_' . $key, 'plugin_id' => 'facets_filter', 'operator' => '=', 'value' => '', 'group' => 1, 'exposed' => TRUE,
        'expose' => ['label' => $definition['label'], 'identifier' => $key, 'required' => FALSE, 'multiple' => TRUE], 'hierarchy' => FALSE, 'label_display' => 'visible',
        'facet' => ['query_operator' => 'or', 'min_count' => 1, 'missing' => FALSE, 'show_numbers' => TRUE, 'show_only_one_result' => FALSE, 'hard_limit' => 100, 'processor_configs' => []],
      ];
      $bef['facets_' . $key] = ['plugin_id' => 'bef', 'advanced' => ['collapsible' => FALSE, 'is_secondary' => FALSE, 'sort_options' => FALSE, 'rewrite' => ['filter_rewrite_values' => '']]];
    }
    $options['exposed_form'] = ['type' => 'bef', 'options' => ['submit_button' => 'Zastosuj filtry', 'reset_button' => TRUE, 'reset_button_label' => 'Wyczyść', 'bef' => ['general' => ['autosubmit' => FALSE], 'filter' => $bef]]];
    $options['row']['type'] = 'tv_faceted_product';
    $options['cache'] = ['type' => 'search_api_tag'];
    $view->set('base_table', $table)->set('display', $displays)->save();
  }
}
