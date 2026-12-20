<?php
use Drupal\search_api\Entity\Index;
$fixture = json_decode(file_get_contents(dirname(__DIR__) . '/.local/facets-test-fixture.json'), TRUE, 512, JSON_THROW_ON_ERROR);
$index = Index::load('tv_faceted_products');
function facetQuery($index, array $filters = [], ?string $search = NULL) {
  $query = $index->query()->range(0, 100)->addCondition('status', 1);
  foreach ($filters as $field => $values) { $group = $query->createConditionGroup('OR', ['facet:' . $field]); foreach ((array) $values as $value) $group->addCondition($field, $value); $query->addConditionGroup($group); }
  if ($search) $query->keys($search);
  return $query;
}
$power = $fixture['moc_key'];
$base = facetQuery($index)->execute();
if ($base->getResultCount() !== 4 && (int) $base->getResultCount() !== 4) throw new \RuntimeException('Expected exactly one result per product.');
$tests = [
  [['attr_tv_variant' => 'Srebrny', $power => '100 W'], 0],
  [['attr_tv_variant' => 'Srebrny', $power => '200 W'], 1],
  [['attr_tv_variant' => 'Grafitowy', $power => '100 W', 'facet_stock' => 'Dostępny'], 1],
  [['attr_tv_variant' => 'Srebrny', 'facet_stock' => 'Dostępny'], 0],
  [['attr_tv_variant' => ['Grafitowy', 'Srebrny'], $power => ['100 W', '200 W']], 1],
  [[$power => '50 W'], 0], [[$power => '999999 W'], 0], [[$power => '888888 W'], 0],
];
foreach ($tests as [$filters, $expected]) {
  $results = facetQuery($index, $filters)->execute();
  if ((int) $results->getResultCount() !== $expected) throw new \RuntimeException('Variant correlation failed: ' . json_encode($filters));
}
if ((int) facetQuery($index, ['attr_tv_variant' => 'Grafitowy'], $fixture['sku_b'])->execute()->getResultCount() !== 0) throw new \RuntimeException('SKU and attribute crossed variants.');
if ((int) facetQuery($index, [], $fixture['sku_hidden'])->execute()->getResultCount() !== 0) throw new \RuntimeException('Hidden variant SKU leaked.');
$query = facetQuery($index, ['attr_tv_variant' => 'Srebrny']);
$query->setOption('search_api_facets', ['power' => ['field' => $power, 'operator' => 'or', 'min_count' => 1, 'missing' => FALSE, 'limit' => 100], 'stock' => ['field' => 'facet_stock', 'operator' => 'or', 'min_count' => 1, 'missing' => FALSE, 'limit' => 100]]);
$results = $query->execute();
$facets = $results->getExtraData('search_api_facets');
$counts = [];
foreach ($facets['power'] as $term) $counts[trim($term['filter'], '"')] = $term['count'];
if ($counts !== ['200 W' => 1]) throw new \RuntimeException('Facet counts include values from a nonmatching variant: ' . json_encode($counts));
$query = facetQuery($index, [$power => ['100 W', '200 W']]);
$query->setOption('search_api_facets', ['stock' => ['field' => 'facet_stock', 'operator' => 'or', 'min_count' => 1, 'missing' => FALSE, 'limit' => 100]]);
$results = $query->execute();
foreach ($results->getExtraData('search_api_facets')['stock'] as $term) if ($term['count'] !== 1) throw new \RuntimeException('Facet counts count variants instead of products.');
$result = facetQuery($index, ['attr_tv_variant' => 'Srebrny', $power => '200 W'])->execute();
$items = $result->getResultItems();
$match = reset($items)->getExtraData('tv_matching_variation');
if ((int) $match !== (int) $fixture['variant_b']) throw new \RuntimeException('Matching variant was not attached to the result.');
// Updating a variant must mark/reindex the product's aggregate as well.
$variation = \Drupal\commerce_product\Entity\ProductVariation::load($fixture['variant_a']);
$variation->set('field_variant_facts', [['label' => 'Moc', 'value' => '101', 'unit' => 'W']])->save();
foreach (['tv_variant_filters', 'tv_faceted_products'] as $id) { $item = Index::load($id); while ($item->getTrackerInstance()->getRemainingItemsCount()) if (!$item->indexItems(50)) throw new \RuntimeException('Reindex stalled.'); }
if ((int) facetQuery($index, [$power => '101 W'])->execute()->getResultCount() !== 1) throw new \RuntimeException('Variant update did not refresh search.');
$variation->set('field_variant_facts', [['label' => 'Moc', 'value' => '100', 'unit' => 'W']])->save();
foreach (['tv_variant_filters', 'tv_faceted_products'] as $id) { $item = Index::load($id); while ($item->getTrackerInstance()->getRemainingItemsCount()) if (!$item->indexItems(50)) throw new \RuntimeException('Reindex stalled.'); }
echo "PASS correlated variants, product counts, OR/AND facets, technical overrides, SKU matching, hidden data and update tracking.\n";
