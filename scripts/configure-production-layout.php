<?php

/** Prepare native storefront configuration without importing local fixtures. */
use Drupal\block\Entity\Block;
use Drupal\commerce_price\Entity\Currency;
use Drupal\Component\Serialization\Yaml;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\system\Entity\Menu;
use Drupal\views\Entity\View;

foreach (['tv_catalog', 'tv_catalog_facets', 'tv_menu', 'tv_admin_menu', 'tv_content', 'tv_support', 'tv_supplier_import', 'tv_inventory', 'help'] as $module) {
  if (!\Drupal::moduleHandler()->moduleExists($module)) {
    throw new \RuntimeException('Enable the required module first: ' . $module);
  }
}
$root = dirname(__DIR__);
$blockIds = [
  'tavariva_catalog_menu', 'tavariva_them_actions', 'tavariva_them_breadcrumb',
  'tavariva_them_cart', 'tavariva_them_content', 'tavariva_them_help',
  'tavariva_them_messages', 'tavariva_them_tabs', 'tavariva_them_title',
  'tavariva_admin_actions', 'tavariva_admin_breadcrumb', 'tavariva_admin_content',
  'tavariva_admin_help', 'tavariva_admin_messages', 'tavariva_admin_tabs',
  'tavariva_admin_title',
];
$blocks = [];
foreach ($blockIds as $id) {
  $blocks[$id] = Yaml::decode(file_get_contents($root . '/drupal/config/sync/block.block.' . $id . '.yml'));
  \Drupal::service('plugin.manager.block')->getDefinition($blocks[$id]['plugin']);
}

if (!ConfigurableLanguage::load('pl')) {
  ConfigurableLanguage::createFromLangcode('pl')->save();
}
if (!Currency::load('PLN')) {
  Currency::create(['currencyCode' => 'PLN', 'name' => 'Polish Zloty', 'numericCode' => '985', 'symbol' => 'zł', 'fractionDigits' => 2])->save();
}
foreach (['tv-catalog' => 'Kategorie produktów', 'tv-shortcuts' => 'Skróty sklepu'] as $id => $label) {
  if (!Menu::load($id)) {
    Menu::create(['id' => $id, 'label' => $label])->save();
  }
}
if (!\Drupal\taxonomy\Entity\Vocabulary::load('tv_categories') || !\Drupal\field\Entity\FieldConfig::loadByName('commerce_product', 'default', 'field_categories')) {
  \Drupal\tv_catalog\CatalogSetup::install();
}
if (!\Drupal\field\Entity\FieldConfig::loadByName('commerce_product', 'default', 'field_product_facts')) {
  \Drupal\tv_catalog\ProductStructureSetup::install();
}
require __DIR__ . '/configure-image-styles.php';
if (!View::load('tavariva_catalog')) {
  \Drupal\tv_catalog\SearchSetup::install();
  \Drupal\tv_catalog_facets\FacetSetup::install();
}
elseif (!View::load('tavariva_catalog')->status()) {
  View::load('tavariva_catalog')->enable()->save();
}
$categories = \Drupal\tv_catalog\CategoryTree::run(TRUE);
\Drupal\tv_catalog\CatalogPagerSetup::install();
echo 'Categories: ' . json_encode($categories['summary'], JSON_UNESCAPED_UNICODE) . PHP_EOL;
foreach ($categories['conflicts'] as $conflict) {
  echo 'Category conflict requiring review: ' . $conflict . PHP_EOL;
}
\Drupal\tv_content\TextFormatSetup::install();
if (!\Drupal\node\Entity\NodeType::load('tv_information')) {
  \Drupal\tv_content\ContentSetup::install();
}
else {
  \Drupal\tv_content\ContentSetup::pages();
}
\Drupal\tv_supplier_import\ImportSetup::install();
if (!\Drupal\field\Entity\FieldConfig::loadByName('commerce_product_variation', 'default', 'field_stock')) {
  \Drupal\tv_inventory\InventorySetup::install();
}
else {
  \Drupal\tv_inventory\InventorySetup::ensureLocation();
}

\Drupal::service('theme_installer')->install(['tavariva_them', 'tavariva_admin']);
$created = 0;
foreach ($blocks as $id => $data) {
  if (!Block::load($id)) {
    // Generate this site's UUIDs; never import local content or dependencies.
    unset($data['uuid'], $data['_core'], $data['dependencies']);
    Block::create($data)->save();
    $created++;
  }
}
if ($legacyMenu = Block::load('tavariva_them_menu')) {
  $legacyMenu->disable()->save();
}
\Drupal\tv_catalog\StorefrontSetup::install();
\Drupal::configFactory()->getEditable('system.theme')->set('default', 'tavariva_them')->set('admin', 'tavariva_admin')->save();
\Drupal::configFactory()->getEditable('system.site')->set('name', 'Tavariva')->set('default_langcode', 'pl')->set('page.front', \Drupal::moduleHandler()->moduleExists('tv_merchandising') ? '/start' : '/katalog')->save();
\Drupal::configFactory()->getEditable('system.date')->set('timezone.default', 'Europe/Warsaw')->set('country.default', 'PL')->save();
foreach (['anonymous', 'authenticated'] as $roleId) {
  $role = \Drupal\user\Entity\Role::load($roleId);
  foreach (['access content', 'view commerce_product', 'view media', 'access checkout', 'view commerce_shipping_method', 'use klaro'] as $permission) {
    $role->grantPermission($permission);
  }
  $role->save();
}
\Drupal::service('router.builder')->rebuild();
echo "Layout ready. New blocks: $created.\n";
$stores = \Drupal::entityTypeManager()->getStorage('commerce_store')->getQuery()->accessCheck(FALSE)->count()->execute();
echo 'Commerce stores: ' . $stores . PHP_EOL;
if (!$stores) {
  echo "NEXT: create a store with the real seller address and contact email at /admin/commerce/config/stores.\n";
}
echo "NEXT: configure the Hydrostrefa source at /admin/commerce/suppliers (store, Bearer key and import settings).\n";
echo "No products, seller addresses, payment gateways or API credentials were copied from local fixtures.\n";
