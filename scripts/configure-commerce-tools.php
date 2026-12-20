<?php
/** Idempotent content/data bootstrap after installation or configuration import. */
if(\Drupal::moduleHandler()->moduleExists('tv_inventory')){
  if(!\Drupal::state()->get('tv_inventory.bootstrap_after_seed')){\Drupal\tv_inventory\InventorySetup::install();\Drupal::state()->set('tv_inventory.bootstrap_after_seed',TRUE);}
  else \Drupal\tv_inventory\InventorySetup::ensureLocation();
}
if(\Drupal::moduleHandler()->moduleExists('tv_content'))\Drupal\tv_content\ContentSetup::pages();
if(\Drupal::moduleHandler()->moduleExists('tv_service_forms'))\Drupal\tv_service_forms\FormsSetup::install();
if(\Drupal::moduleHandler()->moduleExists('tv_marketplace'))\Drupal\tv_marketplace\Registry::initialize();
echo "Commerce tools: stock ledger, information pages and customer Webforms ready.\n";
