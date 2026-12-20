<?php

namespace Drupal\tv_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[FieldFormatter(id: 'tv_stock', label: new TranslatableMarkup('Dostępność Tavariva'), field_types: ['integer'])]
final class StockFormatter extends FormatterBase {
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];
    $unit = 'szt.';
    $variant = $items->getEntity();
    if (\Drupal::moduleHandler()->moduleExists('hs_units') && $variant->hasField('hs_unit')) $unit = \Drupal\hs_units\Rule::forVariation($variant)?->unit ?? $unit;
    foreach ($items as $delta => $item) {
      $count = (int) $item->value;
      $elements[$delta] = [
        '#type' => 'html_tag', '#tag' => 'span',
        '#attributes' => ['class' => ['tv-stock', $count > 0 ? 'tv-stock--available' : 'tv-stock--out']],
        '#value' => $count > 0 ? $this->t('Dostępny · @count @unit', ['@count' => $count, '@unit' => $unit]) : $this->t('Brak w magazynie'),
      ];
    }
    return $elements;
  }
}
