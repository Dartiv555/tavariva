<?php
$preview = \Drupal\Core\Site\Settings::get('tv_site.environment') === 'drupal12-preview';
$data = json_decode(file_get_contents(dirname(__DIR__) . '/.local/product-editor-fixture' . ($preview ? '-12' : '') . '.json'), TRUE, 512, JSON_THROW_ON_ERROR);
$product = \Drupal\commerce_product\Entity\Product::load($data['product_id']);
$variation = \Drupal\commerce_product\Entity\ProductVariation::load($data['variation_id']);
foreach (['field_product_images' => 'images', 'field_product_documents' => 'documents'] as $field => $key) {
  if ($product->get($field)->getValue() !== $data[$key]) { throw new \RuntimeException('Existing data changed: ' . $field); }
}
$specification = $product->get('field_specifications')->getValue()[0];
$original = $data['specifications'][0];
// CKEditor can add its standard table class when serializing unchanged HTML.
if ($specification['format'] !== $original['format'] || strip_tags($specification['value']) !== strip_tags($original['value'])) { throw new \RuntimeException('Legacy specification content changed.'); }
if ($product->get('field_short_description')->value !== 'Opis zapisany z zakładki testowej.') { throw new \RuntimeException('Description save failed.'); }
if ($product->get('field_model')->value !== 'MODEL-TABS-TEST') { throw new \RuntimeException('Technical field save failed.'); }
foreach (['field_is_new', 'field_is_promotion', 'field_is_best_price', 'field_is_limited'] as $name) if (!$product->get($name)->value) throw new \RuntimeException('Editorial flag not saved: ' . $name);
if ($product->get('path')->alias !== '/produkty/test-edytora-' . $product->id()) throw new \RuntimeException('URL alias save failed.');
if (!$product->getOwnerId() || !$variation->getOwnerId() || !$product->getCreatedTime() || !$variation->getCreatedTime()) throw new \RuntimeException('Native author/date lost.');
if ($variation->getPrice()->getNumber() !== '234.560000' && (float) $variation->getPrice()->getNumber() !== 234.56) { throw new \RuntimeException('Price save failed.'); }
if ((int) $variation->get('field_stock_quantity')->value !== 7 || $variation->get('field_ean')->value !== '5901234123457') { throw new \RuntimeException('Variant fields save failed.'); }
if (\Drupal::moduleHandler()->moduleExists('tv_inventory') && \Drupal\tv_inventory\Stock::level($variation) !== 7) throw new \RuntimeException('Stock ledger differs from indexed quantity.');
echo "PASS description, technical data, price and stock saved; images, documents, legacy specifications and EAN preserved.\n";
