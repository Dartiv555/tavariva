<?php

namespace Drupal\hs_stock_csv\Plugin\Field\FieldFormatter;

use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Displays the current Commerce Stock availability without storing a label.
 */
#[FieldFormatter(
  id: 'hs_stock_csv_availability',
  label: new TranslatableMarkup('Dostępność według Commerce Stock'),
  field_types: ['commerce_stock_level'],
)]
final class StockAvailabilityFormatter extends FormatterBase {

  public function viewElements(FieldItemListInterface $items, $langcode) {
    $variation = $items->getEntity();
    if (!$variation instanceof ProductVariationInterface) {
      return [];
    }
    try {
      $manager = \Drupal::service('commerce_stock.service_manager');
      $level = $manager->getService($variation)?->getId() === 'local_stock' ? $manager->getStockLevel($variation) : NULL;
    }
    catch (\Exception $e) {
      $level = NULL;
    }
    $label = !is_numeric($level) ? $this->t('Brak informacji o dostępności') : ((float) $level > 1 ? $this->t('Dostępny') : $this->t('Na zamówienie'));
    return [[
      '#plain_text' => $label,
      // Stock availability may depend on the current store and stock filters.
      '#cache' => ['max-age' => 0, 'tags' => $variation->getCacheTags()],
    ]];
  }

}
