<?php
$preview = \Drupal\Core\Site\Settings::get('tv_site.environment') === 'drupal12-preview';
$path = dirname(__DIR__) . '/.local/product-editor-fixture' . ($preview ? '-12' : '') . '.json';
if (getenv('TAVARIVA_EDITOR_TEST_CLEANUP') === '1') {
  if (!is_file($path)) { return; }
  $data = json_decode(file_get_contents($path), TRUE, 512, JSON_THROW_ON_ERROR);
  $product = \Drupal\commerce_product\Entity\Product::load($data['product_id']);
  if ($product && !str_starts_with($product->label(), 'TEST EDYTORA ')) { throw new \RuntimeException('Fixture ownership check failed.'); }
  if ($product) { $product->delete(); }
  unlink($path);
  echo "Product editor fixture removed.\n";
  return;
}
if (is_file($path)) { throw new \RuntimeException('Editor fixture already exists; clean it before recreating.'); }
$token = bin2hex(random_bytes(5));
$source = \Drupal\commerce_product\Entity\Product::load(1);
$product = \Drupal\commerce_product\Entity\Product::create(['type' => 'default', 'title' => 'TEST EDYTORA ' . $token, 'status' => FALSE, 'stores' => $source->get('stores')->getValue(), 'uid' => 1, 'langcode' => 'pl']);
foreach (['body', 'field_short_description', 'field_brand', 'field_model', 'field_categories', 'field_product_images', 'field_product_documents', 'field_product_facts', 'field_specifications', 'field_product_questions'] as $name) { $product->set($name, $source->get($name)->getValue()); }
$product->save();
$data = ['product_id' => $product->id(), 'title' => $product->label()];
file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
$variation = \Drupal\commerce_product\Entity\ProductVariation::create(['type' => 'default', 'product_id' => $product->id(), 'sku' => 'TV-EDITOR-' . $token, 'price' => ['number' => '123.45', 'currency_code' => 'PLN'], 'field_stock_quantity' => 3, 'field_ean' => '5901234123457', 'field_mpn' => 'MODEL-EDITOR', 'status' => TRUE, 'langcode' => 'pl']);
$variation->set('attribute_tv_variant', $source->getDefaultVariation()->get('attribute_tv_variant')->getValue());
$variation->save();
$product->set('variations', [$variation->id()])->save();
$data['variation_id'] = $variation->id();
$data['sku'] = $variation->getSku();
$data['images'] = $product->get('field_product_images')->getValue();
$data['documents'] = $product->get('field_product_documents')->getValue();
$data['specifications'] = $product->get('field_specifications')->getValue();
file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo "Temporary unpublished product and variant prepared for editor tests.\n";
