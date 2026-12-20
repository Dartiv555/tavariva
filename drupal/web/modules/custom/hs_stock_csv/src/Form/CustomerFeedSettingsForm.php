<?php

namespace Drupal\hs_stock_csv\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Explicitly opts a store in to sharing gross prices with eligible customers.
 */
final class CustomerFeedSettingsForm extends ConfigFormBase {

  public function getFormId() { return 'hs_stock_csv_customer_feed_settings'; }
  protected function getEditableConfigNames() { return ['hs_stock_csv.customer_feed']; }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('hs_stock_csv.customer_feed');
    $options = [];
    foreach (\Drupal::entityTypeManager()->getStorage('commerce_store')->loadMultiple() as $id => $store) {
      $options[$id] = $store->label();
    }
    $form['help'] = ['#plain_text' => 'Klient widzi wyłącznie ceny aktywnych cenników przypisanych do jego ról (grupy) lub konta, dla wybranego sklepu i bieżącej daty. Obsługiwany próg ilościowy: 1. Nadaj rolom klientów uprawnienie „Dostęp do własnych cen i klucza API”. Nie nadawaj im uprawnień importu ani zarządzania cennikami.'];
    $form['enabled'] = ['#type' => 'checkbox', '#title' => 'Włącz udostępnianie cen klientom', '#default_value' => $config->get('enabled')];
    $form['store_id'] = ['#type' => 'select', '#title' => 'Sklep dla cennika', '#options' => $options, '#empty_option' => '— Wybierz —', '#default_value' => $config->get('store_id')];
    $form['gross_confirmed'] = ['#type' => 'checkbox', '#title' => 'Potwierdzam, że Price i ceny cenników są kwotami brutto', '#description' => 'Eksport nie dolicza VAT. Jeśli zapisujesz ceny netto, nie włączaj udostępniania bez ich prawidłowego przeliczenia.', '#default_value' => $config->get('gross_confirmed')];
    return parent::buildForm($form, $form_state);
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    if ($form_state->getValue('enabled')) {
      if (!\Drupal::moduleHandler()->moduleExists('commerce_pricelist')) {
        $form_state->setErrorByName('enabled', 'Włącz Commerce Pricelist i skonfiguruj grupowe cenniki.');
      }
      if (!$form_state->getValue('store_id')) {
        $form_state->setErrorByName('store_id', 'Wybierz sklep.');
      }
      if (!$form_state->getValue('gross_confirmed')) {
        $form_state->setErrorByName('gross_confirmed', 'Potwierdź kwoty brutto.');
      }
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('hs_stock_csv.customer_feed')->set('enabled', (bool) $form_state->getValue('enabled'))->set('store_id', (string) $form_state->getValue('store_id'))->set('gross_confirmed', (bool) $form_state->getValue('gross_confirmed'))->save();
    parent::submitForm($form, $form_state);
  }

}
