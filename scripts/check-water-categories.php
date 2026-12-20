<?php
use Drupal\tv_supplier_import\HydrostrefaContent as Water;
function water_check($value, $message) { if (!$value) throw new RuntimeException($message); }
$storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
$paths = [];
foreach (\Drupal\tv_catalog\CategoryTree::run(FALSE)['categories'] as $row) $paths[implode(' > ', $row['path'])] = $row['id'];
foreach (Water::types() as $kind => $type) water_check(isset($paths[implode(' > ', Water::path($kind))]), 'Missing import category mapping: ' . $kind);
$count = 0;
$ids = \Drupal::database()->select('tv_supplier_item', 'i')->fields('i', ['product_id'])->condition('source_id', 'hydrostrefa')->distinct()->execute()->fetchCol();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach (\Drupal\commerce_product\Entity\Product::loadMultiple($chunk) as $product) {
    $kind = Water::classify($product->label());
    water_check((bool) $kind, 'Unreviewed product family: ' . $product->id());
    $path = Water::path($kind); $expected = [];
    for ($i = count($path); $i > 0; $i--) $expected[] = $paths[implode(' > ', array_slice($path, 0, $i))];
    $actual = array_map('intval', array_column($product->get('field_categories')->getValue(), 'target_id'));
    water_check($actual === $expected, 'Wrong primary category or ancestor: ' . $product->id());
    $count++;
  }
  \Drupal::entityTypeManager()->getStorage('commerce_product')->resetCache($chunk);
}
if ($file = getenv('TAVARIVA_WATER_BASELINE')) {
  $old = new SQLite3($file, SQLITE3_OPEN_READONLY);
  foreach (['SELECT variation_id, sku, price__number, price__currency_code FROM commerce_product_variation_field_data ORDER BY variation_id', 'SELECT entity_id, delta, field_stock_quantity_value FROM commerce_product_variation__field_stock_quantity ORDER BY entity_id, delta', 'SELECT entity_id, delta, body_value, body_format FROM commerce_product__body ORDER BY entity_id, delta', 'SELECT id, path, alias FROM path_alias ORDER BY id'] as $sql) {
    $rows = []; $result = $old->query($sql); while ($row = $result->fetchArray(SQLITE3_ASSOC)) $rows[] = array_map('strval', $row);
    $current = array_map(static fn($row) => array_map('strval', (array) $row), \Drupal::database()->query($sql)->fetchAll());
    water_check($rows === $current, 'Unrelated data changed: ' . $sql);
  }
  echo "PASS: prices, SKU, indexed stock, descriptions and old URLs unchanged from baseline.\n";
}
foreach (['tv_variant_filters', 'tv_faceted_products', 'tv_products'] as $id) water_check(\Drupal\search_api\Entity\Index::load($id)->getTrackerInstance()->getRemainingItemsCount() === 0, 'Pending index: ' . $id);
echo "PASS: $count products assigned to reviewed leaf, parent and department; all importer category paths exist.\n";
