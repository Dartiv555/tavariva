<?php

namespace Drupal\tv_support\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\tv_support\CompanyRegistry;

final class SettingsForm extends ConfigFormBase {
  public function getFormId(): string { return 'tv_support_settings'; }
  protected function getEditableConfigNames(): array { return ['tv_support.settings', 'tv_support.pages']; }
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $settings = $this->config('tv_support.settings');
    $form['shared_help'] = ['#type' => 'html_tag', '#tag' => 'p', '#value' => $this->t('Te dane są wyświetlane automatycznie nad regulaminem i innymi stronami informacyjnymi. Zapis aktualizuje je we wszystkich dokumentach. Treść poszczególnych stron edytujesz przez odnośniki poniżej.')];
    foreach (['seller_name' => 'Nazwa sprzedawcy', 'nip' => 'NIP', 'regon' => 'REGON', 'address' => 'Adres sprzedawcy', 'returns_address' => 'Adres zwrotów', 'email' => 'E-mail obsługi klienta', 'phone' => 'Telefon'] as $key => $label) {
      $form[$key] = ['#type' => str_contains($key, 'address') ? 'textarea' : ($key === 'email' ? 'email' : 'textfield'), '#title' => $label, '#default_value' => $form_state->getValue($key) ?? $settings->get($key), '#required' => in_array($key, ['seller_name', 'nip']), '#maxlength' => 500];
    }
    $form['lookup'] = ['#type' => 'submit', '#value' => 'Pobierz dane firmy po NIP z rejestru MF', '#submit' => ['::lookup'], '#limit_validation_errors' => [['nip']]];
    $form['lookup_gus'] = ['#type' => 'submit', '#value' => 'Pobierz dane z GUS po NIP', '#submit' => ['::lookup'], '#limit_validation_errors' => [['nip']], '#disabled' => !\Drupal\Core\Site\Settings::get('tv_gus_api_key') || !extension_loaded('soap')];
    $form['lookup_help'] = ['#markup' => '<p>Pobranie uzupełnia formularz; zapisz dopiero po sprawdzeniu danych. To oficjalny wykaz MF, nie GUS. Bezpośrednie API GUS BIR wymaga indywidualnego klucza. <a href="https://api.stat.gov.pl/Home/RegonApi" target="_blank" rel="noopener noreferrer">Dostęp do GUS BIR</a>. Nie kopiujemy automatycznie adresu do zwrotów ani e-maila z rejestrów.</p>'];
    $form['documents_approved'] = ['#type' => 'checkbox', '#title' => 'Dane, dokumenty i zasady sklepu zostały zweryfikowane i zatwierdzone do publikacji', '#default_value' => $settings->get('documents_approved'), '#description' => $this->t('Zaznaczenie i zapisanie usuwa komunikat „Wersja robocza do testów” ze wszystkich stron informacyjnych. Nie zmienia publikacji samych stron.')];
    $form['pages'] = ['#type' => 'details', '#title' => 'Treści dokumentów i informacji', '#tree' => TRUE];
    foreach ($this->config('tv_support.pages')->get('pages') ?? [] as $id => $page) {
      if (\Drupal::moduleHandler()->moduleExists('tv_content')) {
        if ($node = \Drupal\tv_support\InformationPages::node($id)) $form['pages'][$id] = ['#type' => 'link', '#title' => $node->label(), '#url' => $node->toUrl('edit-form'), '#prefix' => '<p>', '#suffix' => '</p>'];
        continue;
      }
      $form['pages'][$id] = ['#type' => 'details', '#title' => $page['title']];
      $form['pages'][$id]['title'] = ['#type' => 'textfield', '#title' => 'Tytuł', '#default_value' => $page['title'], '#required' => TRUE];
      $form['pages'][$id]['body'] = ['#type' => 'textarea', '#title' => 'Treść (podstawowy HTML)', '#default_value' => $page['body'], '#rows' => 12, '#required' => TRUE];
    }
    return parent::buildForm($form, $form_state);
  }
  public function lookup(array &$form, FormStateInterface $form_state): void {
    try {
      $nip = preg_replace('/\D/', '', $form_state->getValue('nip') ?? '');
      $gus = ($form_state->getTriggeringElement()['#name'] ?? '') === 'lookup_gus' || ($form_state->getTriggeringElement()['#value'] ?? '') === 'Pobierz dane z GUS po NIP';
      $registry = new CompanyRegistry();
      $data = $gus ? $registry->findGus($nip) : $registry->find($nip);
      foreach ($data as $key => $value) {
        $input = $form_state->getUserInput(); $input[$key] = $value; $form_state->setUserInput($input); $form_state->setValue($key, $value);
      }
      $this->messenger()->addStatus('Pobrano dane z ' . ($gus ? 'GUS' : 'MF') . '. Sprawdź adres i zapisz formularz.');
    }
    catch (\Throwable $e) { $this->messenger()->addError('Nie udało się pobrać danych. Sprawdź NIP lub uzupełnij dane ręcznie.'); }
    $form_state->setRebuild();
  }
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    $nip = preg_replace('/\D/', '', $form_state->getValue('nip') ?? '');
    $form_state->setValue('nip', $nip);
    if (!CompanyRegistry::validNip($nip)) { $form_state->setErrorByName('nip', 'Niepoprawny NIP.'); }
    if ($form_state->getValue('documents_approved')) {
      foreach (['address', 'email', 'returns_address'] as $key) {
        if (!trim($form_state->getValue($key) ?? '')) { $form_state->setErrorByName($key, 'Uzupełnij dane przed zatwierdzeniem dokumentów.'); }
      }
    }
  }
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('tv_support.settings');
    foreach (['seller_name', 'nip', 'regon', 'address', 'returns_address', 'email', 'phone', 'documents_approved'] as $key) { $config->set($key, $form_state->getValue($key)); }
    $config->save();
    if (!\Drupal::moduleHandler()->moduleExists('tv_content')) $this->config('tv_support.pages')->set('pages', $form_state->getValue('pages'))->save();
    parent::submitForm($form, $form_state);
  }
}
