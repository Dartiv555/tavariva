<?php
namespace Drupal\tv_catalog\Plugin\Field\FieldFormatter;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[FieldFormatter(id: 'tv_product_answer', label: new TranslatableMarkup('Widoczne pytania i odpowiedzi'), field_types: ['tv_product_answer'])]
final class ProductAnswerFormatter extends FormatterBase {
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $build = [];
    foreach ($items as $delta => $item) {
      $build[$delta] = ['#type' => 'container', '#attributes' => ['class' => ['tv-product-answer']], 'question' => ['#type' => 'html_tag', '#tag' => 'h3', 'text' => ['#plain_text' => $item->question]], 'answer' => ['#type' => 'html_tag', '#tag' => 'p', 'text' => ['#plain_text' => $item->answer]]];
    }
    return $build;
  }
}
