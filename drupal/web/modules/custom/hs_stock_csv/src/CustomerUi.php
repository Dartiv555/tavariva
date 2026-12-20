<?php

namespace Drupal\hs_stock_csv;

use Drupal\Core\Url;

/**
 * Scoped customer UI components, inheriting the store's typography and colors.
 */
final class CustomerUi {

  public static function attributes(): array { return ['class' => ['hs-customer']]; }

  public static function heading(string $title, string $description, string $eyebrow = 'Strefa partnera'): array {
    return ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__heading']],
      'eyebrow' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => $eyebrow, '#attributes' => ['class' => ['hs-customer__eyebrow']]],
      'title' => ['#type' => 'html_tag', '#tag' => 'h2', '#value' => $title, '#attributes' => ['class' => ['hs-customer__title']]],
      'description' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => $description, '#attributes' => ['class' => ['hs-customer__lead']]],
    ];
  }

  public static function link(string $title, string $route, bool $primary = FALSE): array {
    return ['#type' => 'link', '#title' => $title, '#url' => Url::fromRoute($route), '#attributes' => ['class' => ['hs-customer__button', $primary ? 'hs-customer__button--primary' : 'hs-customer__button--secondary']]];
  }

  public static function money(string $number, string $currency): string {
    return (string) \Drupal::service('commerce_price.currency_formatter')->format($number, $currency);
  }

  public static function copyButton(string $source, string $title): array {
    return ['#type' => 'html_tag', '#tag' => 'button', '#value' => $title, '#attributes' => ['type' => 'button', 'class' => ['hs-customer__button', 'hs-customer__button--secondary'], 'data-hs-copy' => $source]];
  }

  public static function copyStatus(): array {
    return ['#type' => 'html_tag', '#tag' => 'p', '#value' => '', '#attributes' => ['class' => ['hs-customer__copy-status'], 'data-hs-copy-status' => '1', 'role' => 'status', 'aria-live' => 'polite']];
  }

  public static function httpHeaders(): array {
    $headers = [];
    foreach (CustomerPrices::headers() as $key => $value) { $headers[] = [$key, $value, TRUE]; }
    return $headers;
  }

}
