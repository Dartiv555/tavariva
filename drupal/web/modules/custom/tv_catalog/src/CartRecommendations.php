<?php
namespace Drupal\tv_catalog;

/** Bounded, owner-specific recommendations using declared product relations. */
final class CartRecommendations {
  public static function build(): array {
    $settings = \Drupal::config('tv_catalog.recommendations');
    if ($settings->get('enabled') === FALSE) { return []; }
    $inCart = $related = $categories = [];
    foreach (\Drupal::service('commerce_cart.cart_provider')->getCarts() as $cart) {
      foreach ($cart->getItems() as $item) {
        $variation = $item->getPurchasedEntity();
        if (!$variation instanceof \Drupal\commerce_product\Entity\ProductVariationInterface || !$product = $variation->getProduct()) { continue; }
        $inCart[$product->id()] = $product->id();
        if (count($inCart) <= 20) {
          if ($product->hasField('field_related_products') && $product->get('field_related_products')->access('view')) { foreach (array_slice($product->get('field_related_products')->getValue(), 0, 12) as $reference) { $related[$reference['target_id']] = $reference['target_id']; } }
          if ($product->hasField('field_categories') && $product->get('field_categories')->access('view')) { foreach (array_slice($product->get('field_categories')->getValue(), 0, 8) as $reference) { $categories[$reference['target_id']] = $reference['target_id']; } }
        }
      }
    }
    if (!$inCart) { return []; }
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product');
    $candidates = array_slice(array_diff($related, $inCart), 0, 40, TRUE);
    if ($categories) {
      $ids = $storage->getQuery()->accessCheck(TRUE)->condition('status', 1)->condition('type', 'default')->condition('product_id', $inCart, 'NOT IN')->condition('field_categories.target_id', array_slice($categories, 0, 16), 'IN')->sort('changed', 'DESC')->range(0, 36)->execute();
      $candidates += $ids;
    }
    if ($settings->get('fallback') !== FALSE) {
      $ids = $storage->getQuery()->accessCheck(TRUE)->condition('status', 1)->condition('type', 'default')->condition('product_id', $inCart, 'NOT IN')->sort('changed', 'DESC')->range(0, 36)->execute();
      $candidates += $ids;
    }
    $limit = max(2, min(6, (int) ($settings->get('limit') ?: 4)));
    $cards = [];
    foreach ($storage->loadMultiple($candidates) as $product) {
      if ($product->bundle() !== 'default' || !$product->isPublished() || !$product->access('view') || isset($inCart[$product->id()])) { continue; }
      $variation = $product->getDefaultVariation();
      if (!$variation || !$variation->isPublished() || !$variation->access('view') || !$variation->getPrice()) { continue; }
      if (!$variation->hasField('field_stock_quantity') || !$variation->get('field_stock_quantity')->access('view') || $variation->get('field_stock_quantity')->isEmpty() || (float) $variation->get('field_stock_quantity')->value <= 0) { continue; }
      $card = ['product' => \Drupal::entityTypeManager()->getViewBuilder('commerce_product')->view($product, 'tv_card')];
      // Only offer quick add when there is a single unambiguous enabled variant.
      $enabled = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadEnabled($product);
      if (count($enabled) === 1) {
        $card['form'] = ['#lazy_builder' => ['commerce_product.lazy_builders:addToCartForm', [$product->id(), 'tv_card', TRUE, $product->language()->getId()]], '#create_placeholder' => TRUE];
      }
      $cards[] = $card;
      if (count($cards) >= $limit) { break; }
    }
    if (!$cards) { return []; }
    return ['#theme' => 'tv_cart_recommendations', '#cards' => $cards, '#heading' => $settings->get('heading') ?: t('Dobierz do zamówienia'), '#cache' => ['max-age' => 0, 'contexts' => ['user', 'session'], 'tags' => ['config:tv_catalog.recommendations']]];
  }
}
