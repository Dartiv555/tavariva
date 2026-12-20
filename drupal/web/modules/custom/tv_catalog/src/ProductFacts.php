<?php
namespace Drupal\tv_catalog;

use Drupal\commerce_product\Entity\ProductInterface;

/** Shared facts for HTML and structured data, preserving existing specifications. */
final class ProductFacts {
  public static function allRows(ProductInterface $product): array {
    $rows = [];
    foreach (['field_brand' => 'Marka', 'field_model' => 'Model', 'field_supplier' => 'Dostawca / producent', 'field_warranty' => 'Gwarancja'] as $name => $label) {
      if (!$product->get($name)->access('view') || $product->get($name)->isEmpty()) { continue; }
      $value = $name === 'field_brand' ? $product->get($name)->entity?->label() : $product->get($name)->value;
      if ($value) { $rows[mb_strtolower($label)] = ['label' => $label, 'value' => $value, 'unit' => '']; }
    }
    foreach (self::rows($product) as $row) { $rows[mb_strtolower($row['label'])] = $row; }
    return array_values($rows);
  }
  public static function rows(ProductInterface $product): array {
    if ($product->hasField('field_product_facts') && $product->get('field_product_facts')->access('view') && !$product->get('field_product_facts')->isEmpty()) {
      return array_map(static fn(array $row) => ['label' => $row['label'], 'value' => $row['value'], 'unit' => $row['unit'] ?? ''], $product->get('field_product_facts')->getValue());
    }
    $rows = [];
    if ($product->get('field_specifications')->access('view') && !$product->get('field_specifications')->isEmpty()) {
      $document = new \DOMDocument();
      $old = libxml_use_internal_errors(TRUE);
      try {
        $document->loadHTML('<?xml encoding="UTF-8">' . $product->get('field_specifications')->value, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        foreach ($document->getElementsByTagName('tr') as $row) {
          $cells = [];
          foreach ($row->childNodes as $cell) { if (in_array($cell->nodeName, ['th', 'td'], TRUE)) { $cells[] = trim(preg_replace('/\s+/u', ' ', $cell->textContent)); } }
          if (count($cells) === 2 && $cells[0] !== '' && $cells[1] !== '') { $rows[] = ['label' => $cells[0], 'value' => $cells[1], 'unit' => '']; }
          if (count($rows) >= 200) { break; }
        }
      }
      finally { libxml_clear_errors(); libxml_use_internal_errors($old); }
    }
    return $rows;
  }
}
