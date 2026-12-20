<?php

namespace Drupal\hs_stock_csv;

use Drupal\commerce_price\Price;

/**
 * Handles explicitly identified price lists at quantity tier one.
 */
final class PriceLists {

  public static function lists(): array {
    if (!\Drupal::moduleHandler()->moduleExists('commerce_pricelist')) {
      return [];
    }
    return array_filter(\Drupal::entityTypeManager()->getStorage('commerce_pricelist')->loadMultiple(), static fn($list) => $list->bundle() === 'commerce_product_variation');
  }

  public static function item($variation, $list_id) {
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_pricelist_item');
    $storage->resetCache();
    $ids = $storage->getQuery()->accessCheck(FALSE)
      ->condition('type', 'commerce_product_variation')
      ->condition('price_list_id', $list_id)
      ->condition('purchasable_entity', $variation->id())
      ->condition('quantity', '1')->execute();
    if (count($ids) > 1) {
      throw new \RuntimeException('Powtórzony próg 1 w cenniku ' . $list_id . ', SKU ' . $variation->getSku());
    }
    return $ids ? $storage->load(reset($ids)) : NULL;
  }

  public static function prepare($variation, array $values): array {
    if (!$values) {
      return [];
    }
    if (!\Drupal::currentUser()->hasPermission('administer commerce_pricelist') || !\Drupal::currentUser()->hasPermission('import variation prices csv')) {
      throw new \RuntimeException('Zmiana cenników wymaga uprawnień do cen CSV i zarządzania Commerce Pricelist.');
    }
    $lists = self::lists();
    $result = [];
    foreach ($values as $id => $value) {
      if (!isset($lists[$id])) {
        throw new \RuntimeException('Nie istnieje cennik ID ' . $id);
      }
      $item = self::item($variation, $id);
      $before = $item ? ImportTools::priceSnapshot($item) : NULL;
      $currency = $value['currency_code'] ?? ($before['currency_code'] ?? $variation->getPrice()?->getCurrencyCode());
      if (!$currency) {
        throw new \RuntimeException('Brak waluty dla cennika ' . $id);
      }
      $target = ['number' => $value['number'], 'currency_code' => $currency];
      $candidate = $item ? clone $item : \Drupal::entityTypeManager()->getStorage('commerce_pricelist_item')->create([
        'type' => 'commerce_product_variation', 'price_list_id' => $id,
        'purchasable_entity' => $variation->id(), 'quantity' => '1', 'status' => TRUE,
      ]);
      ImportTools::validatePrice($candidate, $target);
      $result[$id] = ['before' => $before, 'target' => $target, 'item_id' => $item?->id()];
    }
    return $result;
  }

  public static function apply($variation, array $rows): int {
    if (!$rows) {
      return 0;
    }
    // Recheck permissions, list existence and currency at write time.
    self::prepare($variation, array_map(static fn($row) => $row['target'], $rows));
    $changed = 0;
    foreach ($rows as $id => $row) {
      $item = self::item($variation, $id);
      $current = $item ? ImportTools::priceSnapshot($item) : NULL;
      if (ImportTools::pricesEqual($current, $row['target'])) {
        continue;
      }
      if ($item?->id() != $row['item_id'] || !ImportTools::pricesEqual($current, $row['before'])) {
        throw new \RuntimeException('Cena cennika ' . $id . ' zmieniła się od podglądu.');
      }
      $item = $item ?? \Drupal::entityTypeManager()->getStorage('commerce_pricelist_item')->create([
        'type' => 'commerce_product_variation', 'price_list_id' => $id,
        'purchasable_entity' => $variation->id(), 'quantity' => '1', 'status' => TRUE,
      ]);
      $item->setPrice(new Price($row['target']['number'], $row['target']['currency_code']));
      $item->save();
      $changed++;
    }
    return $changed;
  }

}
