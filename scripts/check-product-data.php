<?php

use Drupal\commerce\Context;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_store\Entity\Store;
use Drupal\search_api\Entity\Index;

function tv_require(bool $condition, string $message): void {
  if (!$condition) { throw new RuntimeException($message); }
  echo "PASS $message\n";
}

$storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
$variants = $storage->loadByProperties(['sku' => 'TV-TEST-001']);
$variant = clone reset($variants);
$variant->set('field_ean', '5901234123457');
tv_require(count($variant->get('field_ean')->validate()) === 0, 'Valid EAN accepted');
$variant->set('field_ean', '5901234123450');
tv_require(count($variant->get('field_ean')->validate()) > 0, 'Invalid EAN checksum rejected');
$variant->set('field_ean', 'abc');
tv_require(count($variant->get('field_ean')->validate()) > 0, 'Non-numeric EAN rejected');
$variant->set('field_ean', '');
tv_require(count($variant->get('field_ean')->validate()) === 0, 'EAN optional');
$variant->set('field_stock_quantity', -1);
tv_require(count($variant->get('field_stock_quantity')->validate()) > 0, 'Negative stock rejected');

$variants = $storage->loadByProperties(['sku' => 'TV-TEST-001-SILVER']);
$silver = reset($variants);
$orderItem = OrderItem::create(['type' => 'default', 'purchased_entity' => $silver, 'quantity' => 1]);
$store = Store::load(1);
$context = new Context(\Drupal::currentUser(), $store);
$checker = \Drupal::service('tv_catalog.stock_availability');
tv_require($checker->check($orderItem, $context)->isUnavailable(), 'Zero stock blocked by availability checker');
$variants = $storage->loadByProperties(['sku' => 'TV-TEST-001']);
$available = reset($variants);
$orderItem->set('purchased_entity', $available)->setQuantity(999);
tv_require($checker->check($orderItem, $context)->isUnavailable(), 'Quantity above stock blocked');
$orderItem->setQuantity(1);
tv_require($checker->check($orderItem, $context)->isNeutral(), 'Available quantity accepted');

$index = Index::load('tv_products');
foreach (['TV-TEST-002', '5901234123464'] as $term) {
  $query = $index->query()->keys($term)->addCondition('status', TRUE);
  tv_require((int) $query->execute()->getResultCount() === 1, 'Indexed search: ' . $term);
}
$view = \Drupal\views\Views::getView('tv_variants');
$view->setDisplay('page_1');
$view->setExposedInput(['search' => '5901234123464']);
$view->execute();
tv_require(count($view->result) === 1, 'Admin variant list filters by EAN');
