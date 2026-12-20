<?php

/** Index pending changes, variants before products, without resetting settings. */
if (!\Drupal::moduleHandler()->moduleExists('tv_catalog_facets')) {
  return;
}
foreach (['tv_variant_filters', 'tv_faceted_products'] as $id) {
  $index = \Drupal\search_api\Entity\Index::load($id);
  if (!$index || !$index->status()) {
    throw new \RuntimeException('Missing or disabled catalog index: ' . $id);
  }
  while ($index->getTrackerInstance()->getRemainingItemsCount()) {
    if (!$index->indexItems(50)) {
      throw new \RuntimeException('Indexing did not make progress: ' . $id);
    }
  }
  echo "Indexed pending changes: $id.\n";
}
