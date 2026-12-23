<?php

/** Enable Drupal's native field management without changing product values. */
\Drupal::service('module_installer')->install(['field_ui']);
\Drupal\tv_catalog\EditorialSetup::install();
\Drupal::service('router.builder')->rebuild();
foreach (['commerce_product' => 'commerce_product_type', 'commerce_product_variation' => 'commerce_product_variation_type'] as $type => $bundle) {
  echo $type . ': ' . \Drupal\Core\Url::fromRoute('entity.' . $type . '.field_ui_fields', [$bundle => 'default'])->toString() . "\n";
}
