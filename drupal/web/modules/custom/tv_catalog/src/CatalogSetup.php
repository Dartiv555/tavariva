<?php

namespace Drupal\tv_catalog;

use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\MediaType;
use Drupal\taxonomy\Entity\Vocabulary;

/** Creates ordinary Drupal fields and displays, all exportable as configuration. */
final class CatalogSetup {

  public static function install(): void {
    self::productTextFormat();
    foreach (['tv_categories' => 'Kategorie produktów', 'tv_brands' => 'Marki'] as $id => $label) {
      if (!Vocabulary::load($id)) {
        Vocabulary::create(['vid' => $id, 'name' => $label, 'langcode' => 'pl'])->save();
      }
    }
    self::mediaType('tv_image', 'Zdjęcie produktu', 'image');
    self::mediaType('tv_document', 'Dokument produktu', 'file');
    foreach (['tv_image', 'tv_document'] as $mediaTypeId) {
      \Drupal\media_library\MediaLibraryDisplayManager::configureViewDisplay(MediaType::load($mediaTypeId));
    }

    $productFields = [
      'field_short_description' => ['string_long', 'Krótki opis', [], [], 1, 'Najważniejsze informacje widoczne na karcie produktu.'],
      'field_brand' => ['entity_reference', 'Marka', ['target_type' => 'taxonomy_term'], ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['tv_brands' => 'tv_brands'], 'auto_create' => TRUE]], 1],
      'field_model' => ['string', 'Model', ['max_length' => 128]],
      'field_categories' => ['entity_reference', 'Kategorie', ['target_type' => 'taxonomy_term'], ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['tv_categories' => 'tv_categories'], 'auto_create' => TRUE]], -1],
      'field_product_images' => ['entity_reference', 'Zdjęcia produktu', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['tv_image' => 'tv_image']]], -1, 'Pierwsze zdjęcie jest okładką karty produktu. Zmieniaj kolejność zdjęć w bibliotece mediów.'],
      'field_product_documents' => ['entity_reference', 'Pliki do pobrania', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['tv_document' => 'tv_document']]], -1, 'Instrukcje, karty produktu, deklaracje i inne dokumenty udostępniane klientom.'],
      'field_features' => ['string', 'Najważniejsze cechy', ['max_length' => 255], [], -1, 'Jedna krótka cecha w każdym wierszu.'],
      'field_specifications' => ['text_long', 'Dane techniczne', [], [], 1, 'Specyfikacja produktu, np. tabela parametrów.'],
      'field_supplier' => ['string', 'Dostawca / producent', ['max_length' => 255]],
      'field_warranty' => ['string', 'Gwarancja', ['max_length' => 255], [], 1, 'Podaj rzeczywiste warunki gwarancji tego produktu.'],
      'field_is_new' => ['boolean', 'Nowość'],
      'field_related_products' => ['entity_reference', 'Powiązane produkty', ['target_type' => 'commerce_product'], ['handler' => 'default:commerce_product', 'handler_settings' => ['target_bundles' => ['default' => 'default']]], -1],
    ];
    foreach ($productFields as $name => $definition) {
      self::field('commerce_product', $name, $definition);
    }
    $variationFields = [
      'field_ean' => ['string', 'EAN / GTIN', ['max_length' => 14], [], 1, 'Opcjonalny kod GTIN-8, GTIN-12, EAN-13 lub GTIN-14. Zachowuje zera na początku.'],
      'field_mpn' => ['string', 'Kod producenta (MPN)', ['max_length' => 128]],
      'field_supplier_sku' => ['string', 'Kod towaru u dostawcy', ['max_length' => 128]],
      'field_stock_quantity' => ['integer', 'Stan magazynowy', [], ['min' => 0], 1, 'Liczba sztuk. Puste pole oznacza brak zadeklarowanego stanu. Stan jest aktualizowany ręcznie; nie jest rezerwacją magazynową.'],
      'field_delivery_days' => ['integer', 'Czas wysyłki (dni robocze)', [], ['min' => 0], 1],
      'field_lowest_30_days' => ['commerce_price', 'Najniższa cena z 30 dni przed obniżką', [], [], 1, 'Opcjonalnie. Uzupełnij rzeczywistą cenę odniesienia, jeśli pokazujesz obniżkę.'],
      'field_variant_image' => ['entity_reference', 'Zdjęcie wariantu', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['tv_image' => 'tv_image']]], 1],
    ];
    foreach ($variationFields as $name => $definition) {
      self::field('commerce_product_variation', $name, $definition);
    }
    $attribute = \Drupal\commerce_product\Entity\ProductAttribute::load('tv_variant');
    if (!$attribute) {
      $attribute = \Drupal\commerce_product\Entity\ProductAttribute::create(['id' => 'tv_variant', 'label' => 'Wariant', 'elementType' => 'select']);
      $attribute->save();
    }
    \Drupal::service('commerce_product.attribute_field_manager')->createField($attribute, 'default');
    FieldConfig::loadByName('commerce_product_variation', 'default', 'attribute_tv_variant')->setRequired(FALSE)->save();
    self::displays(array_keys($productFields), array_keys($variationFields));
    foreach (['tv_product_large' => 1200, 'tv_product_card' => 640] as $id => $width) {
      if (!ImageStyle::load($id)) {
        $style = ImageStyle::create(['name' => $id, 'label' => $id === 'tv_product_large' ? 'Tavariva — galeria' : 'Tavariva — karta']);
        $style->addImageEffect(['id' => 'image_scale', 'data' => ['width' => $width, 'height' => NULL, 'upscale' => FALSE]]);
        $style->save();
      }
    }
    SearchSetup::install();
    ProductStructureSetup::install();
    EditorialSetup::install();
  }

  private static function productTextFormat(): void {
    if (\Drupal\filter\Entity\FilterFormat::load('tv_product_html')) { return; }
    \Drupal\filter\Entity\FilterFormat::create([
      'format' => 'tv_product_html', 'name' => 'Opis i specyfikacja produktu',
      'filters' => [
        'filter_html' => ['status' => TRUE, 'settings' => ['allowed_html' => '<p> <br> <strong> <em> <ul> <ol start> <li> <h2> <h3> <h4> <a href title> <table> <caption> <tbody> <thead> <tfoot> <tr> <th colspan rowspan scope> <td colspan rowspan>', 'filter_html_help' => TRUE, 'filter_html_nofollow' => FALSE]],
        'filter_htmlcorrector' => ['status' => TRUE],
      ],
    ])->save();
    \Drupal\editor\Entity\Editor::create([
      'format' => 'tv_product_html', 'editor' => 'ckeditor5',
      'settings' => ['toolbar' => ['items' => ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', '|', 'insertTable', '|', 'undo', 'redo']], 'plugins' => ['ckeditor5_heading' => ['enabled_headings' => ['heading2', 'heading3', 'heading4']]]],
      'image_upload' => ['status' => FALSE],
    ])->save();
  }

  private static function field(string $entityType, string $name, array $definition): void {
    [$type, $label] = $definition;
    $storage = FieldStorageConfig::loadByName($entityType, $name);
    if (!$storage) {
      $storage = FieldStorageConfig::create([
        'entity_type' => $entityType, 'field_name' => $name, 'type' => $type,
        'settings' => $definition[2] ?? [], 'cardinality' => $definition[4] ?? 1,
      ]);
      $storage->save();
    }
    if (!FieldConfig::loadByName($entityType, 'default', $name)) {
      FieldConfig::create([
        'field_storage' => $storage, 'bundle' => 'default', 'label' => $label,
        'settings' => $definition[3] ?? [], 'description' => $definition[5] ?? '',
        'translatable' => $entityType === 'commerce_product' && !in_array($type, ['entity_reference', 'boolean']),
      ])->save();
    }
  }

  private static function mediaType(string $id, string $label, string $sourceId): void {
    if (MediaType::load($id)) { return; }
    $type = MediaType::create(['id' => $id, 'label' => $label, 'source' => $sourceId, 'new_revision' => TRUE]);
    $source = $type->getSource();
    $field = $source->createSourceField($type);
    $config = $source->getConfiguration();
    $config['source_field'] = $field->getName();
    $source->setConfiguration($config);
    $type->save();
    $field->getFieldStorageDefinition()->save();
    if ($sourceId === 'file') {
      $field->setSetting('file_extensions', 'pdf doc docx xls xlsx odt ods txt csv zip');
      $field->setSetting('max_filesize', '20 MB');
    }
    else {
      $field->setSetting('file_extensions', 'png jpg jpeg webp');
      $field->setSetting('max_filesize', '10 MB');
      $field->setSetting('alt_field_required', TRUE);
    }
    $field->save();
    $repository = \Drupal::service('entity_display.repository');
    foreach (['default', 'media_library'] as $mode) {
      $form = $repository->getFormDisplay('media', $id, $mode);
      $source->prepareFormDisplay($type, $form);
      $form->setComponent('name', ['type' => 'string_textfield', 'weight' => -5])->save();
    }
    $repository->getViewDisplay('media', $id, 'default')->setComponent($field->getName(), [
      'type' => $sourceId === 'image' ? 'image' : 'file_default', 'label' => 'hidden',
    ])->save();
  }

  private static function displays(array $productFields, array $variationFields): void {
    $repository = \Drupal::service('entity_display.repository');
    foreach (['commerce_product', 'commerce_product_variation'] as $entityType) {
      if (!EntityViewMode::load($entityType . '.tv_card')) {
        EntityViewMode::create(['id' => $entityType . '.tv_card', 'targetEntityType' => $entityType, 'label' => 'Karta Tavariva'])->save();
      }
      $type = $entityType === 'commerce_product' ? 'product' : 'variation';
      $fields = $type === 'product' ? $productFields : $variationFields;
      $form = $repository->getFormDisplay($entityType, 'default', 'default');
      foreach ($fields as $weight => $name) {
        $field = FieldConfig::loadByName($entityType, 'default', $name);
        $widget = match ($field->getType()) {
          'entity_reference' => $field->getSetting('target_type') === 'media' ? 'media_library_widget' : 'entity_reference_autocomplete',
          'integer' => 'number', 'commerce_price' => 'commerce_price_default', 'boolean' => 'boolean_checkbox', 'text_long' => 'text_textarea',
          'string_long' => 'string_textarea', default => 'string_textfield',
        };
        $form->setComponent($name, ['type' => $widget, 'weight' => $weight + 5]);
      }
      if ($type === 'variation') {
        $form->setComponent('sku', ['type' => 'string_textfield', 'weight' => 0]);
        $form->setComponent('price', ['type' => 'commerce_price_default', 'weight' => 2]);
        $form->setComponent('list_price', ['type' => 'commerce_price_default', 'weight' => 3]);
      }
      $form->save();
      foreach (['default', 'tv_card'] as $mode) {
        $display = $repository->getViewDisplay($entityType, 'default', $mode);
        foreach (array_keys($display->getComponents()) as $existing) { $display->removeComponent($existing); }
        foreach ($fields as $weight => $name) {
          if (in_array($name, ['field_supplier_sku', 'field_mpn'])) { continue; }
          $field = FieldConfig::loadByName($entityType, 'default', $name);
          $formatter = match ($field->getType()) {
            'entity_reference' => 'entity_reference_label', 'integer' => 'number_integer',
            'boolean' => 'boolean', 'commerce_price' => 'commerce_price_default', 'text_long' => 'text_default', 'string_long' => 'basic_string', default => 'string',
          };
          if (in_array($name, ['field_product_images', 'field_variant_image'])) { $formatter = 'tv_gallery'; }
          if ($name === 'field_product_documents') { $formatter = 'tv_documents'; }
          if ($name === 'field_stock_quantity') { $formatter = 'tv_stock'; }
          if ($name === 'field_delivery_days') { $formatter = 'tv_dispatch'; }
          if ($name === 'field_related_products') { $formatter = 'entity_reference_entity_view'; }
          $options = ['type' => $formatter, 'label' => 'hidden', 'weight' => $weight];
          if ($name === 'field_lowest_30_days') { $options['label'] = 'above'; }
          if ($formatter === 'entity_reference_entity_view') { $options['settings'] = ['view_mode' => 'tv_card', 'link' => FALSE]; }
          if ($formatter === 'entity_reference_label') { $options['settings'] = ['link' => FALSE]; }
          if ($formatter === 'number_integer') { $options['settings'] = ['thousand_separator' => '', 'prefix_suffix' => TRUE]; }
          if ($formatter === 'tv_gallery') { $options['settings'] = ['card' => $mode === 'tv_card']; }
          $display->setComponent($name, $options);
        }
        if ($type === 'product') {
          $display->setComponent('body', ['type' => 'text_default', 'label' => 'hidden']);
          if ($mode === 'default') {
            $display->setComponent('variations', ['type' => 'commerce_add_to_cart', 'label' => 'hidden', 'settings' => ['combine' => TRUE]]);
          }
        }
        else {
          $display->setComponent('price', ['type' => 'commerce_price_default', 'label' => 'hidden']);
          $display->setComponent('list_price', ['type' => 'commerce_price_default', 'label' => 'hidden']);
          $display->setComponent('sku', ['type' => 'string', 'label' => 'hidden']);
        }
        $display->save();
      }
    }
    $sku = \Drupal\Core\Field\Entity\BaseFieldOverride::load('commerce_product_variation.default.sku');
    if (!$sku) {
      $definition = \Drupal::service('entity_field.manager')->getBaseFieldDefinitions('commerce_product_variation')['sku'];
      $sku = \Drupal\Core\Field\Entity\BaseFieldOverride::createFromBaseFieldDefinition($definition, 'default');
    }
    $sku->setLabel('Kod towaru (SKU)')->setDescription('Unikalny kod wariantu w Tavariva.')->save();
    $repository->getFormDisplay('commerce_order_item', 'default', 'add_to_cart')
      ->setComponent('quantity', ['type' => 'number', 'weight' => 5])
      ->setComponent('purchased_entity', ['type' => 'commerce_product_variation_attributes', 'weight' => 0, 'settings' => ['hide_single' => TRUE]])
      ->save();
  }
}
