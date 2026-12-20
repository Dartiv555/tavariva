<?php

namespace Drupal\tv_catalog;

use Drupal\commerce\Context;
use Drupal\commerce_order\AvailabilityCheckerInterface;
use Drupal\commerce_order\AvailabilityResult;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/** Enforces native Commerce Stock, with a legacy fallback for the preview. */
final class StockAvailability implements AvailabilityCheckerInterface {
  public function applies(OrderItemInterface $order_item): bool {
    $variation = $order_item->getPurchasedEntity();
    return $variation instanceof ProductVariationInterface && ((\Drupal::moduleHandler()->moduleExists('tv_inventory') && $variation->bundle() === 'default') || ($variation->hasField('field_stock_quantity') && !$variation->get('field_stock_quantity')->isEmpty()));
  }

  public function check(OrderItemInterface $order_item, Context $context): AvailabilityResult {
    $variant = $order_item->getPurchasedEntity();
    $stock = \Drupal::moduleHandler()->moduleExists('tv_inventory') ? \Drupal\tv_inventory\Stock::level($variant) : (int) $variant->get('field_stock_quantity')->value;
    if ((float) $order_item->getQuantity() > $stock) {
      return AvailabilityResult::unavailable(new TranslatableMarkup('Dostępna ilość tego wariantu: @stock szt.', ['@stock' => $stock]), 'tv_stock_insufficient');
    }
    return AvailabilityResult::neutral();
  }
}
