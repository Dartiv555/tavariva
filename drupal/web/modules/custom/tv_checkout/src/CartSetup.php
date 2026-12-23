<?php

namespace Drupal\tv_checkout;

use Drupal\Core\Entity\Entity\EntityFormMode;
use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\views\Entity\View;

/** Restore native Commerce form modes without importing demo configuration. */
final class CartSetup {
  public static function install(): void {
    if (!EntityFormMode::load('commerce_order_item.add_to_cart')) {
      EntityFormMode::create(['id' => 'commerce_order_item.add_to_cart', 'targetEntityType' => 'commerce_order_item', 'label' => 'Dodawanie do koszyka'])->save();
    }
    if (!EntityViewMode::load('commerce_product_variation.cart')) {
      EntityViewMode::create(['id' => 'commerce_product_variation.cart', 'targetEntityType' => 'commerce_product_variation', 'label' => 'Koszyk'])->save();
    }
    $repository = \Drupal::service('entity_display.repository');
    $form = $repository->getFormDisplay('commerce_order_item', 'default', 'add_to_cart');
    $form->setStatus(TRUE)->setComponent('purchased_entity', ['type' => 'commerce_product_variation_attributes', 'weight' => 0, 'settings' => ['hide_single' => TRUE]])
      ->setComponent('quantity', ['type' => 'commerce_quantity', 'weight' => 5, 'settings' => ['step' => '1']]);
    foreach (['unit_price', 'total_price', 'created', 'status', 'uid', 'adjustments'] as $name) $form->removeComponent($name);
    $form->save();
    $cart = $repository->getViewDisplay('commerce_product_variation', 'default', 'cart');
    foreach (array_keys($cart->getComponents()) as $name) $cart->removeComponent($name);
    $cart->setStatus(TRUE)->setComponent('product_id', ['type' => 'entity_reference_label', 'label' => 'hidden', 'settings' => ['link' => TRUE]])->save();
    \Drupal::service('plugin.manager.field.formatter')->clearCachedDefinitions();
    foreach (['commerce_cart_form', 'commerce_cart_block'] as $id) {
      if (!$view = View::load($id)) continue;
      $displays = $view->get('display');
      $options = &$displays['default']['display_options'];
      $options['title'] = 'Twój koszyk';
      foreach (['purchased_entity' => 'Produkt', 'unit_price__number' => 'Cena za sztukę', 'edit_quantity' => 'Ilość', 'remove_button' => 'Usuń', 'total_price__number' => 'Wartość'] as $field => $label) {
        if (isset($options['fields'][$field])) $options['fields'][$field]['label'] = $label;
      }
      if (isset($options['fields']['purchased_entity'])) {
        $options['fields']['purchased_entity']['type'] = 'tv_cart_item';
        $options['fields']['purchased_entity']['settings'] = [];
      }
      $view->set('display', $displays)->save();
    }
  }
}
