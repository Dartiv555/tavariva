<?php

namespace Drupal\tv_checkout;

/** P24 signing rules; preserve JSON field order and integer types. */
final class P24Protocol {
  public static function sign(array $data): string { return hash('sha384', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)); }
  public static function minor(string $amount): int {
    $number = bcmul($amount, '100', 6);
    $integer = bcmul($amount, '100', 0);
    if (bccomp($number, $integer, 6) !== 0 || bccomp($integer, '0', 0) <= 0 || bccomp($integer, (string) PHP_INT_MAX, 0) > 0) { throw new \InvalidArgumentException('Invalid payment amount.'); }
    return (int) $integer;
  }
  public static function notification(array $data, string $crc): string {
    $signed = [];
    foreach (['merchantId', 'posId', 'sessionId', 'amount', 'originAmount', 'currency', 'orderId', 'methodId', 'statement'] as $key) {
      if (!array_key_exists($key, $data)) { throw new \InvalidArgumentException('Incomplete notification.'); }
      if (in_array($key, ['merchantId', 'posId', 'amount', 'originAmount', 'orderId', 'methodId'])) {
        if (!is_int($data[$key]) || $data[$key] < 0) { throw new \InvalidArgumentException('Invalid integer in notification.'); }
      }
      elseif (!is_string($data[$key])) { throw new \InvalidArgumentException('Invalid string in notification.'); }
      $signed[$key] = $data[$key];
    }
    return self::sign($signed + ['crc' => $crc]);
  }
}
