<?php
namespace Drupal\tv_inventory;
use Drupal\commerce\Context;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\commerce_order\AvailabilityResult;
final class StockAvailabilityProxy extends \Drupal\commerce_stock\StockAvailabilityChecker {
  public function check(OrderItemInterface $order_item, Context $context) { return AvailabilityResult::neutral(); }
}
