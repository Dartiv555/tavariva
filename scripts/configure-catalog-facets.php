<?php
if (!\Drupal::moduleHandler()->moduleExists('tv_catalog_facets')) {
  return;
}
\Drupal\tv_catalog_facets\FacetSetup::install();
foreach (['tv_variant_filters', 'tv_faceted_products'] as $id) {
  $index = \Drupal\search_api\Entity\Index::load($id);
  $index->reindex();
  while ($index->getTrackerInstance()->getRemainingItemsCount()) {
    if (!$index->indexItems(50)) throw new \RuntimeException('Indexing did not make progress: ' . $id);
  }
  echo "Indexed $id.\n";
}
