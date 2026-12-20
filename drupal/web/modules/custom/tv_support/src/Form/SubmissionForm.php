<?php

namespace Drupal\tv_support\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class SubmissionForm extends FormBase {
  public function getFormId(): string { return 'tv_support_submission'; }
  public function buildForm(array $form, FormStateInterface $form_state, $submission = NULL): array {
    $row = \Drupal::database()->select('tv_support_submission', 's')->fields('s')->condition('id', $submission)->execute()->fetchAssoc();
    if (!$row) { throw new NotFoundHttpException(); }
    $form_state->set('submission', $submission);
    foreach (['reference' => 'Numer zgłoszenia', 'name' => 'Imię i nazwisko', 'email' => 'E-mail', 'subject' => 'Temat', 'message' => 'Treść'] as $key => $label) {
      $form[$key] = ['#type' => 'item', '#title' => $label, 'value' => ['#plain_text' => $row[$key]]];
    }
    $form['status'] = ['#type' => 'select', '#title' => 'Status obsługi', '#options' => ['new' => 'Nowe', 'processing' => 'W obsłudze', 'closed' => 'Zamknięte'], '#default_value' => $row['status']];
    $form['submit'] = ['#type' => 'submit', '#value' => 'Zapisz status'];
    return $form;
  }
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    \Drupal::database()->update('tv_support_submission')->fields(['status' => $form_state->getValue('status')])->condition('id', $form_state->get('submission'))->execute();
    $this->messenger()->addStatus('Status zapisany. Treść oświadczenia pozostaje niezmieniona.');
  }
}
