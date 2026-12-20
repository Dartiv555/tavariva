<?php

$rows = \Drupal::database()->select('tv_support_submission', 's')->fields('s')->condition('email', 'test-support@tavariva.local')->orderBy('id', 'DESC')->range(0, 2)->execute()->fetchAll();
if (count($rows) !== 2) { throw new RuntimeException('Run the browser form test first.'); }
$mail = \Drupal::state()->get('system.test_mail_collector', []);
foreach ($rows as $row) {
  if (!$row->confirmed || !$row->reference || !$row->created) { throw new RuntimeException('Submission not confirmed.'); }
  $found = FALSE;
  foreach ($mail as $message) {
    if (($message['to'] ?? '') === $row->email && str_contains(implode("\n", (array) ($message['body'] ?? [])), $row->reference) && str_contains(implode("\n", (array) ($message['body'] ?? [])), 'Test formularza:')) { $found = TRUE; break; }
  }
  if (!$found) { throw new RuntimeException('Durable confirmation copy missing.'); }
  echo "PASS persisted {$row->kind}, reference, timestamp and confirmation containing a copy of the message\n";
}
if (!\Drupal\tv_support\CompanyRegistry::validNip('7292615403') || \Drupal\tv_support\CompanyRegistry::validNip('7292615404')) { throw new RuntimeException('NIP validation failed.'); }
echo "PASS NIP checksum validation\n";
