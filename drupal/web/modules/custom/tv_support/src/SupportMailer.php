<?php

namespace Drupal\tv_support;

final class SupportMailer {
  public function send(int $id, bool $customer): void {
    $lock = \Drupal::lock();
    $name = 'tv_support_mail:' . $id . ':' . (int) $customer;
    if (!$lock->acquire($name, 60)) { throw new \RuntimeException('Confirmation is already being processed.'); }
    try { $this->deliver($id, $customer); }
    finally { $lock->release($name); }
  }
  private function deliver(int $id, bool $customer): void {
    $row = \Drupal::database()->select('tv_support_submission', 's')->fields('s')->condition('id', $id)->execute()->fetchAssoc();
    if (!$row || ($customer && $row['confirmed'])) { return; }
    $recipient = $customer ? $row['email'] : \Drupal::config('tv_support.settings')->get('email');
    if (!$recipient) { throw new \RuntimeException('Customer-service recipient not configured.'); }
    $date = gmdate('Y-m-d H:i:s', (int) $row['created']) . ' UTC';
    $params = ['subject' => 'Tavariva — ' . ($customer ? 'potwierdzenie otrzymania zgłoszenia ' : 'nowe zgłoszenie ') . $row['reference'], 'body' => "Potwierdzamy otrzymanie zgłoszenia.\nNumer: {$row['reference']}\nData otrzymania: $date\nImię i nazwisko: {$row['name']}\nE-mail: {$row['email']}\nTemat: {$row['subject']}\n\n{$row['message']}\n\nSprzedawca: " . \Drupal::config('tv_support.settings')->get('seller_name')];
    $result = \Drupal::service('plugin.manager.mail')->mail('tv_support', 'submission', $recipient, 'pl', $params);
    if (empty($result['result'])) { throw new \RuntimeException('Confirmation delivery failed.'); }
    if ($customer) { \Drupal::database()->update('tv_support_submission')->fields(['confirmed' => \Drupal::time()->getCurrentTime()])->condition('id', $id)->execute(); }
  }
}
