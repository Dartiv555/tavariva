<?php
namespace Drupal\tv_catalog\Plugin\Field\FieldWidget;
use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[FieldWidget(id: 'tv_product_answer', label: new TranslatableMarkup('Pytanie i odpowiedź'), field_types: ['tv_product_answer'])]
final class ProductAnswerWidget extends WidgetBase {
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $element['question'] = ['#type' => 'textfield', '#title' => $this->t('Pytanie klienta'), '#default_value' => $items[$delta]->question ?? '', '#maxlength' => 255];
    $element['answer'] = ['#type' => 'textarea', '#title' => $this->t('Konkretna odpowiedź oparta na danych produktu'), '#default_value' => $items[$delta]->answer ?? '', '#maxlength' => 6000, '#rows' => 3];
    return $element;
  }
}
