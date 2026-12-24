<?php

namespace Drupal\tv_discovery;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\menu_link_content\Entity\MenuLinkContent;

/** Ordinary fields, content type and menu links, editable in Drupal. */
final class Setup {
  public static function field(string $entity, string $bundle, string $name, string $type, string $label, array $storage_settings = [], array $settings = [], int $cardinality = 1): void {
    $storage = FieldStorageConfig::loadByName($entity, $name);
    if (!$storage) {
      $storage = FieldStorageConfig::create(['entity_type' => $entity, 'field_name' => $name, 'type' => $type, 'settings' => $storage_settings, 'cardinality' => $cardinality]);
      $storage->save();
    }
    if (!FieldConfig::loadByName($entity, $bundle, $name)) FieldConfig::create(['field_storage' => $storage, 'bundle' => $bundle, 'label' => $label, 'settings' => $settings])->save();
  }

  public static function install(): void {
    if (!NodeType::load('tv_article')) NodeType::create(['type' => 'tv_article', 'name' => 'Poradnik / porównanie produktów', 'description' => 'Wpis blogowy z powiązanymi produktami i automatyczną tabelą porównania.', 'new_revision' => TRUE, 'display_submitted' => FALSE])->save();
    self::field('node', 'tv_article', 'body', 'text_with_summary', 'Treść wpisu');
    self::field('node', 'tv_article', 'field_article_kind', 'list_string', 'Rodzaj wpisu', ['allowed_values' => ['comparison' => 'Porównanie produktów', 'guide' => 'Poradnik zakupowy']]);
    FieldConfig::loadByName('node', 'tv_article', 'field_article_kind')->setRequired(TRUE)->setDefaultValue([['value' => 'guide']])->save();
    self::field('node', 'tv_article', 'field_article_intro', 'string_long', 'Krótki wstęp');
    self::field('node', 'tv_article', 'field_article_image', 'entity_reference', 'Zdjęcie główne', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['tv_image' => 'tv_image']]]);
    self::field('node', 'tv_article', 'field_article_products', 'entity_reference', 'Produkty do wpisu / porównania', ['target_type' => 'commerce_product'], ['handler' => 'default:commerce_product', 'handler_settings' => ['target_bundles' => ['default' => 'default']]], 6);
    self::field('node', 'tv_article', 'field_sections', 'entity_reference_revisions', 'Sekcje ze zdjęciami', ['target_type' => 'paragraph'], ['handler' => 'default:paragraph', 'handler_settings' => ['target_bundles' => ['tv_image_text' => 'tv_image_text']]], -1);
    self::field('commerce_product', 'default', 'field_is_recommended', 'boolean', 'Polecany produkt');
    $repo = \Drupal::service('entity_display.repository');
    $form = $repo->getFormDisplay('node', 'tv_article', 'default');
    foreach (['title' => 'string_textfield', 'field_article_kind' => 'options_select', 'field_article_intro' => 'string_textarea', 'field_article_image' => 'media_library_widget', 'body' => 'text_textarea_with_summary', 'field_article_products' => 'entity_reference_autocomplete', 'field_sections' => 'paragraphs'] as $name => $widget) {
      $options = ['type' => $widget, 'weight' => array_search($name, ['title', 'field_article_kind', 'field_article_intro', 'field_article_image', 'body', 'field_article_products', 'field_sections'])];
      if ($name === 'field_sections') $options['settings'] = ['title' => 'Sekcja', 'title_plural' => 'Sekcje', 'edit_mode' => 'open', 'add_mode' => 'button', 'default_paragraph_type' => 'tv_image_text'];
      $form->setComponent($name, $options);
    }
    $form->save();
    $view = $repo->getViewDisplay('node', 'tv_article', 'default');
    foreach (['field_article_intro' => 'basic_string', 'body' => 'text_default', 'field_sections' => 'entity_reference_revisions_entity_view', 'field_article_products' => 'entity_reference_label'] as $name => $formatter) $view->setComponent($name, ['type' => $formatter, 'label' => 'hidden', 'weight' => $name === 'field_article_intro' ? -10 : ($name === 'body' ? 0 : 10)]);
    $view->removeComponent('field_article_kind')->removeComponent('field_article_image')->save();
    $repo->getFormDisplay('commerce_product', 'default')->setComponent('field_is_recommended', ['type' => 'boolean_checkbox', 'settings' => ['display_label' => TRUE]])->save();
    self::menu();
  }

  public static function menu(): void {
    $links = ['katalog' => 'Wszystkie produkty', 'porownania' => 'Porównania', 'poradniki' => 'Poradniki', 'nowosci' => 'Nowości', 'promocje' => 'Promocje', 'polecane' => 'Polecane'];
    $existing = \Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'main']);
    foreach ($links as $path => $title) {
      $link = NULL;
      foreach ($existing as $candidate) if ($candidate->get('link')->uri === 'internal:/' . $path) { $link = $candidate; break; }
      if (!$link) $link = MenuLinkContent::create(['menu_name' => 'main', 'link' => ['uri' => 'internal:/' . $path], 'langcode' => 'pl']);
      $link->set('title', $title)->set('weight', array_search($path, array_keys($links)))->set('enabled', TRUE)->save();
    }
  }
}
