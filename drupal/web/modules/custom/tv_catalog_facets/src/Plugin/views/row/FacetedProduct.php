<?php
namespace Drupal\tv_catalog_facets\Plugin\views\row;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\search_api\Plugin\views\row\SearchApiRow;
use Drupal\views\Attribute\ViewsRow;

#[ViewsRow(id: 'tv_faceted_product', title: new TranslatableMarkup('Produkt z pasującym wariantem'), display_types: ['normal'])]
final class FacetedProduct extends SearchApiRow {
  public function render($row) {
    $build = parent::render($row);
    if ($id = $row->_item->getExtraData('tv_matching_variation')) {
      $build['#tv_matching_variation'] = $id;
      $build['#cache']['keys'][] = 'tv_variant_' . $id;
      $build['#cache']['contexts'][] = 'url.query_args';
    }
    return $build;
  }
}
