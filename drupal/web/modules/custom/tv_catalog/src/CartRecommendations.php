<?php
namespace Drupal\tv_catalog;

/** Bounded, owner-specific recommendations using declared product relations. */
final class CartRecommendations {
  public static function build(): array {
    $settings = \Drupal::config('tv_catalog.recommendations');
    if ($settings->get('enabled') === FALSE || !\Drupal::moduleHandler()->moduleExists('tv_inventory')) { return []; }
    $store = \Drupal::service('commerce_store.current_store')->getStore();
    if (!$store) return [];
    $carts = array_filter(\Drupal::service('commerce_cart.cart_provider')->getCarts(NULL, $store), static fn($cart) => $cart->hasItems());
    // Never mix separate carts, stores or another customer's checkout order.
    if (count($carts) !== 1) return [];
    $cart = reset($carts);
    $inCart = $related = $categories = [];
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    foreach ($cart->getItems() as $item) {
      $variation = $item->getPurchasedEntity();
      if (!$variation instanceof \Drupal\commerce_product\Entity\ProductVariationInterface || !$product = $variation->getProduct()) { continue; }
      $inCart[$product->id()] = $product->id();
      if (count($inCart) <= 20) {
        if ($product->hasField('field_related_products') && $product->get('field_related_products')->access('view')) { foreach (array_slice($product->get('field_related_products')->getValue(), 0, 12) as $reference) { $related[$reference['target_id']] = $reference['target_id']; } }
        if ($product->hasField('field_categories') && $product->get('field_categories')->access('view')) {
          $assigned = array_column($product->get('field_categories')->getValue(), 'target_id', 'target_id');
          $deepest = $assigned;
          foreach ($assigned as $tid) {
            foreach ($terms->loadAllParents($tid) as $parent) {
              if ((string) $parent->id() !== (string) $tid) unset($deepest[$parent->id()]);
            }
          }
          // Root departments alone are too broad to imply a useful relation.
          foreach ($terms->loadMultiple($deepest) as $term) {
            if (!$term->get('parent')->isEmpty() && $term->get('parent')->target_id) $categories[$term->id()] = $term->id();
          }
        }
      }
    }
    if (!$inCart) { return []; }
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product');
    $candidates = array_slice(array_diff($related, $inCart), 0, 40, TRUE);
    if ($categories && $settings->get('fallback') !== FALSE) {
      $groups = [];
      foreach (array_slice($categories, 0, 8) as $tid) {
        $groups[] = array_values($storage->getQuery()->accessCheck(TRUE)->condition('status', 1)->condition('type', 'default')->condition('stores.target_id', $store->id())->condition('product_id', $inCart, 'NOT IN')->condition('field_categories.target_id', $tid)->condition('variations.entity.status', 1)->condition('variations.entity.field_stock_quantity.value', 0, '>')->sort('changed', 'DESC')->range(0, 12)->execute());
      }
      // Round-robin categories so a mixed cart gets a balanced selection.
      for ($i = 0; $i < 12; $i++) foreach ($groups as $ids) if (isset($ids[$i])) $candidates[$ids[$i]] = $ids[$i];
    }
    $limit = max(2, min(6, (int) ($settings->get('limit') ?: 4)));
    $cards = [];
    foreach ($storage->loadMultiple($candidates) as $product) {
      if ($product->bundle() !== 'default' || !$product->isPublished() || !$product->access('view') || isset($inCart[$product->id()])) { continue; }
      if (!in_array($store->id(), $product->getStoreIds())) continue;
      $enabled = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadEnabled($product);
      $variation = NULL;
      foreach ($enabled as $candidate) {
        if ($candidate->access('view') && $candidate->getPrice() && \Drupal\tv_inventory\Stock::level($candidate) > 0) { $variation = $candidate; break; }
      }
      if (!$variation) continue;
      $card = ['product' => \Drupal::entityTypeManager()->getViewBuilder('commerce_product')->view($product, 'tv_card')];
      $card['product']['#tv_matching_variation'] = $variation->id();
      // Only offer quick add when there is a single unambiguous enabled variant.
      if (count($enabled) === 1) {
        $card['form'] = ['#lazy_builder' => ['commerce_product.lazy_builders:addToCartForm', [$product->id(), 'tv_card', TRUE, $product->language()->getId()]], '#create_placeholder' => TRUE];
      }
      $cards[] = $card;
      if (count($cards) >= $limit) { break; }
    }
    if (!$cards) { return []; }
    return ['#theme' => 'tv_cart_recommendations', '#cards' => $cards, '#cart_id' => $cart->id(), '#heading' => $settings->get('heading') ?: t('Dobierz do zamówienia'), '#cache' => ['max-age' => 0, 'contexts' => ['user', 'session'], 'tags' => array_merge($cart->getCacheTags(), ['config:tv_catalog.recommendations'])]];
  }
}
