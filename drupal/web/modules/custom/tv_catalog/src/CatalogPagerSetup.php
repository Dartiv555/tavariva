<?php

namespace Drupal\tv_catalog;

use Drupal\views\Entity\View;

/** Native Views page-size choices shared by catalog and category pages. */
final class CatalogPagerSetup {
  public static function options(array $pager): array {
    $pager['type'] = 'full';
    $pager['options']['items_per_page'] = 16;
    $pager['options']['expose'] = array_replace($pager['options']['expose'] ?? [], [
      'items_per_page' => TRUE,
      'items_per_page_label' => 'Produktów na stronie',
      'items_per_page_options' => '16, 32, 64, 100',
      'items_per_page_options_all' => FALSE,
      'offset' => FALSE,
    ]);
    return $pager;
  }

  public static function install(): void {
    $view = View::load('tavariva_catalog');
    if (!$view) {
      throw new \RuntimeException('Catalog view is missing.');
    }
    $displays = $view->get('display');
    foreach ($displays as $id => &$display) {
      if ($id === 'default' || ($display['display_options']['defaults']['pager'] ?? TRUE) === FALSE) {
        $display['display_options']['pager'] = self::options($display['display_options']['pager'] ?? []);
      }
    }
    unset($display);
    $view->set('display', $displays)->save();
  }
}
