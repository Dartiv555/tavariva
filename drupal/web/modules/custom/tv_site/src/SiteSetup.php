<?php

namespace Drupal\tv_site;

use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\image\Entity\ImageStyle;
use Drupal\metatag\Entity\MetatagDefaults;
use Drupal\pathauto\Entity\PathautoPattern;
use Drupal\views\Entity\View;

final class SiteSetup {
  public static function install(): void {
    $factory = \Drupal::configFactory();
    $factory->getEditable('system.performance')->set('cache.page.max_age', 3600)->set('css.preprocess', TRUE)->set('js.preprocess', TRUE)->save();
    $factory->getEditable('automated_cron.settings')->set('interval', 0)->save();
    $factory->getEditable('dblog.settings')->set('row_limit', 1000)->save();
    $factory->getEditable('redirect.settings')->set('auto_redirect', TRUE)->set('default_status_code', 301)->set('route_normalizer_enabled', TRUE)->set('access_check', TRUE)->save();
    if ($block = \Drupal\block\Entity\Block::load('tavariva_admin_navigation')) { $block->disable()->save(); }
    $defaults = MetatagDefaults::load('global');
    if ($defaults) {
      $defaults->set('tags', ['title' => '[current-page:title] | Tavariva', 'description' => 'Tavariva — sklep internetowy. Sprawdź produkty, dostępne warianty i aktualne ceny.', 'canonical_url' => '[current-page:url]', 'og_site_name' => 'Tavariva', 'og_type' => 'website', 'og_title' => '[current-page:title] | Tavariva', 'og_description' => 'Sprawdź produkty i aktualne ceny w Tavariva.', 'twitter_cards_type' => 'summary_large_image'])->save();
    }
    foreach (['commerce_product' => 'default', 'taxonomy_term' => 'tv_categories'] as $entityType => $bundle) {
      $storage = FieldStorageConfig::loadByName($entityType, 'field_meta_tags');
      if (!$storage) {
        $storage = FieldStorageConfig::create(['entity_type' => $entityType, 'field_name' => 'field_meta_tags', 'type' => 'metatag']);
        $storage->save();
      }
      if (!FieldConfig::loadByName($entityType, $bundle, 'field_meta_tags')) {
        FieldConfig::create(['field_storage' => $storage, 'bundle' => $bundle, 'label' => 'SEO — tytuł, opis i udostępnianie', 'description' => 'Opcjonalne nadpisanie automatycznych metadanych.', 'translatable' => TRUE])->save();
      }
      \Drupal::service('entity_display.repository')->getFormDisplay($entityType, $bundle, 'default')->setComponent('field_meta_tags', ['type' => 'metatag_firehose', 'weight' => 50])->save();
    }
    foreach ([
      'tv_products' => ['commerce_product', 'default', 'Produkty Tavariva', 'produkty/[commerce_product:title]'],
      'tv_categories' => ['taxonomy_term', 'tv_categories', 'Kategorie Tavariva', 'kategorie/[term:name]'],
    ] as $id => [$entityType, $bundle, $label, $pattern]) {
      if (!PathautoPattern::load($id)) {
        $uuid = \Drupal::service('uuid')->generate();
        PathautoPattern::create(['id' => $id, 'label' => $label, 'type' => 'canonical_entities:' . $entityType, 'pattern' => $pattern, 'weight' => 0, 'selection_logic' => 'and', 'selection_criteria' => [$uuid => ['id' => 'entity_bundle:' . $entityType, 'bundles' => [$bundle => $bundle], 'negate' => FALSE, 'context_mapping' => [$entityType => $entityType]]]])->save();
      }
    }
    foreach (['tv_product_thumb' => 160, 'tv_product_card_small' => 320, 'tv_product_card' => 640, 'tv_product_large' => 1200] as $id => $width) {
      $style = ImageStyle::load($id) ?? ImageStyle::create(['name' => $id, 'label' => 'Tavariva ' . $width . ' px WebP']);
      foreach ($style->getEffects() as $effect) { $style->deleteImageEffect($effect); }
      $style->addImageEffect(['id' => 'image_scale', 'weight' => 0, 'data' => ['width' => $width, 'height' => NULL, 'upscale' => FALSE]]);
      $style->addImageEffect(['id' => 'image_convert', 'weight' => 1, 'data' => ['extension' => 'webp']]);
      $style->save();
    }
    $factory->getEditable('system.image.gd')->set('jpeg_quality', 82)->save();
    if ($view = View::load('tavariva_catalog')) {
      $display = $view->get('display');
      $display['default']['display_options']['cache'] = ['type' => 'search_api_tag', 'options' => []];
      $view->set('display', $display)->save();
    }
    $factory->getEditable('simple_sitemap.settings')
      ->set('base_url', 'https://tavariva.pl')->set('max_links', 10000)
      ->set('cron_generate', TRUE)->set('cron_generate_interval', 21600)
      ->set('generate_duration', 3000)->set('entities_per_queue_item', 50)
      ->set('enabled_entity_types', ['commerce_product', 'taxonomy_term', 'node'])->save();
    $manager = \Drupal::service('simple_sitemap.entity_manager')->setSitemaps(['default']);
    $manager->setBundleSettings('commerce_product', 'default', ['index' => TRUE, 'priority' => 0.8, 'changefreq' => 'weekly', 'include_images' => TRUE]);
    $manager->setBundleSettings('taxonomy_term', 'tv_categories', ['index' => TRUE, 'priority' => 0.6, 'changefreq' => 'weekly', 'include_images' => FALSE]);
    $manager->setBundleSettings('taxonomy_term', 'tv_brands', ['index' => FALSE]);
  }
}
