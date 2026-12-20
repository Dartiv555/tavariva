<?php
namespace Drupal\tv_catalog;

final class StorefrontSetup {
  public static function install(): void {
    $block = \Drupal\block\Entity\Block::load('tavariva_them_cart');
    if ($block) { $settings = $block->get('settings'); $settings['dropdown'] = TRUE; $block->set('settings', $settings)->save(); }
    $config = \Drupal::configFactory()->getEditable('tv_catalog.recommendations');
    if ($config->isNew()) { $config->set('enabled', TRUE)->set('heading', 'Dobierz do zamówienia')->set('limit', 4)->set('fallback', TRUE)->save(); }
  }
}
