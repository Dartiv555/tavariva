<?php
namespace Drupal\tv_inventory;

use Drupal\commerce_stock\StockTransactionsInterface;
use Drupal\search_api\Entity\Index;

/** Native ledger is authoritative; the integer field is an indexed projection. */
final class Stock {
  public static function level($variant): int {
    return max(0, (int) floor((float) \Drupal::service('commerce_stock.service_manager')->getStockLevel($variant)));
  }
  public static function setLevel($variant, int $quantity, string $reason): void {
    if ($quantity < 0 || $quantity > 1000000000) throw new \InvalidArgumentException('Stan poza zakresem.');
    $lock = \Drupal::lock(); $key = 'tv_inventory:' . $variant->id();
    if (!$lock->acquire($key, 120)) throw new \RuntimeException('Stan jest aktualizowany przez inny proces.');
    try {
      $locationId = \Drupal::state()->get('tv_inventory.location');
      if (!$locationId) throw new \RuntimeException('Brak konfiguracji magazynu Tavariva. Uruchom InventorySetup::install().');
      $location = \Drupal::entityTypeManager()->getStorage('commerce_stock_location')->load($locationId);
      if (!$location || !$location->isActive()) throw new \RuntimeException('Brak aktywnego stanu sklepu.');
      $current = (float) \Drupal::service('commerce_stock.local_stock_checker')->getTotalStockLevel($variant, [$location]);
      $delta = $quantity - $current;
      if ($delta) \Drupal::service('commerce_stock.service_manager')->createTransaction($variant, $location->id(), '', $delta, NULL, 'PLN', $delta > 0 ? StockTransactionsInterface::STOCK_IN : StockTransactionsInterface::STOCK_OUT, ['data' => ['message' => $reason]]);
      self::refresh($variant);
    } finally { $lock->release($key); }
  }
  public static function refresh($variant): void {
    if (!$variant || $variant->isNew() || !$variant->hasField('field_stock_quantity')) return;
    $level = self::level($variant);
    $variant->set('field_stock_quantity', $level);
    // A stock event can run inside FieldItem::postSave before its adjustment is
    // cleared. Saving that entity again would execute the adjustment twice.
    // Update only this non-authoritative projection, then invalidate and track.
    $db = \Drupal::database();
    $table = 'commerce_product_variation__field_stock_quantity';
    $keys = ['entity_id' => $variant->id(), 'deleted' => 0, 'delta' => 0, 'langcode' => $variant->language()->getId()];
    $data = ['bundle' => $variant->bundle(), 'field_stock_quantity_value' => $level];
    if ($db->schema()->fieldExists($table, 'revision_id')) $data['revision_id'] = $variant->getRevisionId() ?? $variant->id();
    $db->merge($table)->keys($keys)->fields($data)->execute();
    $tags = $variant->getCacheTags();
    if ($product = $variant->getProduct()) $tags = array_merge($tags, $product->getCacheTags());
    \Drupal::service('cache_tags.invalidator')->invalidateTags($tags);
    if (\Drupal::moduleHandler()->moduleExists('search_api')) {
      foreach (['tv_variant_filters' => ['entity:commerce_product_variation', $variant], 'tv_faceted_products' => ['entity:commerce_product', $product ?? NULL], 'tv_products' => ['entity:commerce_product', $product ?? NULL]] as $id => [$source, $entity]) {
        if ($entity && ($index = Index::load($id))) $index->trackItemsUpdated($source, array_map(static fn($lang) => $entity->id() . ':' . $lang, array_keys($entity->getTranslationLanguages())));
      }
    }
  }
}
