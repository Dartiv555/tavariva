<?php

namespace Drupal\tv_support\Form;

use Drupal\Core\Form\FormStateInterface;

final class WithdrawalForm extends ContactForm {
  protected function kind(): string { return 'withdrawal'; }
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildForm($form, $form_state);
    $form['intro']['#markup'] = '<p>Możesz złożyć oświadczenie bez logowania. Nie musisz podawać przyczyny ani korzystać z tego formularza. Otrzymasz e-mailem kopię oświadczenia wraz z potwierdzeniem otrzymania.</p>';
    $form['download'] = ['#type' => 'link', '#title' => 'Pobierz wzór formularza do wypełnienia poza sklepem', '#url' => \Drupal\Core\Url::fromRoute('tv_support.withdrawal_template'), '#weight' => -3];
    $form['subject'] = ['#type' => 'value', '#value' => 'Odstąpienie od umowy'];
    $form['order_number'] = ['#type' => 'textfield', '#title' => 'Numer zamówienia (jeśli znasz)', '#maxlength' => 100, '#weight' => -2];
    $form['received'] = ['#type' => 'date', '#title' => 'Data otrzymania towaru (opcjonalnie)', '#weight' => -1];
    $form['message']['#title'] = 'Towary objęte odstąpieniem i treść oświadczenia';
    $form['message']['#default_value'] = 'Niniejszym odstępuję od umowy sprzedaży następujących towarów: ';
    $form['declaration'] = ['#type' => 'checkbox', '#title' => 'Oświadczam, że odstępuję od umowy w zakresie wskazanym powyżej.', '#required' => TRUE, '#weight' => 3];
    $form['privacy']['#weight'] = 4;
    $form['actions']['#weight'] = 5;
    return $form;
  }
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $form_state->setValue('message', $form_state->getValue('message') . "\n\nNumer zamówienia: " . ($form_state->getValue('order_number') ?: 'nie podano') . "\nData otrzymania: " . ($form_state->getValue('received') ?: 'nie podano'));
    parent::submitForm($form, $form_state);
  }
}
