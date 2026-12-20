<?php
$path = dirname(__DIR__) . '/.local/facets-test-fixture.json';
if (getenv('TAVARIVA_FACETS_TEST_CLEANUP') === '1') {
  if (!is_file($path)) return;
  $fixture = json_decode(file_get_contents($path), TRUE, 512, JSON_THROW_ON_ERROR);
  foreach (['product_id', 'hidden_product_id'] as $key) {
    $product = \Drupal\commerce_product\Entity\Product::load($fixture[$key]);
    if ($product && !str_starts_with($product->label(), 'TEST FASET ')) throw new \RuntimeException('Fixture ownership check failed.');
    if ($product) {
      $variantIds = array_map(static fn($v) => $v->id(), $product->getVariations());
      $product->delete();
      if ($variantIds && \Drupal::moduleHandler()->moduleExists('tv_inventory')) \Drupal::database()->delete('commerce_stock_transaction')->condition('entity_type', 'commerce_product_variation')->condition('entity_id', $variantIds, 'IN')->execute();
    }
  }
  unlink($path);
  foreach (['tv_variant_filters', 'tv_faceted_products'] as $id) { $index = \Drupal\search_api\Entity\Index::load($id); while ($index->getTrackerInstance()->getRemainingItemsCount()) { if (!$index->indexItems(50)) break; } }
  echo "Facet fixtures removed.\n";
  return;
}
if (is_file($path)) throw new \RuntimeException('Facet fixtures already exist.');
$token = bin2hex(random_bytes(5));
$source = \Drupal\commerce_product\Entity\Product::load(1);
$sourceVariants = $source->getVariations();
$attributes = [];
foreach ($sourceVariants as $variant) foreach ($variant->getAttributeValues() as $value) $attributes[$value->label()] = $value->id();
$fixture = ['moc_key' => \Drupal\tv_catalog_facets\VariantData::key('Moc')];
foreach ([TRUE, FALSE] as $visible) {
  $product = \Drupal\commerce_product\Entity\Product::create(['type' => 'default', 'title' => 'TEST FASET ' . $token . ($visible ? ' publiczny' : ' ukryty'), 'status' => $visible, 'stores' => $source->get('stores')->getValue(), 'uid' => 1, 'langcode' => 'pl', 'field_categories' => $source->get('field_categories')->getValue(), 'field_product_facts' => [['label' => 'Moc', 'value' => '50', 'unit' => 'W']]]);
  $product->save();
  $fixture[$visible ? 'product_id' : 'hidden_product_id'] = $product->id();
  file_put_contents($path, json_encode($fixture, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
  $variants = [];
  $cases = $visible ? [['A', 'Grafitowy', '100', 5, TRUE, '199'], ['B', 'Srebrny', '200', 0, TRUE, '299'], ['HIDDEN', 'Grafitowy', '999999', 5, FALSE, '999']] : [['PRIVATE', 'Grafitowy', '888888', 5, TRUE, '888']];
  foreach ($cases as [$suffix, $color, $power, $stock, $status, $price]) {
    $variant = \Drupal\commerce_product\Entity\ProductVariation::create(['type' => 'default', 'product_id' => $product->id(), 'sku' => 'TV-FACETS-' . $token . '-' . $suffix, 'price' => ['number' => $price, 'currency_code' => 'PLN'], 'field_stock_quantity' => $stock, 'field_delivery_days' => 2, 'attribute_tv_variant' => $attributes[$color], 'field_variant_facts' => [['label' => 'Moc', 'value' => $power, 'unit' => 'W']], 'status' => $status, 'langcode' => 'pl']);
    $variant->save();
    if (\Drupal::moduleHandler()->moduleExists('tv_inventory')) \Drupal\tv_inventory\Stock::setLevel($variant, $stock, 'TEST FASET stan początkowy');
    $variants[] = $variant->id();
    $fixture['variant_' . strtolower($suffix)] = $variant->id(); $fixture['sku_' . strtolower($suffix)] = $variant->getSku();
  }
  $product->set('variations', $variants)->save();
  file_put_contents($path, json_encode($fixture, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
}
foreach (['tv_variant_filters', 'tv_faceted_products'] as $id) { $index = \Drupal\search_api\Entity\Index::load($id); while ($index->getTrackerInstance()->getRemainingItemsCount()) { if (!$index->indexItems(50)) throw new \RuntimeException('Indexing stalled.'); } }
echo "Temporary facet products prepared and indexed.\n";
