<?php

namespace Drupal\hs_stock_csv\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\hs_stock_csv\CsvReader;
use Drupal\hs_stock_csv\ImportBatch;
use Drupal\hs_stock_csv\ImportTools;
use Drupal\hs_stock_csv\PriceLists;

/**
 * Uploads CSV, prepares a paged preview and starts progressive import.
 */
final class StockCsvForm extends FormBase {

  public function getFormId() {
    return 'hs_stock_csv_import';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#cache']['max-age'] = 0;
    $form['#attributes']['enctype'] = 'multipart/form-data';
    $job = $form_state->get('job') ?? $this->getRequest()->query->get('import');
    $plan = is_string($job) ? ImportBatch::store()->get($job) : NULL;
    if ($plan && ($plan['version'] ?? NULL) === 3 && $plan['status'] === 'ready') {
      $form_state->set('job', $job);
      $form['summary'] = ['#plain_text' => 'Magazyn: ' . $plan['label'] . '. Dopasowane pozycje: ' . $plan['count'] . '. Pominięte nieznane SKU: ' . $plan['skipped'] . '. Ceny Price dotyczą wszystkich sklepów korzystających z wariantu.'];
      $pager = \Drupal::service('pager.manager')->createPager($plan['count'], 100);
      $rows = [];
      foreach (ImportBatch::previewPage($plan, $pager->getCurrentPage() * 100, 100) as $row) {
        $list_changes = [];
        foreach ($row['list_prices'] ?? [] as $id => $change) {
          $list_changes[] = 'ID ' . $id . ': ' . ImportTools::formatPrice($change['before']) . ' → ' . ImportTools::formatPrice($change['target']);
        }
        $rows[] = [
          $row['sku'],
          $row['before'] === NULL ? '—' : $row['before'] / 100,
          $row['target'] === NULL ? 'Bez zmian' : $row['target'] / 100,
          $row['target'] === NULL ? '—' : ($row['target'] - $row['before']) / 100,
          ImportTools::formatPrice($row['price_before']),
          $row['price_target'] !== NULL ? ImportTools::formatPrice($row['price_target']) : 'Bez zmian',
          implode('; ', $list_changes) ?: 'Bez zmian',
        ];
      }
      $form['preview'] = ['#type' => 'table', '#header' => ['SKU', 'Stan obecnie', 'Stan po imporcie', 'Zmiana stanu', 'Price obecnie', 'Price po imporcie', 'Cenniki (próg 1)'], '#rows' => $rows];
      $form['pager'] = ['#type' => 'pager'];
      $form['actions']['#type'] = 'actions';
      $form['actions']['apply'] = ['#type' => 'submit', '#value' => 'Zatwierdź cały import'];
      $form['actions']['cancel'] = ['#type' => 'submit', '#value' => 'Anuluj', '#submit' => ['::cancel'], '#limit_validation_errors' => []];
      return $form;
    }
    if ($job) {
      $form['expired'] = ['#plain_text' => 'Podgląd wygasł, został już zatwierdzony albo pochodzi ze starszej wersji. Wgraj CSV ponownie.'];
      $form_state->set('job', NULL);
    }
    $options = [];
    foreach (\Drupal::entityTypeManager()->getStorage('commerce_stock_location')->loadMultiple() as $location) {
      if ($location->isActive()) {
        $options[$location->id()] = $location->label();
      }
    }
    $form['help'] = ['#plain_text' => 'CSV UTF-8: sku oraz quantity, price lub price_list_ID (ID rzeczywistego cennika). Waluta cennika: price_list_ID_currency. Cenniki dotyczą progu ilościowego 1. Limit: 10 000 pozycji i 20 MB. Nieznane SKU są pomijane. Puste komórki pozostawiają wartości bez zmian. Bez waluty pozostaje obecna waluta ceny, a dla nowej pozycji cennika — waluta wariantu. Przygotowanie i zapis działają partiami z paskiem postępu.'];
    $form['location'] = ['#type' => 'select', '#title' => 'Magazyn', '#options' => $options, '#empty_option' => '— Wybierz dla aktualizacji stanów —', '#description' => 'Dla samych cen pozostaw pusty. Przy ilościach wymagany jest aktywny magazyn.'];
    $form['delimiter'] = ['#type' => 'select', '#title' => 'Separator CSV', '#options' => [';' => 'Średnik (;)', ',' => 'Przecinek (,)'], '#default_value' => ';'];
    $form['csv'] = ['#type' => 'file', '#title' => 'Nowy plik CSV', '#attributes' => ['accept' => '.csv']];
    $form['ibiznes'] = ['#type' => 'checkbox', '#title' => 'Korekta liczb z eksportu iBiznes', '#description' => 'Przelicz zapisy takie jak cze.38 → 6,38 i 27.sie → 27,08 w przypisanych kolumnach cen i stanu. Sprawdź wartości w podglądzie przed zapisem.'];
    $form['#attached']['library'][] = 'hs_stock_csv/csv_mapping';
    $form['csv']['#attributes']['data-hs-csv-file'] = '1';
    $form['delimiter']['#attributes']['data-hs-csv-delimiter'] = '1';
    $form['columns'] = ['#type' => 'details', '#title' => 'Nazwy kolumn CSV', '#open' => TRUE, '#tree' => TRUE, '#description' => 'Wpisz nazwy dokładnie według nagłówka swojego pliku. Puste pole używa standardowej nazwy widocznej w podpowiedzi.'];
    $fields = ['sku' => 'Indeks produktu / SKU', 'quantity' => 'Stan magazynowy', 'price' => 'Cena bazowa wariantu', 'currency_code' => 'Waluta ceny bazowej'];
    foreach (PriceLists::lists() as $id => $list) {
      $fields['price_list_' . $id] = 'Cena: ' . $list->label() . ' (ID ' . $id . ')';
      $fields['price_list_' . $id . '_currency'] = 'Waluta: ' . $list->label() . ' (ID ' . $id . ')';
    }
    foreach ($fields as $key => $label) {
      $form['columns'][$key] = ['#type' => 'textfield', '#title' => $label, '#maxlength' => 255, '#attributes' => ['placeholder' => $key, 'data-hs-csv-column' => '1']];
    }
    $form['zero_missing'] = ['#type' => 'checkbox', '#title' => 'Wyzeruj SKU nieobecne w pliku', '#description' => 'Tylko dla pełnego spisu magazynu. Zeruje stany pozostałych wariantów Local stock dostępnych w tym magazynie; nie zmienia cen. Katalog i cały podgląd: maks. 10 000 wariantów.'];
    $form['actions']['#type'] = 'actions';
    $form['actions']['preview'] = ['#type' => 'submit', '#value' => 'Sprawdź CSV i przygotuj podgląd'];
    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    if ($form_state->get('job')) {
      return;
    }
    try {
      $files = $this->getRequest()->files->get('files', []);
      $file = $files['csv'] ?? NULL;
      if (!$file || !$file->isValid() || strtolower($file->getClientOriginalExtension()) !== 'csv' || $file->getSize() > CsvReader::MAX_BYTES) {
        throw new \InvalidArgumentException('Wybierz poprawny plik CSV do 20 MB. Sprawdź też limity przesyłania plików PHP i serwera.');
      }
      $records = CsvReader::readRaw($file->getPathname(), $form_state->getValue('delimiter'), $form_state->getValue('columns', []), (bool) $form_state->getValue('ibiznes'));
      $location_id = $form_state->getValue('location') ?: NULL;
      if ($location_id) {
        ImportBatch::location($location_id);
      }
      $zero_ids = [];
      if ($form_state->getValue('zero_missing')) {
        ImportBatch::location($location_id);
        $zero_ids = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->getQuery()->accessCheck(FALSE)->sort('variation_id')->range(0, CsvReader::MAX_ROWS + 1)->execute();
        if (count($zero_ids) > CsvReader::MAX_ROWS) {
          throw new \InvalidArgumentException('Zerowanie brakujących SKU obsługuje katalog do 10 000 wariantów.');
        }
      }
      $form_state->set('records', $records)->set('location_id', $location_id)->set('zero_ids', $zero_ids);
    }
    catch (\Throwable $e) {
      $form_state->setErrorByName('csv', $e->getMessage());
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      if ($job = $form_state->get('job')) {
        ImportBatch::startApply($job);
      }
      else {
        ImportBatch::startPrepare($form_state->get('records'), $form_state->get('location_id'), (bool) $form_state->getValue('zero_missing'), $form_state->get('zero_ids'));
      }
      // Batch API persists the form state; raw CSV already lives in its queue.
      $form_state->set('records', NULL)->set('zero_ids', NULL);
      $form_state->setRedirect('hs_stock_csv.import');
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
      $form_state->setRebuild();
    }
  }

  public function cancel(array &$form, FormStateInterface $form_state): void {
    if ($job = $form_state->get('job')) {
      $plan = ImportBatch::store()->get($job);
      if ($plan && $plan['status'] === 'ready') {
        ImportBatch::deletePlan($job);
      }
    }
    $form_state->setRedirect('hs_stock_csv.import');
  }

}
