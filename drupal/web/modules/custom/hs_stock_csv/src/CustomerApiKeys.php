<?php

namespace Drupal\hs_stock_csv;

/**
 * One revocable, hashed API key per customer; keys are never stored in config.
 */
final class CustomerApiKeys {

  public const PERMISSION = 'access own customer prices';

  public static function allowed($account): bool {
    return $account && (int) $account->id() > 0 && $account->isActive() && $account->hasPermission(self::PERMISSION);
  }

  public static function metadata(int $uid): ?array {
    return \Drupal::keyValue('hs_stock_csv.api_users')->get((string) $uid);
  }

  public static function rotate($account): string {
    if (!self::allowed($account)) {
      throw new \RuntimeException('Brak dostępu do klucza API.');
    }
    $uid = (int) $account->id();
    $lock = \Drupal::lock();
    $name = 'hs_stock_csv.api_key.' . $uid;
    if (!$lock->acquire($name, 30.0)) {
      throw new \RuntimeException('Trwa zmiana klucza. Spróbuj ponownie.');
    }
    $transaction = NULL;
    try {
      $transaction = \Drupal::database()->startTransaction();
      self::delete($uid);
      $key = bin2hex(random_bytes(32));
      $digest = hash('sha256', $key);
      \Drupal::keyValue('hs_stock_csv.api_keys')->set($digest, $uid);
      \Drupal::keyValue('hs_stock_csv.api_users')->set((string) $uid, ['digest' => $digest, 'created' => time()]);
      $transaction = NULL;
      return $key;
    }
    catch (\Throwable $e) {
      if ($transaction) {
        $transaction->rollBack();
      }
      throw $e;
    }
    finally {
      $lock->release($name);
    }
  }

  public static function revoke(int $uid): void {
    $lock = \Drupal::lock();
    $name = 'hs_stock_csv.api_key.' . $uid;
    if (!$lock->acquire($name, 30.0)) {
      throw new \RuntimeException('Trwa zmiana klucza. Spróbuj ponownie.');
    }
    try {
      self::delete($uid);
    }
    finally {
      $lock->release($name);
    }
  }

  private static function delete(int $uid): void {
    $old = self::metadata($uid);
    if ($old) {
      \Drupal::keyValue('hs_stock_csv.api_keys')->delete($old['digest']);
    }
    \Drupal::keyValue('hs_stock_csv.api_users')->delete((string) $uid);
  }

  public static function authenticate(string $key) {
    if (!preg_match('/^[a-f0-9]{64}$/D', $key)) {
      return NULL;
    }
    $digest = hash('sha256', $key);
    $uid = \Drupal::keyValue('hs_stock_csv.api_keys')->get($digest);
    if (!$uid) {
      return NULL;
    }
    $metadata = self::metadata((int) $uid);
    if (!$metadata || !hash_equals($metadata['digest'], $digest)) {
      return NULL;
    }
    $account = \Drupal::entityTypeManager()->getStorage('user')->load($uid);
    return self::allowed($account) ? $account : NULL;
  }

}
