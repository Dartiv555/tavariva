<?php
namespace Drupal\tv_supplier_import;
use Drupal\tv_supplier_import\Entity\Source;
final class ImportSetup {
  public static function install(): void {
    if (!Source::load('hydrostrefa')) {
      $settings = Source::defaults();
      $settings['purchase_basis'] = 'gross';
      $settings['url'] = 'https://hydrostrefa.com/wholesaler.csv';
      $settings['mapping'] = ['sku' => 'sku', 'title' => 'nazwa', 'price' => 'cena_sprzedazy_brutto', 'currency' => 'waluta_sprzedazy', 'purchase_price' => 'cena_zakupu_brutto', 'purchase_currency' => 'waluta_zakupu', 'stock' => 'stock', 'image_url' => 'image_url'];
      Source::create(['id' => 'hydrostrefa', 'label' => 'Hydrostrefa — produkty, ceny i stany', 'settings' => $settings])->save();
    }
  }
}

