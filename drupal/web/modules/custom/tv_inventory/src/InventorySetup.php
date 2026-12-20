<?php
namespace Drupal\tv_inventory;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\commerce_stock_local\Entity\StockLocation;
use Drupal\commerce_stock_local\Entity\StockLocationType;

final class InventorySetup {
  public static function install(): void {
    self::ensureLocation();
    self::configureFieldsAndLedger();
  }
  public static function ensureLocation(): void {
    if (!StockLocationType::load('default')) StockLocationType::create(['id' => 'default', 'label' => 'Stan sklepu'])->save();
    $locations = \Drupal::entityTypeManager()->getStorage('commerce_stock_location')->loadByProperties(['name' => 'Tavariva — stan sklepu']);
    $location = $locations ? reset($locations) : StockLocation::create(['type' => 'default', 'name' => 'Tavariva — stan sklepu', 'status' => TRUE]);
    if ($location->isNew()) $location->save();
    \Drupal::state()->set('tv_inventory.location', (int) $location->id());
  }
  private static function configureFieldsAndLedger(): void {
    \Drupal::configFactory()->getEditable('commerce_stock.service_manager')->set('default_service_id', 'always_in_stock')->set('commerce_product_variation_default_service_id', 'local_stock')->set('stock_events_plugin_id', 'core_stock_events')->save();
    \Drupal::configFactory()->getEditable('commerce_stock.core_stock_events')->set('core_stock_events_order_complete_event_type', 'placed')->set('core_stock_events_order_cancel', TRUE)->set('core_stock_events_order_updates', TRUE)->save();
    $storage = FieldStorageConfig::loadByName('commerce_product_variation', 'field_stock');
    if (!$storage) { $storage = FieldStorageConfig::create(['entity_type' => 'commerce_product_variation', 'field_name' => 'field_stock', 'type' => 'commerce_stock_level', 'cardinality' => 1]); $storage->save(); }
    if (!FieldConfig::loadByName('commerce_product_variation', 'default', 'field_stock')) FieldConfig::create(['field_storage' => $storage, 'bundle' => 'default', 'label' => 'Zmiana stanu magazynowego', 'description' => 'Wpisz przyjęcie lub wydanie, np. 10 albo -2. Każda zmiana ma zapis w historii Commerce Stock.'])->save();
    $repository = \Drupal::service('entity_display.repository');
    $repository->getFormDisplay('commerce_product_variation', 'default', 'default')->removeComponent('field_stock_quantity')->setComponent('field_stock', ['type' => 'commerce_stock_level_simple_transaction', 'weight' => 9, 'settings' => ['step' => 1]])->save();
    if ($field = FieldConfig::loadByName('commerce_product_variation', 'default', 'field_stock_quantity')) $field->setDescription('Odczyt stanu Commerce Stock. Nie edytuj tego pola bezpośrednio; jest projekcją do list i indeksów.')->save();
    // Prime the native ledger once per variant. Re-running never replenishes sold stock.
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    $last = 0;
    do {
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', 'default')->condition('variation_id', $last, '>')->sort('variation_id')->range(0, 100)->execute();
      foreach ($storage->loadMultiple($ids) as $variant) {
        $last = (int) $variant->id();
        $exists = \Drupal::database()->select('commerce_stock_transaction', 't')->condition('entity_type', 'commerce_product_variation')->condition('entity_id', $variant->id())->countQuery()->execute()->fetchField();
        if (!$exists && !$variant->get('field_stock_quantity')->isEmpty()) Stock::setLevel($variant, max(0, (int) $variant->get('field_stock_quantity')->value), 'Migracja początkowego stanu Tavariva');
        elseif ($variant->get('field_stock_quantity')->isEmpty() || (int) $variant->get('field_stock_quantity')->value !== Stock::level($variant)) Stock::refresh($variant);
      }
      $storage->resetCache($ids);
    } while (count($ids) === 100);
  }
}
