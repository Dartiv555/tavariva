<?php
namespace Drupal\tv_catalog\Plugin\Field\FieldFormatter;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[FieldFormatter(id: 'tv_product_fact', label: new TranslatableMarkup('Tabela parametrów'), field_types: ['tv_product_fact'])]
final class ProductFactFormatter extends FormatterBase {
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $rows = [];
    foreach ($items as $item) { $rows[] = [$item->label, trim($item->value . ' ' . $item->unit)]; }
    return $rows ? [0 => ['#type' => 'table', '#caption' => $this->t('Parametry produktu'), '#header' => [$this->t('Parametr'), $this->t('Wartość')], '#rows' => $rows]] : [];
  }
}
