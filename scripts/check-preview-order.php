<?php

/** Verify the test order on the preview database without writing anything. */
$database = str_replace('\\', '/', \Drupal::database()->getConnectionOptions()['database']);
if (!str_ends_with($database, '/.local/drupal12-lab/site.sqlite')) { throw new RuntimeException('Preview only.'); }
$ids = \Drupal::entityQuery('commerce_order')->accessCheck(FALSE)
  ->condition('mail', 'test-drupal12@tavariva.local')->sort('order_id', 'DESC')->range(0, 1)->execute();
$order = $ids ? \Drupal\commerce_order\Entity\Order::load(reset($ids)) : NULL;
if (!$order || !$order->getPlacedTime() || !$order->isPaid() || !$order->getBalance()->isZero()) {
  throw new RuntimeException('Preview order was not placed and fully paid.');
}
echo 'PASS preview order ', $order->id(), ': placed, paid, zero balance, ', $order->getTotalPrice()->getCurrencyCode(), PHP_EOL;
if (\Drupal::moduleHandler()->moduleExists('tv_checkout')) {
  $terms = $order->getData('tv_terms');
  if (empty($terms['accepted']) || !preg_match('/^[a-f0-9]{64}$/D', $terms['sha256'] ?? '')) { throw new RuntimeException('Terms acceptance missing.'); }
  echo "PASS order retains the terms acceptance timestamp and document hash\n";
}
