<?php

/** Fill missing seller details supplied by the owner; retain document status. */
$config = \Drupal::configFactory()->getEditable('tv_support.settings');
if (preg_replace('/\D/', '', (string) $config->get('nip')) !== '7292615403') {
  throw new \RuntimeException('Unexpected seller; no configuration changed.');
}
$values = [
  'address' => 'ul. Paderewskiego 10A, 37-700 Przemyśl',
  'returns_address' => 'ul. Paderewskiego 10A, 37-700 Przemyśl',
  'email' => 'kontakt@tavariva.pl',
  'phone' => '570600596',
];
$updated = [];
foreach ($values as $key => $value) {
  if (trim((string) $config->get($key)) === '') {
    $config->set($key, $value);
    $updated[] = $key;
  }
}
if ($updated) $config->save();
echo 'Filled missing seller fields: ' . implode(', ', $updated) . ". Document approval unchanged.\n";
