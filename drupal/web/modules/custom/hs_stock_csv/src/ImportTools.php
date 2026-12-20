<?php

namespace Drupal\hs_stock_csv;

use Drupal\commerce_price\Price;

/**
 * Shared stock and price validation for progressive imports.
 */
final class ImportTools {

  public static function priceSnapshot($variation): ?array {
    $price = $variation->getPrice();
    return $price ? ['number' => $price->getNumber(), 'currency_code' => $price->getCurrencyCode()] : NULL;
  }

  public static function formatPrice(?array $price): string {
    return $price ? $price['number'] . ' ' . $price['currency_code'] : 'Brak ceny';
  }

  public static function pricesEqual(?array $first, ?array $second): bool {
    if ($first === NULL || $second === NULL) {
      return $first === $second;
    }
    return $first['currency_code'] === $second['currency_code'] && (new Price($first['number'], $first['currency_code']))->equals(new Price($second['number'], $second['currency_code']));
  }

  public static function validatePrice($variation, array $price): void {
    $currency = \Drupal::entityTypeManager()->getStorage('commerce_currency')->load($price['currency_code']);
    if (!$currency || !$currency->status()) {
      throw new \InvalidArgumentException('Waluta nie istnieje lub jest wyłączona: ' . $price['currency_code']);
    }
    // Validate only the modified field; do not mutate the loaded variation.
    $candidate = clone $variation;
    $candidate->setPrice(new Price($price['number'], $price['currency_code']));
    $violations = $candidate->get('price')->validate();
    if (count($violations)) {
      throw new \InvalidArgumentException('Nieprawidłowa cena: ' . $violations[0]->getMessage());
    }
  }

  public static function checkVariation($variation, $location, $stock, $locations): void {
    if (!$variation || $stock->getService($variation)->getId() !== 'local_stock') {
      throw new \RuntimeException('Wariant musi korzystać z usługi Local stock.');
    }
    if (!isset($locations->loadEnabled($variation)[$location->id()])) {
      throw new \RuntimeException('Magazyn niedostępny dla SKU: ' . $variation->getSku());
    }
  }

  public static function level($variation, $location, $checker): int {
    $value = (float) $checker->getTotalStockLevel($variation, [$location]);
    $scaled = $value * 100;
    if (!is_finite($value) || abs($scaled - round($scaled)) > 0.00001 || abs($value) >= 1000000000) {
      throw new \RuntimeException('Stan SKU ma nieobsługiwaną precyzję lub zakres: ' . $variation->getSku());
    }
    return (int) round($scaled);
  }

}
