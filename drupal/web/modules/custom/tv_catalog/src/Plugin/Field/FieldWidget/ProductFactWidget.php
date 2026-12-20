<?php
namespace Drupal\tv_catalog\Plugin\Field\FieldWidget;
use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[FieldWidget(id: 'tv_product_fact', label: new TranslatableMarkup('Parametr, wartość i jednostka'), field_types: ['tv_product_fact'])]
final class ProductFactWidget extends WidgetBase {
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $element['label'] = ['#type' => 'textfield', '#title' => $this->t('Nazwa parametru'), '#default_value' => $items[$delta]->label ?? '', '#maxlength' => 128, '#size' => 30];
    $element['value'] = ['#type' => 'textfield', '#title' => $this->t('Wartość (np. 1450)'), '#default_value' => $items[$delta]->value ?? '', '#maxlength' => 255, '#size' => 30];
    $element['unit'] = ['#type' => 'textfield', '#title' => $this->t('Jednostka (np. W, mm, h; pusta dla tekstu)'), '#default_value' => $items[$delta]->unit ?? '', '#maxlength' => 32, '#size' => 20];
    return $element;
  }
}
