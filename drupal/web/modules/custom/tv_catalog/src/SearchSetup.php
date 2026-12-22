<?php

namespace Drupal\tv_catalog;

use Drupal\search_api\Entity\Index;
use Drupal\search_api\Entity\Server;
use Drupal\views\Entity\View;

final class SearchSetup {
  public static function install(): void {
    if (!Server::load('tv_database')) {
      Server::create([
        'id' => 'tv_database', 'name' => 'Tavariva — baza wyszukiwania', 'status' => TRUE,
        'backend' => 'search_api_db', 'backend_config' => ['database' => 'default:default', 'min_chars' => 2, 'matching' => 'partial', 'phrase' => 'bigram'],
      ])->save();
    }
    if (!Index::load('tv_products')) {
      $fields = [];
      foreach ([
        'title' => ['Nazwa produktu', 'title'],
        'summary' => ['Krótki opis', 'field_short_description'],
        'model' => ['Model', 'field_model'],
        'brand' => ['Marka', 'field_brand:entity:name'],
        'category_name' => ['Kategoria', 'field_categories:entity:name'],
        'sku' => ['SKU', 'variations:entity:sku'],
        'ean' => ['EAN', 'variations:entity:field_ean'],
        'mpn' => ['Kod producenta', 'variations:entity:field_mpn'],
      ] as $id => [$label, $path]) {
        $fields[$id] = ['label' => $label, 'type' => 'text', 'datasource_id' => 'entity:commerce_product', 'property_path' => $path, 'boost' => in_array($id, ['sku', 'ean']) ? 8 : 1];
      }
      $textFields = array_keys($fields);
      $fields['category'] = ['label' => 'Kategorie', 'type' => 'integer', 'datasource_id' => 'entity:commerce_product', 'property_path' => 'field_categories'];
      $fields['status'] = ['label' => 'Opublikowany', 'type' => 'boolean', 'datasource_id' => 'entity:commerce_product', 'property_path' => 'status'];
      Index::create([
        'id' => 'tv_products', 'name' => 'Produkty Tavariva', 'status' => TRUE,
        'server' => 'tv_database', 'field_settings' => $fields,
        'datasource_settings' => ['entity:commerce_product' => ['bundles' => ['default' => FALSE, 'selected' => ['default']], 'languages' => ['default' => TRUE, 'selected' => []]]],
        'tracker_settings' => ['default' => []],
        'processor_settings' => [
          'entity_status' => ['weights' => ['preprocess_index' => -10]],
          'ignorecase' => ['fields' => $textFields, 'weights' => ['preprocess_index' => -5, 'preprocess_query' => -8]],
          'transliteration' => ['fields' => $textFields, 'weights' => ['preprocess_index' => -4, 'preprocess_query' => -7]],
          'tokenizer' => ['fields' => $textFields, 'spaces' => '', 'overlap_cjk' => 1, 'minimum_word_size' => '2', 'weights' => ['preprocess_index' => -2, 'preprocess_query' => -5]],
        ],
        'options' => ['cron_limit' => 50, 'index_directly' => TRUE, 'track_changes_in_references' => TRUE],
      ])->save();
    }
    self::catalogView();
    self::variantView();
  }

  private static function catalogView(): void {
    $table = 'search_api_index_tv_products';
    $options = [
      'title' => 'Wszystkie produkty', 'css_class' => 'tv-product-grid',
      'access' => ['type' => 'perm', 'options' => ['perm' => 'view commerce_product']],
      'cache' => ['type' => 'search_api_none'],
      'query' => ['type' => 'search_api_query', 'options' => ['skip_access' => FALSE, 'bypass_access' => FALSE]],
      'exposed_form' => ['type' => 'basic', 'options' => ['submit_button' => 'Szukaj produktów', 'reset_button' => TRUE, 'reset_button_label' => 'Wyczyść', 'exposed_sorts_label' => 'Sortowanie']],
      'pager' => CatalogPagerSetup::options(['type' => 'full', 'options' => ['quantity' => 5]]),
      'style' => ['type' => 'default', 'options' => ['row_class' => 'tv-product-grid__item']],
      'row' => ['type' => 'search_api', 'options' => ['view_modes' => ['entity:commerce_product' => [':default' => 'tv_card']]]],
      'filters' => [
        'search_api_fulltext' => [
          'id' => 'search_api_fulltext', 'table' => $table, 'field' => 'search_api_fulltext', 'plugin_id' => 'search_api_fulltext',
          'operator' => 'and', 'value' => '', 'group' => 1, 'exposed' => TRUE,
          'expose' => ['operator_id' => 'search_op', 'label' => 'Szukaj w katalogu', 'identifier' => 'search', 'required' => FALSE],
          'parse_mode' => 'terms', 'min_length' => 2, 'fields' => [],
        ],
        'status' => ['id' => 'status', 'table' => $table, 'field' => 'status', 'plugin_id' => 'search_api_boolean', 'value' => '1', 'group' => 1],
        'category' => [
          'id' => 'category', 'table' => $table, 'field' => 'category', 'plugin_id' => 'search_api_term',
          'operator' => 'or', 'value' => [], 'group' => 1, 'exposed' => TRUE,
          'expose' => ['label' => 'Kategoria', 'identifier' => 'category', 'required' => FALSE],
          'type' => 'select', 'vid' => 'tv_categories', 'hierarchy' => TRUE, 'limit' => TRUE,
        ],
      ],
      'header' => ['result' => ['id' => 'result', 'table' => 'views', 'field' => 'result', 'plugin_id' => 'result', 'empty' => FALSE, 'content' => 'Produkty @start–@end z @total']],
      'empty' => ['area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => TRUE, 'content' => '<div class="tv-catalog-empty"><h2>Brak pasujących produktów</h2><p>Zmień zapytanie lub wybierz inną kategorię.</p></div>']],
    ];
    $view = View::load('tavariva_catalog') ?? View::create(['id' => 'tavariva_catalog']);
    $view->set('label', 'Katalog Tavariva')->set('status', TRUE)->set('base_table', $table)->set('base_field', 'search_api_id');
    $view->set('display', [
      'default' => ['id' => 'default', 'display_title' => 'Domyślny', 'display_plugin' => 'default', 'position' => 0, 'display_options' => $options],
      'page_1' => ['id' => 'page_1', 'display_title' => 'Katalog', 'display_plugin' => 'page', 'position' => 1, 'display_options' => ['path' => 'katalog']],
      'category' => ['id' => 'category', 'display_title' => 'Kategoria', 'display_plugin' => 'page', 'position' => 2, 'display_options' => [
        'path' => 'kategoria/%', 'defaults' => ['arguments' => FALSE],
        'arguments' => ['category' => ['id' => 'category', 'table' => $table, 'field' => 'category', 'plugin_id' => 'search_api_term', 'default_action' => 'not found', 'title_enable' => TRUE, 'title' => '{{ arguments.category }}', 'validate' => ['type' => 'entity:taxonomy_term', 'fail' => 'not found'], 'validate_options' => ['bundles' => ['tv_categories' => 'tv_categories'], 'access' => TRUE, 'operation' => 'view', 'multiple' => 0]]],
      ]],
    ])->save();
  }

  private static function variantView(): void {
    if (View::load('tv_variants')) { return; }
    $fields = [];
    foreach (['sku' => 'Kod towaru (SKU)', 'title' => 'Wariant', 'field_ean' => 'EAN / GTIN', 'field_mpn' => 'Kod producenta', 'field_supplier_sku' => 'Kod dostawcy', 'field_stock_quantity' => 'Stan'] as $name => $label) {
      $table = str_starts_with($name, 'field_') ? 'commerce_product_variation__' . $name : 'commerce_product_variation_field_data';
      $fields[$name] = ['id' => $name, 'table' => $table, 'field' => $name, 'plugin_id' => 'field', 'entity_type' => 'commerce_product_variation', 'entity_field' => $name, 'label' => $label];
    }
    $fields['edit_commerce_product_variation'] = ['id' => 'edit_commerce_product_variation', 'table' => 'commerce_product_variation', 'field' => 'edit_commerce_product_variation', 'plugin_id' => 'entity_link_edit', 'entity_type' => 'commerce_product_variation', 'label' => '', 'text' => 'Edytuj'];
    View::create([
      'id' => 'tv_variants', 'label' => 'Warianty i stany Tavariva', 'status' => TRUE,
      'base_table' => 'commerce_product_variation_field_data', 'base_field' => 'variation_id',
      'display' => [
        'default' => ['id' => 'default', 'display_title' => 'Domyślny', 'display_plugin' => 'default', 'position' => 0, 'display_options' => [
          'title' => 'Warianty i stany magazynowe', 'access' => ['type' => 'perm', 'options' => ['perm' => 'administer commerce_product']],
          'cache' => ['type' => 'tag'], 'query' => ['type' => 'views_query'], 'exposed_form' => ['type' => 'basic', 'options' => ['submit_button' => 'Szukaj', 'reset_button' => TRUE, 'reset_button_label' => 'Wyczyść']],
          'pager' => ['type' => 'full', 'options' => ['items_per_page' => 30]], 'style' => ['type' => 'table'], 'row' => ['type' => 'fields'],
          'fields' => $fields,
          'filters' => ['combine' => ['id' => 'combine', 'table' => 'views', 'field' => 'combine', 'plugin_id' => 'combine', 'operator' => 'contains', 'value' => '', 'exposed' => TRUE, 'expose' => ['identifier' => 'search', 'label' => 'Nazwa, SKU, EAN, kod producenta lub dostawcy', 'required' => FALSE], 'fields' => array_combine(['sku', 'title', 'field_ean', 'field_mpn', 'field_supplier_sku'], ['sku', 'title', 'field_ean', 'field_mpn', 'field_supplier_sku'])]],
        ]],
        'page_1' => ['id' => 'page_1', 'display_title' => 'Lista wariantów', 'display_plugin' => 'page', 'position' => 1, 'display_options' => ['path' => 'admin/commerce/variants']],
      ],
    ])->save();
  }
}
