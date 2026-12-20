<?php

/** Local test fixtures. Run with scripts/drush.ps1 php:script scripts/seed-local.php. */
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_price\Entity\Currency;
use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_store\Entity\Store;
use Drupal\block\Entity\Block;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\views\Entity\View;

if (\Drupal::database()->driver() !== 'sqlite' || !str_contains(\Drupal::database()->getConnectionOptions()['database'], '/.local/')) {
  throw new \RuntimeException('Test fixtures may only run against the local SQLite database.');
}
if (!ConfigurableLanguage::load('pl')) {
  ConfigurableLanguage::createFromLangcode('pl')->save();
}
\Drupal::configFactory()->getEditable('system.site')->set('default_langcode', 'pl')->set('page.front', '/katalog')->save();
\Drupal::configFactory()->getEditable('system.date')->set('timezone.default', 'Europe/Warsaw')->set('country.default', 'PL')->save();
\Drupal::configFactory()->getEditable('locale.settings')->set('translation.use_source', 'local')->save();
\Drupal::configFactory()->getEditable('user.settings')->set('register', 'visitors')->set('verify_mail', TRUE)->save();
if ($admin = \Drupal\user\Entity\User::load(1)) {
  $admin->set('preferred_langcode', 'pl')->set('preferred_admin_langcode', 'pl')->save();
}
if (!Currency::load('PLN')) {
  Currency::create(['currencyCode' => 'PLN', 'name' => 'Polish Zloty', 'numericCode' => '985', 'symbol' => 'zł', 'fractionDigits' => 2])->save();
}
$stores = \Drupal::entityTypeManager()->getStorage('commerce_store')->loadByProperties(['name' => 'Tavariva — sklep testowy']);
$store = $stores ? reset($stores) : Store::create([
  'type' => 'online', 'uid' => 1, 'name' => 'Tavariva — sklep testowy',
  'mail' => 'sklep@tavariva.local', 'default_currency' => 'PLN',
  'timezone' => 'Europe/Warsaw', 'billing_countries' => ['PL'], 'is_default' => TRUE,
  'address' => ['country_code' => 'PL', 'locality' => 'Warszawa', 'postal_code' => '00-001', 'address_line1' => 'Testowa 1'],
]);
$store->save();
if (!PaymentGateway::load('local_test')) {
  PaymentGateway::create([
    'id' => 'local_test', 'label' => 'Płatność testowa — bez obciążenia',
    'plugin' => 'example_onsite', 'configuration' => ['mode' => 'test', 'api_key' => 'local-test-only', 'display_label' => 'Płatność testowa'],
    'status' => TRUE,
  ])->save();
}
foreach ([
  ['TV-TEST-001', 'Słuchawki bezprzewodowe — produkt testowy', '499.00'],
  ['TV-TEST-002', 'Ekspres do kawy — produkt testowy', '899.00'],
  ['TV-TEST-003', 'Lampka biurkowa — produkt testowy', '129.00'],
] as [$sku, $title, $price]) {
  $existing = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadByProperties(['sku' => $sku]);
  if ($existing) { continue; }
  $variation = ProductVariation::create(['type' => 'default', 'sku' => $sku, 'status' => TRUE, 'price' => ['number' => $price, 'currency_code' => 'PLN']]);
  $variation->save();
  Product::create([
    'type' => 'default', 'title' => $title, 'status' => TRUE, 'uid' => 1,
    'stores' => [$store], 'variations' => [$variation], 'langcode' => 'pl',
    'body' => ['value' => 'Przykładowy produkt do testowania koszyka i zamówień Tavariva.', 'format' => 'plain_text'],
  ])->save();
}
if (!View::load('tavariva_catalog')) {
  View::create([
    'id' => 'tavariva_catalog', 'label' => 'Katalog Tavariva', 'status' => TRUE,
    'base_table' => 'commerce_product_field_data', 'base_field' => 'product_id',
    'display' => [
      'default' => ['id' => 'default', 'display_title' => 'Domyślny', 'display_plugin' => 'default', 'position' => 0, 'display_options' => [
        'title' => 'Katalog produktów',
        'access' => ['type' => 'perm', 'options' => ['perm' => 'view commerce_product']],
        'cache' => ['type' => 'tag'],
        'query' => ['type' => 'views_query'],
        'pager' => ['type' => 'mini', 'options' => ['items_per_page' => 12]],
        'style' => ['type' => 'default', 'options' => ['row_class' => 'tv-product-grid__item']],
        'row' => ['type' => 'entity:commerce_product', 'options' => ['view_mode' => 'default']],
        'filters' => ['status' => ['id' => 'status', 'table' => 'commerce_product_field_data', 'field' => 'status', 'value' => '1', 'entity_type' => 'commerce_product', 'entity_field' => 'status', 'plugin_id' => 'boolean']],
      ]],
      'page_1' => ['id' => 'page_1', 'display_title' => 'Katalog', 'display_plugin' => 'page', 'position' => 1, 'display_options' => ['path' => 'katalog']],
    ],
  ])->save();
}
// Replace the generic main menu block with Tavariva's catalog block.
if ($main = Block::load('tavariva_them_menu')) { $main->disable()->save(); }
if (!Block::load('tavariva_catalog_menu')) {
  Block::create([
    'id' => 'tavariva_catalog_menu', 'theme' => 'tavariva_them', 'region' => 'primary_menu',
    'plugin' => 'tv_menu_catalog', 'weight' => 0, 'status' => TRUE,
    'settings' => ['id' => 'tv_menu_catalog', 'label' => 'Katalog', 'label_display' => FALSE, 'provider' => 'tv_menu'],
  ])->save();
}
$links = \Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'tv-catalog']);
if (!$links) {
  MenuLinkContent::create(['title' => 'Produkty', 'menu_name' => 'tv-catalog', 'link' => ['uri' => 'internal:/katalog'], 'expanded' => TRUE])->save();
}
$projectRoot = dirname(DRUPAL_ROOT, 2);
foreach ([
  $projectRoot . '/.local/drupal.pl.po',
  DRUPAL_ROOT . '/themes/custom/tavariva_them/translations/tavariva_them.pl.po',
  DRUPAL_ROOT . '/themes/custom/tavariva_admin/translations/tavariva_admin.pl.po',
  DRUPAL_ROOT . '/modules/custom/tv_auth/translations/tv_auth.pl.po',
] as $translation) {
  if (is_file($translation)) {
    \Drupal\locale\Gettext::fileToDatabase((object) ['uri' => $translation, 'langcode' => 'pl'], [
      'overwrite_options' => ['not_customized' => TRUE, 'customized' => TRUE],
    ]);
  }
}
echo "Local fixtures ready: PLN store, 3 products, /katalog, test payment gateway.\n";
