<?php

namespace Drupal\hs_stock_csv;

use Drupal\commerce\Context;
use Drupal\commerce_price\Calculator;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Customer-only gross price data using Commerce Pricelist's eligibility rules.
 */
final class CustomerPrices {

  public static function account() {
    $uid = \Drupal::currentUser()->id();
    $account = $uid ? \Drupal::entityTypeManager()->getStorage('user')->load($uid) : NULL;
    if (!CustomerApiKeys::allowed($account)) {
      throw new AccessDeniedHttpException('Brak dostępu do własnego cennika.');
    }
    return $account;
  }

  public static function store() {
    $config = \Drupal::config('hs_stock_csv.customer_feed');
    $id = $config->get('store_id');
    if (!$config->get('enabled') || !$config->get('gross_confirmed') || !$id || !\Drupal::moduleHandler()->moduleExists('commerce_pricelist')) {
      throw new AccessDeniedHttpException('Udostępnianie cennika nie jest włączone lub skonfigurowane.');
    }
    $store = \Drupal::entityTypeManager()->getStorage('commerce_store')->load($id);
    if (!$store) {
      throw new AccessDeniedHttpException('Sklep cennika jest niedostępny.');
    }
    return $store;
  }

  /**
   * Never fall back to another group's or an unrestricted price list.
   */
  public static function purchasePrice($variation, $account, $store, $repository = NULL, ?array &$loaded_ids = NULL) {
    $context = new Context($account, $store);
    // Repository checks active status, dates, store, customers and roles.
    $items = ($repository ?? \Drupal::service('commerce_pricelist.repository'))->loadItems($variation, $context);
    $eligible = [];
    foreach ($items as $item) {
      if ($loaded_ids !== NULL) {
        $loaded_ids[$item->id()] = TRUE;
      }
      if (!$item->isEnabled() || Calculator::compare($item->getQuantity(), '1') !== 0 || !$item->getPrice()) {
        continue;
      }
      $list = $item->getPriceList();
      if (!$list || !$list->isEnabled()) {
        continue;
      }
      $customers = array_map(static fn($customer) => (string) $customer->id(), $list->getCustomers());
      $roles = $list->getCustomerRoles();
      // Also recheck the customer/group constraints explicitly (AND semantics).
      if (($customers && !in_array((string) $account->id(), $customers, TRUE)) || ($roles && !array_intersect($roles, $account->getRoles())) || (!$customers && !$roles)) {
        continue;
      }
      $eligible[] = ['item' => $item, 'list' => $list];
    }
    usort($eligible, static fn($a, $b) => ($a['list']->getWeight() <=> $b['list']->getWeight()) ?: ((int) $b['list']->id() <=> (int) $a['list']->id()));
    if (!$eligible) {
      return NULL;
    }
    if (isset($eligible[1]) && (string) $eligible[0]['list']->id() === (string) $eligible[1]['list']->id()) {
      throw new \RuntimeException('Niejednoznaczna cena grupowa SKU: ' . $variation->getSku());
    }
    return $eligible[0]['item']->getPrice();
  }

  public static function query($store, string $sku = '') {
    $query = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->getQuery()->accessCheck(FALSE)
      ->condition('status', TRUE)->condition('product_id.entity.status', TRUE)
      ->condition('product_id.entity.stores.target_id', $store->id())->sort('variation_id');
    if ($sku !== '') {
      $query->condition('sku', $sku, 'CONTAINS');
    }
    return $query;
  }

  public static function row($variation, $account, $store, $repository = NULL, ?array &$loaded_ids = NULL): ?array {
    $product = $variation->getProduct();
    if (!$variation->isPublished() || !$product || !$product->isPublished() || !in_array((string) $store->id(), array_map('strval', $product->getStoreIds()), TRUE) || !$variation->access('view', $account) || !$product->access('view', $account)) {
      return NULL;
    }
    $purchase = self::purchasePrice($variation, $account, $store, $repository, $loaded_ids);
    $sale = $variation->getPrice();
    // Only export a product with an actual price in this customer's group.
    if (!$purchase || !$sale) {
      return NULL;
    }
    $quantity = '';
    $stock = \Drupal::service('commerce_stock.service_manager')->getService($variation);
    try {
      if ($stock?->getId() === 'local_stock') {
        $locations = $stock->getConfiguration()->getAvailabilityLocations(new Context($account, $store), $variation);
        $level = $locations ? $stock->getStockChecker()->getTotalStockLevel($variation, $locations) : NULL;
        if (is_numeric($level) && is_finite((float) $level)) {
          $quantity = (string) max(0, floor((float) $level));
        }
      }
    }
    catch (\Exception $e) {
      // Missing stock configuration must not fabricate a quantity.
    }
    // Amounts are already gross as confirmed in feed settings; no tax guessing.
    return [$variation->getSku(), $variation->getTitle(), $purchase->getNumber(), $purchase->getCurrencyCode(), $sale->getNumber(), $sale->getCurrencyCode(), $quantity, VariantImage::url($variation, $account)];
  }

  public static function columns(): array {
    return ['sku', 'nazwa', 'cena_zakupu_brutto', 'waluta_zakupu', 'cena_sprzedazy_brutto', 'waluta_sprzedazy', 'stock', 'image_url'];
  }

  public static function headers(): array {
    return ['Cache-Control' => 'private, no-store, max-age=0', 'Pragma' => 'no-cache', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer', 'X-Content-Type-Options' => 'nosniff', 'Vary' => 'Cookie, Authorization'];
  }

}
