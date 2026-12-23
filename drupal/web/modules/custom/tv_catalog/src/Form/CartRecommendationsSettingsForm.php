<?php
namespace Drupal\tv_catalog\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

final class CartRecommendationsSettingsForm extends ConfigFormBase {
  public function getFormId(): string { return 'tv_cart_recommendations_settings'; }
  protected function getEditableConfigNames(): array { return ['tv_catalog.recommendations']; }
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('tv_catalog.recommendations');
    $form['enabled'] = ['#type' => 'checkbox', '#title' => $this->t('Wyświetlaj polecane produkty w koszyku'), '#default_value' => $config->get('enabled') ?? TRUE];
    $form['heading'] = ['#type' => 'textfield', '#title' => $this->t('Nagłówek sekcji'), '#default_value' => $config->get('heading') ?: 'Dobierz do zamówienia', '#required' => TRUE, '#maxlength' => 100];
    $form['limit'] = ['#type' => 'select', '#title' => $this->t('Maksymalna liczba propozycji'), '#options' => array_combine(range(2, 6), range(2, 6)), '#default_value' => $config->get('limit') ?: 4];
    $form['fallback'] = ['#type' => 'checkbox', '#title' => $this->t('Uzupełniaj propozycje produktami z tych samych szczegółowych kategorii'), '#default_value' => $config->get('fallback') ?? TRUE, '#description' => $this->t('Najpierw wybierane są produkty z pola „Powiązane produkty”. Uzupełnienie obejmuje wyłącznie szczegółowe kategorie produktów z aktualnego koszyka, bez szerokich działów nadrzędnych.')];
    $form['help'] = ['#markup' => '<p>' . $this->t('Lista pomija produkty już w koszyku, nieopublikowane i bez dodatniego stanu magazynowego. Polecenia wynikają z konfiguracji katalogu, nie ze statystyk wspólnych zakupów klientów.') . '</p>'];
    return parent::buildForm($form, $form_state);
  }
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('tv_catalog.recommendations')->set('enabled', (bool) $form_state->getValue('enabled'))->set('heading', $form_state->getValue('heading'))->set('limit', (int) $form_state->getValue('limit'))->set('fallback', (bool) $form_state->getValue('fallback'))->save();
    parent::submitForm($form, $form_state);
  }
}
