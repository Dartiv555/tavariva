<?php
namespace Drupal\tv_catalog_facets\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\tv_catalog_facets\FacetSetup;
use Drupal\tv_catalog_facets\VariantData;

final class FacetSettingsForm extends ConfigFormBase {
  public function getFormId(): string { return 'tv_variant_facet_settings'; }
  protected function getEditableConfigNames(): array { return ['tv_catalog_facets.settings']; }
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('tv_catalog_facets.settings');
    $attributes = [];
    foreach (\Drupal\commerce_product\Entity\ProductAttribute::loadMultiple() as $attribute) $attributes[$attribute->id()] = $attribute->label();
    $form['attributes'] = ['#type' => 'checkboxes', '#title' => $this->t('Atrybuty wariantów w filtrach'), '#options' => $attributes, '#default_value' => $config->get('attributes') ?? array_keys($attributes)];
    $form['parameters'] = ['#type' => 'textarea', '#title' => $this->t('Nazwy parametrów technicznych'), '#default_value' => implode("\n", $config->get('parameters') ?? []), '#rows' => 12, '#description' => $this->t('Jedna nazwa parametru w wierszu, maksymalnie 20. Wartości i jednostki pochodzą z produktu, a wariant może je zastąpić w polu „Parametry techniczne wariantu”. Nie wpisuj tu wartości parametrów.')];
    $form['help'] = ['#markup' => '<p>' . $this->t('Zapis aktualizuje pola obu indeksów i oznacza dane do ponownego zindeksowania. Uruchom indeksowanie wariantów, następnie katalogu produktów. Bieżące zmiany danych produktów i wariantów śledzone są automatycznie przez Search API.') . '</p>'];
    foreach (['tv_variant_filters' => $this->t('Indeks wariantów'), 'tv_faceted_products' => $this->t('Indeks katalogu')] as $index => $label) $form[$index] = ['#type' => 'link', '#title' => $label, '#url' => Url::fromRoute('entity.search_api_index.canonical', ['search_api_index' => $index]), '#prefix' => '<p>', '#suffix' => '</p>'];
    $form = parent::buildForm($form, $form_state);
    $form['actions']['discover'] = ['#type' => 'submit', '#value' => $this->t('Odczytaj nazwy parametrów z katalogu'), '#submit' => ['::discover'], '#limit_validation_errors' => []];
    return $form;
  }
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $labels = $this->labels($form_state);
    if (count($labels) > 20) $form_state->setErrorByName('parameters', $this->t('Wybierz maksymalnie 20 parametrów.'));
    foreach ($labels as $label) if (mb_strlen($label) > 128) $form_state->setErrorByName('parameters', $this->t('Nazwa parametru może mieć maksymalnie 128 znaków.'));
    if (count(array_filter($form_state->getValue('attributes') ?? [])) > 12) $form_state->setErrorByName('attributes', $this->t('Wybierz maksymalnie 12 atrybutów.'));
    parent::validateForm($form, $form_state);
  }
  private function labels(FormStateInterface $form_state): array {
    $labels = [];
    foreach (preg_split('/\R/u', $form_state->getValue('parameters') ?? '') as $label) if (trim($label) !== '') $labels[VariantData::normalize($label)] = trim($label);
    return array_values($labels);
  }
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('tv_catalog_facets.settings')->set('parameters', $this->labels($form_state))->set('attributes', array_values(array_filter($form_state->getValue('attributes') ?? [])))->save();
    FacetSetup::indexes(); FacetSetup::view();
    foreach (['tv_variant_filters', 'tv_faceted_products'] as $id) \Drupal\search_api\Entity\Index::load($id)->reindex();
    parent::submitForm($form, $form_state);
  }
  public function discover(array &$form, FormStateInterface $form_state): void {
    $labels = FacetSetup::discoverParameters();
    $this->config('tv_catalog_facets.settings')->set('parameters', array_slice($labels, 0, 20))->save();
    FacetSetup::indexes(); FacetSetup::view();
    foreach (['tv_variant_filters', 'tv_faceted_products'] as $id) \Drupal\search_api\Entity\Index::load($id)->reindex();
    $this->messenger()->addStatus($this->t('Odczytano nazwy parametrów. Uruchom ponowne indeksowanie w Search API.'));
    $form_state->setRedirect('tv_catalog_facets.settings');
  }
}
