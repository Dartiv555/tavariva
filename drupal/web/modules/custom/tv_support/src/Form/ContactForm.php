<?php

namespace Drupal\tv_support\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;

class ContactForm extends FormBase {
  protected function kind(): string { return 'contact'; }
  public function getFormId(): string { return 'tv_support_' . $this->kind(); }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#attributes']['class'][] = 'tv-service-form';
    $form['#cache']['max-age'] = 0;
    $form['intro'] = ['#markup' => '<p>Wypełnij formularz. Zapiszemy zgłoszenie i wyślemy potwierdzenie na podany e-mail. Nie podawaj haseł ani danych karty płatniczej.</p>'];
    $form['name'] = ['#type' => 'textfield', '#title' => 'Imię i nazwisko', '#required' => TRUE, '#maxlength' => 160, '#attributes' => ['autocomplete' => 'name']];
    $form['email'] = ['#type' => 'email', '#title' => 'E-mail do odpowiedzi', '#required' => TRUE, '#maxlength' => 254, '#attributes' => ['autocomplete' => 'email']];
    $form['subject'] = ['#type' => 'textfield', '#title' => 'Temat', '#required' => TRUE, '#maxlength' => 200];
    $form['message'] = ['#type' => 'textarea', '#title' => 'Wiadomość', '#required' => TRUE, '#maxlength' => 10000, '#rows' => 7];
    $form['privacy'] = ['#type' => 'link', '#title' => 'Jak przetwarzamy dane z formularza — polityka prywatności', '#url' => Url::fromRoute('tv_support.page', ['page' => 'polityka-prywatnosci'])];
    $form['website'] = ['#type' => 'textfield', '#title' => 'Pozostaw to pole puste', '#maxlength' => 80, '#attributes' => ['autocomplete' => 'off', 'tabindex' => '-1'], '#wrapper_attributes' => ['class' => ['tv-form-trap']]];
    $form['actions'] = ['#type' => 'actions', 'submit' => ['#type' => 'submit', '#value' => $this->kind() === 'withdrawal' ? 'Potwierdź odstąpienie od umowy' : 'Wyślij wiadomość']];
    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $identifier = hash_hmac('sha256', $this->getRequest()->getClientIp() ?? '', \Drupal::service('private_key')->get());
    $form_state->set('flood_identifier', $identifier);
    if (!\Drupal::service('flood')->isAllowed('tv_support.submit', 10, 3600, $identifier)) {
      $form_state->setErrorByName('email', 'Osiągnięto limit zgłoszeń. Spróbuj ponownie później.');
    }
    if (trim((string) $form_state->getValue('website')) !== '') { $form_state->setErrorByName('website', 'Nie udało się wysłać formularza.'); }
    foreach (['name' => 160, 'subject' => 200, 'message' => 10000] as $key => $limit) {
      $value = trim((string) $form_state->getValue($key));
      if ($value === '' || mb_strlen($value) > $limit) { $form_state->setErrorByName($key, 'Uzupełnij pole poprawną treścią.'); }
      $form_state->setValue($key, $value);
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $reference = \Drupal::service('uuid')->generate();
    $row = ['reference' => $reference, 'kind' => $this->kind(), 'name' => $form_state->getValue('name'), 'email' => trim($form_state->getValue('email')), 'subject' => $form_state->getValue('subject'), 'message' => $form_state->getValue('message'), 'created' => \Drupal::time()->getCurrentTime(), 'status' => 'new', 'confirmed' => 0];
    $transaction = \Drupal::database()->startTransaction();
    $id = \Drupal::database()->insert('tv_support_submission')->fields($row)->execute();
    \Drupal::queue('tv_support_mail')->createItem(['id' => $id, 'customer' => TRUE]);
    if ($this->config('tv_support.settings')->get('email')) { \Drupal::queue('tv_support_mail')->createItem(['id' => $id, 'customer' => FALSE]); }
    unset($transaction);
    \Drupal::service('flood')->register('tv_support.submit', 3600, $form_state->get('flood_identifier'));
    // Send the durable customer confirmation immediately; the queue retries failures.
    try { (new \Drupal\tv_support\SupportMailer())->send((int) $id, TRUE); }
    catch (\Throwable $e) { \Drupal::logger('tv_support')->warning('Confirmation queued for retry, reference @ref.', ['@ref' => $reference]); }
    $this->messenger()->addStatus($this->t('Przyjęliśmy zgłoszenie. Numer: @reference. Potwierdzenie wysyłamy na podany adres e-mail.', ['@reference' => $reference]));
    $form_state->setRedirect('tv_support.' . ($this->kind() === 'withdrawal' ? 'withdrawal' : 'contact'));
  }
}
