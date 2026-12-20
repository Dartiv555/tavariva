<?php
namespace Drupal\tv_catalog;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
final class EditorialSetup {
  public static function install(): void {
    $repository = \Drupal::service('entity_display.repository');
    $form = $repository->getFormDisplay('commerce_product', 'default', 'default');
    foreach (['field_is_promotion' => 'Promocja', 'field_is_best_price' => 'Super cena', 'field_is_limited' => 'Oferta limitowana'] as $name => $label) {
      if (!$storage = FieldStorageConfig::loadByName('commerce_product', $name)) { $storage = FieldStorageConfig::create(['entity_type' => 'commerce_product', 'field_name' => $name, 'type' => 'boolean']); $storage->save(); }
      if (!FieldConfig::loadByName('commerce_product', 'default', $name)) FieldConfig::create(['field_storage' => $storage, 'bundle' => 'default', 'label' => $label, 'default_value' => [['value' => 0]]])->save();
      $form->setComponent($name, ['type' => 'boolean_checkbox', 'settings' => ['display_label' => TRUE]]);
    }
    $form->save();
    $variant = $repository->getFormDisplay('commerce_product_variation', 'default', 'default');
    if (!$variant->getComponent('uid')) $variant->setComponent('uid', ['type' => 'entity_reference_autocomplete']);
    if (!$variant->getComponent('created')) $variant->setComponent('created', ['type' => 'datetime_timestamp']);
    $variant->save();
  }
}
