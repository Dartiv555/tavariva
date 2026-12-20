<?php

namespace Drupal\tv_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[FieldFormatter(id: 'tv_dispatch', label: new TranslatableMarkup('Czas wysyłki Tavariva'), field_types: ['integer'])]
final class DispatchFormatter extends FormatterBase {
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];
    foreach ($items as $delta => $item) {
      $elements[$delta] = ['#plain_text' => $this->formatPlural((int) $item->value, 'Wysyłka w ciągu 1 dnia roboczego', 'Wysyłka w ciągu @count dni roboczych')];
    }
    return $elements;
  }
}
