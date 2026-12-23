<?php

foreach (\Drupal\commerce_checkout\Entity\CheckoutFlow::loadMultiple() as $flow) {
$configuration = $flow->getPlugin()->getConfiguration();
$configuration['panes']['contact_information']['double_entry'] = FALSE;
$configuration['panes']['contact_information']['always_display'] = TRUE;
foreach (['contact_information' => 'Dane kontaktowe', 'payment_information' => 'Adres i płatność', 'billing_information' => 'Dane rozliczeniowe', 'shipping_information' => 'Dostawa', 'review' => 'Sprawdź dane', 'order_summary' => 'Twoje zamówienie'] as $id => $label) {
  $configuration['panes'][$id]['display_label'] = $label;
}
$configuration['panes']['order_summary']['view'] = '';
$configuration['panes']['completion_message']['message'] = ['value' => 'Numer Twojego zamówienia: [commerce_order:order_number]. Zachowaj go do kontaktu z obsługą.', 'format' => 'plain_text'];
$configuration['display_checkout_progress'] = FALSE;
$flow->set('configuration', $configuration)->save();
echo 'Checkout configured: ' . $flow->id() . ".\n";
}
if (\Drupal::moduleHandler()->moduleExists('locale')) {
  $storage = \Drupal::service('locale.storage');
  $delimiter = \Drupal\Component\Gettext\PoItem::DELIMITER;
  foreach ([
    'Your shopping cart has been updated.' => 'Koszyk został przeliczony.',
    'Your shopping cart is empty.' => 'Twój koszyk jest pusty.',
    'Shopping cart' => 'Twój koszyk',
    '1 error has been found: ' . $delimiter . '@count errors have been found: ' => 'Znaleziono 1 błąd: ' . $delimiter . 'Znaleziono @count błędy: ' . $delimiter . 'Znaleziono @count błędów: ',
    'Please provide a coupon code.' => 'Wpisz kod rabatowy.',
    'The provided coupon code is invalid.' => 'Ten kod rabatowy jest nieprawidłowy.',
    'The provided coupon code cannot be applied to your order.' => 'Ten kod nie obejmuje produktów w Twoim zamówieniu.',
    'The provided coupon code is not available. It may have expired or already been used.' => 'Kod jest niedostępny. Mógł wygasnąć lub został już wykorzystany.',
  ] as $source => $text) {
    $string = $storage->findString(['source' => $source, 'context' => '']) ?? $storage->createString(['source' => $source, 'context' => '']);
    $string->save();
    $translation = $storage->findTranslation(['lid' => $string->getId(), 'language' => 'pl']) ?? $storage->createTranslation(['lid' => $string->getId(), 'language' => 'pl']);
    $translation->setValues(['lid' => $string->getId(), 'language' => 'pl', 'translation' => $text])->setCustomized(TRUE)->save();
  }
  \Drupal\Core\Cache\Cache::invalidateTags(['locale']);
}
