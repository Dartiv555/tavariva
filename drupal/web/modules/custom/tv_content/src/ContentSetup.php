<?php
namespace Drupal\tv_content;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\system\Entity\Menu;
use Drupal\menu_link_content\Entity\MenuLinkContent;

final class ContentSetup {
  private static function field(string $entity, string $bundle, string $name, string $type, string $label, array $storageSettings = [], array $settings = [], int $cardinality = 1): void {
    $storage = FieldStorageConfig::loadByName($entity, $name);
    if (!$storage) { $storage = FieldStorageConfig::create(['entity_type' => $entity, 'field_name' => $name, 'type' => $type, 'settings' => $storageSettings, 'cardinality' => $cardinality]); $storage->save(); }
    if (!FieldConfig::loadByName($entity, $bundle, $name)) FieldConfig::create(['field_storage' => $storage, 'bundle' => $bundle, 'label' => $label, 'settings' => $settings])->save();
  }
  public static function install(): void {
    TextFormatSetup::install();
    $type = NodeType::load('tv_information');
    if (!$type) { $type = NodeType::create(['type' => 'tv_information', 'name' => 'Strona informacyjna', 'description' => 'Regulamin, dostawa i pozostałe informacje w stopce.', 'new_revision' => TRUE, 'display_submitted' => FALSE]); $type->save(); }
    self::field('node', 'tv_information', 'body', 'text_with_summary', 'Treść');
    if (!ParagraphsType::load('tv_image_text')) ParagraphsType::create(['id' => 'tv_image_text', 'label' => 'Zdjęcie i opis', 'description' => 'Zdjęcie po lewej lub po prawej, tekst po przeciwnej stronie.'])->save();
    self::field('paragraph', 'tv_image_text', 'field_heading', 'string', 'Nagłówek');
    self::field('paragraph', 'tv_image_text', 'field_text', 'text_long', 'Opis');
    self::field('paragraph', 'tv_image_text', 'field_image', 'entity_reference', 'Zdjęcie', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['tv_image' => 'tv_image']]]);
    self::field('paragraph', 'tv_image_text', 'field_image_side', 'list_string', 'Położenie zdjęcia', ['allowed_values' => ['left' => 'Po lewej', 'right' => 'Po prawej']]);
    $repo = \Drupal::service('entity_display.repository');
    $form = $repo->getFormDisplay('paragraph', 'tv_image_text', 'default');
    foreach (['field_heading' => 'string_textfield', 'field_image_side' => 'options_select', 'field_image' => 'media_library_widget', 'field_text' => 'text_textarea'] as $name => $widget) $form->setComponent($name, ['type' => $widget, 'weight' => count($form->getComponents())]);
    $form->save();
    $view = $repo->getViewDisplay('paragraph', 'tv_image_text', 'default');
    foreach (['field_heading' => 'string', 'field_text' => 'text_default', 'field_image' => 'entity_reference_entity_view'] as $name => $formatter) $view->setComponent($name, ['type' => $formatter, 'label' => 'hidden', 'settings' => $name === 'field_image' ? ['view_mode' => 'default', 'link' => FALSE] : []]);
    $view->removeComponent('field_image_side')->save();
    foreach (['node' => 'tv_information', 'commerce_product' => 'default'] as $entity => $bundle) {
      self::field($entity, $bundle, 'field_sections', 'entity_reference_revisions', 'Opis ze zdjęciami', ['target_type' => 'paragraph'], ['handler' => 'default:paragraph', 'handler_settings' => ['target_bundles' => ['tv_image_text' => 'tv_image_text']]], -1);
      $repo->getFormDisplay($entity, $bundle, 'default')->setComponent('field_sections', ['type' => 'paragraphs', 'weight' => 5, 'settings' => ['title' => 'Sekcja zdjęcia i opisu', 'title_plural' => 'Sekcje zdjęć i opisów', 'edit_mode' => 'open', 'add_mode' => 'button', 'default_paragraph_type' => 'tv_image_text']])->save();
      $repo->getViewDisplay($entity, $bundle, 'default')->setComponent('field_sections', ['type' => 'entity_reference_revisions_entity_view', 'label' => 'hidden', 'weight' => 10, 'settings' => ['view_mode' => 'default', 'link' => FALSE]])->save();
    }
    $repo->getFormDisplay('node', 'tv_information', 'default')->setComponent('title', ['type' => 'string_textfield', 'weight' => -5])->setComponent('body', ['type' => 'text_textarea_with_summary', 'weight' => 0])->save();
    $repo->getViewDisplay('node', 'tv_information', 'default')->setComponent('body', ['type' => 'text_default', 'label' => 'hidden', 'weight' => 0])->save();
    $repo->getViewDisplay('commerce_product', 'default', 'tv_card')->removeComponent('field_sections')->save();
    self::pages();
  }
  public static function pages(): void {
    $known = \Drupal::state()->get('tv_content.pages', []);
    foreach (\Drupal::config('tv_support.pages')->get('pages') ?? [] as $key => $data) {
      $node = isset($known[$key]) ? Node::load($known[$key]) : NULL;
      if (!$node) {
        $alias = '/informacje/' . $key;
        $existing = \Drupal::service('path_alias.manager')->getPathByAlias($alias, 'pl');
        if (preg_match('~^/node/(\d+)$~', $existing, $match)) $node = Node::load($match[1]);
        if ($node && $node->bundle() !== 'tv_information') throw new \RuntimeException('Adres informacji jest już używany: ' . $key);
        if (!$node) {
          $node = Node::create(['type' => 'tv_information', 'title' => $data['title'], 'body' => ['value' => $data['body'], 'format' => 'basic_html'], 'langcode' => 'pl', 'status' => TRUE, 'uid' => 1, 'path' => ['alias' => $alias, 'pathauto' => 0]]);
          $node->setRevisionLogMessage('Przeniesiono dotychczasową treść z ustawień obsługi klienta.'); $node->save();
        }
      }
      $known[$key] = (int) $node->id();
    }
    \Drupal::state()->set('tv_content.pages', $known);
    foreach (['tv-footer-service' => 'Stopka — zakupy i obsługa', 'tv-footer-information' => 'Stopka — informacje'] as $id => $label) if (!Menu::load($id)) Menu::create(['id' => $id, 'label' => $label])->save();
    foreach (['dostawa-i-platnosci', 'zwroty-i-reklamacje', 'pomoc', 'regulamin', 'polityka-prywatnosci', 'cookies'] as $weight => $key) {
      $menu = in_array($key, ['regulamin', 'polityka-prywatnosci', 'cookies']) ? 'tv-footer-information' : 'tv-footer-service';
      self::menuLink($menu, 'entity:node/' . $known[$key], Node::load($known[$key])->label(), $weight);
    }
    self::menuLink('tv-footer-service', 'internal:/odstapienie-od-umowy', 'Odstąp od umowy tutaj', 2);
    self::menuLink('tv-footer-service', 'internal:/kontakt', 'Kontakt z obsługą klienta', 8);
  }
  private static function menuLink(string $menu, string $uri, string $title, int $weight): void {
    if (!\Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => $menu, 'link.uri' => $uri])) MenuLinkContent::create(['menu_name' => $menu, 'title' => $title, 'link' => ['uri' => $uri], 'weight' => $weight, 'enabled' => TRUE])->save();
  }
}
