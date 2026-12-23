<?php

namespace Drupal\tv_catalog;

use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\Url;
use Drupal\commerce_product\Entity\Product;

/** Use the native product route to process recommendation form submissions. */
final class CartRecommendationForm implements TrustedCallbackInterface {
  public static function build($product_id, $langcode): array {
    $product = Product::load($product_id);
    if (!$product || !$product->isPublished() || !$product->access('view')) return [];
    $form = \Drupal::service('commerce_product.lazy_builders')->addToCartForm($product_id, 'tv_card', TRUE, $langcode);
    // The cart page renders recommendations late in preprocessing. Submit to
    // the product controller so Commerce always processes its native form,
    // even if the recommendation list changes before the POST is rendered.
    $form['#action'] = $product->toUrl('canonical', ['query' => ['destination' => Url::fromRoute('commerce_cart.page')->toString()]])->toString();
    return $form;
  }

  public static function trustedCallbacks(): array {
    return ['build'];
  }
}
