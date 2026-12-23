<?php

namespace Drupal\tv_support;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;

/** Shared seller information with a permission-aware editing shortcut. */
final class SellerDetails {
  public static function editLink(): array {
    $url = Url::fromRoute('tv_support.settings');
    $access = $url->access(NULL, TRUE);
    $build = $access->isAllowed() ? [
      '#type' => 'link',
      '#title' => t('Edytuj dane sprzedawcy i status dokumentów'),
      '#url' => $url,
      '#attributes' => ['class' => ['button', 'tv-seller-edit']],
    ] : [];
    CacheableMetadata::createFromObject($access)->applyTo($build);
    return $build;
  }

  public static function build(): array {
    $settings = \Drupal::config('tv_support.settings');
    $build = ['#cache' => ['tags' => $settings->getCacheTags()]];
    $build['tv_seller_edit'] = self::editLink() + ['#weight' => -40];
    if (!$settings->get('documents_approved')) {
      $build['tv_draft'] = ['#type' => 'html_tag', '#tag' => 'p', '#attributes' => ['class' => ['tv-draft-notice']], '#value' => t('Wersja robocza do testów. Dokument wymaga uzupełnienia i zatwierdzenia przed rozpoczęciem sprzedaży.'), '#weight' => -30];
    }
    $details = array_filter([
      $settings->get('seller_name'),
      'NIP: ' . $settings->get('nip'),
      $settings->get('address') ?: 'Adres sprzedawcy: do uzupełnienia',
      $settings->get('email') ? 'Kontakt: ' . $settings->get('email') : 'E-mail kontaktowy: do uzupełnienia',
      $settings->get('phone') ? 'Telefon: ' . $settings->get('phone') : '',
      $settings->get('returns_address') ? 'Adres zwrotów: ' . $settings->get('returns_address') : 'Adres zwrotów: do uzupełnienia',
    ]);
    $build['tv_seller'] = ['#type' => 'html_tag', '#tag' => 'p', '#attributes' => ['class' => ['tv-seller-details']], '#value' => nl2br(Html::escape(implode("\n", $details))), '#weight' => -20];
    return $build;
  }
}
