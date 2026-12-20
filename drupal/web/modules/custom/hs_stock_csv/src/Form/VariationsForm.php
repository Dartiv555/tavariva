<?php

namespace Drupal\hs_stock_csv\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Component\Utility\Crypt;
use Drupal\Core\Site\Settings;
use Drupal\Core\Url;
use Drupal\hs_stock_csv\CsvReader;
use Drupal\hs_stock_csv\ImportBatch;
use Drupal\hs_stock_csv\ImportTools;
use Drupal\hs_stock_csv\PriceLists;
use Drupal\hs_stock_csv\VariantImage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Paged inventory worksheet with signed snapshots of the displayed values.
 */
final class VariationsForm extends FormBase {

  public function getFormId() {
    return 'hs_stock_csv_variations';
  }

  public function buildForm(array $form, FormStateInterface $form_state, $commerce_product = NULL) {
    $form['#cache']['max-age'] = 0;
    $form['#attached']['library'][] = 'hs_stock_csv/worksheet';
    $query = $this->getRequest()->query;
    $page_sizes = [20 => 20, 50 => 50, 100 => 100, 500 => 500];
    $page_size = $page_sizes[(string) $query->get('per_page')] ?? 20;
    $location_id = $query->get('location');
    $selected = [];
    $lists = PriceLists::lists();
    $list_options = [];
    foreach ($lists as $id => $list) {
      $list_options[$id] = $list->label() . ' (ID ' . $id . ')';
    }
    $locations = [];
    foreach (\Drupal::entityTypeManager()->getStorage('commerce_stock_location')->loadMultiple() as $id => $location) {
      if ($location->isActive()) {
        $locations[$id] = $location->label();
      }
    }
    $form_state->set('product_id', $commerce_product?->id());
    $form['help'] = ['#plain_text' => 'Edytuj ceny i stany, następnie zapisz zmiany na dole tabeli. Zapis dotyczy bieżącej strony. Zapisz przed zmianą strony lub filtrów. Cenniki: próg ilościowy 1. Puste ceny pozostają bez zmian; 0 jest zapisywane.'];
    $form['filters'] = ['#type' => 'details', '#title' => 'Magazyn, cenniki i filtry', '#open' => TRUE, '#tree' => TRUE];
    $form['filters']['location'] = ['#type' => 'select', '#title' => 'Magazyn', '#options' => $locations, '#empty_option' => '— Bez stanów —', '#default_value' => $location_id];
    $form['filters']['sku'] = ['#type' => 'textfield', '#title' => 'SKU zawiera', '#default_value' => $query->get('sku', ''), '#maxlength' => 128];
    $form['filters']['per_page'] = ['#type' => 'select', '#title' => 'Wariantów na stronę', '#options' => $page_sizes, '#default_value' => $page_size];
    for ($slot = 1; $slot <= 3; $slot++) {
      $id = $query->get('list' . $slot);
      $selected[$slot] = isset($lists[$id ?? '']) && !in_array($id, $selected, TRUE) ? $id : NULL;
      $form['filters']['list' . $slot] = ['#type' => 'select', '#title' => 'Price List ' . $slot, '#options' => $list_options, '#empty_option' => '— Wybierz cennik —', '#default_value' => $selected[$slot]];
    }
    $form_state->set('selected_lists', $selected)->set('location_id', $location_id);
    // Drupal keeps only these submitted values for this button.
    $form['filters']['apply'] = ['#type' => 'submit', '#value' => 'Wyświetl', '#submit' => ['::filter'], '#limit_validation_errors' => [['filters']]];
    if (!$lists) {
      $form['pricelist_help'] = ['#plain_text' => 'Aby edytować cenniki, włącz Commerce Pricelist i utwórz cenniki.'];
    }
    $form['bulk'] = ['#type' => 'details', '#title' => 'Szybka zmiana masowa na tej stronie', '#open' => TRUE, '#attributes' => ['class' => ['hs-bulk']]];
    $form['bulk']['column'] = ['#type' => 'select', '#title' => 'Kolumna', '#options' => ['quantity' => 'Stan magazynowy', 'price' => 'Cena wariantu', 'list1' => 'Price List 1', 'list2' => 'Price List 2', 'list3' => 'Price List 3'], '#attributes' => ['data-hs-column' => '1']];
    $form['bulk']['operation'] = ['#type' => 'select', '#title' => 'Operacja', '#options' => ['set' => 'Ustaw wartość', 'add' => 'Dodaj kwotę / ilość', 'percent' => 'Zmień o procent'], '#attributes' => ['data-hs-operation' => '1']];
    $form['bulk']['amount'] = ['#type' => 'textfield', '#title' => 'Wartość (ujemna oznacza obniżkę)', '#attributes' => ['data-hs-amount' => '1', 'inputmode' => 'decimal']];
    $form['bulk']['apply'] = ['#type' => 'html_tag', '#tag' => 'button', '#value' => 'Zastosuj do zaznaczonych', '#attributes' => ['type' => 'button', 'data-hs-apply' => '1']];
    $form['bulk']['status'] = ['#type' => 'html_tag', '#tag' => 'p', '#value' => '', '#attributes' => ['data-hs-status' => '1', 'role' => 'status']];
    $header = [['data' => ['#type' => 'checkbox', '#title' => 'Zaznacz wszystkie', '#title_display' => 'invisible', '#attributes' => ['data-hs-all' => '1']]], 'SKU', 'Zdjęcie', $location_id ? 'Aktualny stan magazynu' : 'Aktualny stan (dostępne magazyny)', 'Nowy stan', 'Cena wariantu'];
    foreach ($selected as $slot => $id) {
      $header[] = 'Price List ' . $slot . ($id ? ': ' . $lists[$id]->label() : '');
    }
    $header[] = 'Edycja';
    $form['rows'] = ['#type' => 'table', '#header' => $header, '#tree' => TRUE, '#empty' => 'Brak wariantów.', '#attributes' => ['class' => ['hs-worksheet']]];
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    $search = $storage->getQuery()->accessCheck(TRUE)->sort('variation_id');
    if ($commerce_product) {
      $search->condition('product_id', $commerce_product->id());
    }
    if ($sku = $query->get('sku')) {
      $search->condition('sku', $sku, 'CONTAINS');
    }
    $ids = $search->pager($page_size)->execute();
    $snapshots = [];
    foreach ($storage->loadMultiple($ids) as $id => $variation) {
      $base = ImportTools::priceSnapshot($variation);
      $snapshot = ['sku' => $variation->getSku(), 'before' => NULL, 'target' => NULL, 'price_before' => $base, 'price_target' => NULL, 'lists' => []];
      $form['rows'][$id]['selected'] = ['#type' => 'checkbox', '#title' => 'Zaznacz ' . $variation->getSku(), '#title_display' => 'invisible', '#attributes' => ['data-hs-select' => '1']];
      $form['rows'][$id]['sku'] = ['#plain_text' => $variation->getSku()];
      $form['rows'][$id]['image'] = $this->image($variation);
      $stock_error = 'Wybierz magazyn';
      $current_stock = '—';
      if ($location_id) {
        try {
          $location = ImportBatch::location($location_id);
          ImportTools::checkVariation($variation, $location, \Drupal::service('commerce_stock.service_manager'), \Drupal::entityTypeManager()->getStorage('commerce_stock_location'));
          $snapshot['before'] = ImportTools::level($variation, $location, \Drupal::service('commerce_stock.local_stock_checker'));
          $current_stock = (string) ($snapshot['before'] / 100);
        }
        catch (\Throwable $e) {
          $stock_error = $e->getMessage();
        }
      }
      else {
        try {
          if (\Drupal::service('commerce_stock.service_manager')->getService($variation)?->getId() === 'local_stock') {
            $enabled = \Drupal::entityTypeManager()->getStorage('commerce_stock_location')->loadEnabled($variation);
            if ($enabled) {
              $current_stock = (string) \Drupal::service('commerce_stock.local_stock_checker')->getTotalStockLevel($variation, $enabled);
            }
          }
        }
        catch (\Exception $e) {
          $current_stock = 'Niedostępny';
        }
      }
      $can_update = $variation->access('update');
      $form['rows'][$id]['current_stock'] = ['#plain_text' => $current_stock];
      $form['rows'][$id]['quantity'] = $snapshot['before'] !== NULL ? $this->input((string) ($snapshot['before'] / 100), 'quantity', !$can_update) : ['#plain_text' => $stock_error];
      $can_price = $can_update && $this->currentUser()->hasPermission('import variation prices csv');
      $form['rows'][$id]['price'] = $this->input($base['number'] ?? '', 'price', !$can_price, $base['currency_code'] ?? '');
      foreach ($selected as $slot => $list_id) {
        $key = 'list' . $slot;
        if (!$list_id) {
          $form['rows'][$id][$key] = ['#plain_text' => '—'];
          continue;
        }
        try {
          $item = PriceLists::item($variation, $list_id);
          $before = $item ? ImportTools::priceSnapshot($item) : NULL;
          $snapshot['lists'][$slot] = ['id' => $list_id, 'before' => $before, 'item_id' => $item?->id()];
          $currency = $before['currency_code'] ?? ($base['currency_code'] ?? '');
          $form['rows'][$id][$key] = $this->input($before['number'] ?? '', $key, !$can_price || !$this->currentUser()->hasPermission('administer commerce_pricelist'), $currency);
          if ($item && !$item->isEnabled()) {
            $form['rows'][$id][$key]['#description'] = 'Pozycja wyłączona — zapis zachowa ten status.';
          }
        }
        catch (\Throwable $e) {
          $form['rows'][$id][$key] = ['#plain_text' => $e->getMessage()];
        }
      }
      $form['rows'][$id]['edit'] = $can_update ? ['#type' => 'link', '#title' => 'Edytuj', '#url' => $variation->toUrl('edit-form')] : ['#plain_text' => '—'];
      $snapshots[$id] = $snapshot;
    }
    $payload = base64_encode(json_encode($snapshots, JSON_THROW_ON_ERROR));
    $form['worksheet_snapshot'] = ['#type' => 'hidden', '#default_value' => $payload . '.' . $this->signSnapshot($payload, $form_state)];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['save'] = ['#type' => 'submit', '#value' => 'Zapisz wszystkie zmiany cen i stanów na tej stronie', '#button_type' => 'primary'];
    $form['worksheet_complete'] = ['#type' => 'hidden', '#default_value' => '1'];
    $form['pager'] = ['#type' => 'pager'];
    $form['csv'] = ['#type' => 'details', '#title' => 'Import i eksport CSV', '#open' => TRUE];
    $form['csv']['help'] = ['#plain_text' => 'Eksport obejmuje wszystkie warianty pasujące do filtrów (nie tylko stronę), wybrany magazyn i trzy cenniki. Import: wgraj zmieniony eksport w zakładce Import CSV; najpierw zobaczysz podgląd.'];
    $form['csv']['export'] = ['#type' => 'submit', '#value' => 'Eksportuj CSV', '#submit' => ['::export'], '#limit_validation_errors' => []];
    $form['csv']['import'] = ['#type' => 'link', '#title' => 'Importuj CSV z podglądem', '#url' => Url::fromRoute('hs_stock_csv.import')];
    return $form;
  }

  private function signSnapshot(string $payload, FormStateInterface $form_state): string {
    $scope = json_encode([$this->currentUser()->id(), $form_state->get('product_id'), $form_state->get('location_id'), $form_state->get('selected_lists')], JSON_THROW_ON_ERROR);
    return Crypt::hmacBase64($scope . ':' . $payload, Settings::getHashSalt());
  }

  private function input(string $value, string $column, bool $disabled, string $currency = ''): array {
    return ['#type' => 'textfield', '#title' => $column, '#title_display' => 'invisible', '#default_value' => $value, '#size' => 12, '#maxlength' => 24, '#disabled' => $disabled, '#field_suffix' => $currency, '#attributes' => ['data-hs-price' => $column, 'inputmode' => 'decimal']];
  }

  private function image($variation): array {
    foreach ([$variation, $variation->getProduct()] as $entity) {
      if (!$entity || !$entity->access('view')) {
        continue;
      }
      if ($image = $this->imageField($entity)) {
        return $image;
      }
      foreach ($entity->getFieldDefinitions() as $name => $definition) {
        if (!in_array($definition->getType(), ['entity_reference', 'entity_reference_revisions'], TRUE) || $definition->getSetting('target_type') !== 'media') {
          continue;
        }
        $field = $entity->get($name);
        if (!$field->access('view')) {
          continue;
        }
        foreach ($field->referencedEntities() as $media) {
          if ($media->access('view') && ($image = $this->imageField($media))) {
            return $image;
          }
        }
      }
    }
    return ['#plain_text' => '—'];
  }

  private function imageField($entity): ?array {
    foreach ($entity->getFieldDefinitions() as $name => $definition) {
      if ($definition->getType() !== 'image') {
        continue;
      }
      $field = $entity->get($name);
      if ($field->access('view') && ($item = $field->first()) && $item->entity) {
        return $item->view(['label' => 'hidden', 'type' => 'image', 'settings' => ['image_style' => 'thumbnail', 'image_link' => '']]);
      }
    }
    return NULL;
  }

  public function filter(array &$form, FormStateInterface $form_state): void {
    $query = [];
    $filters = $form_state->getValue('filters', []);
    foreach (['location', 'sku', 'list1', 'list2', 'list3', 'per_page'] as $key) {
      if (($value = $filters[$key] ?? '') !== '') {
        $query[$key] = $value;
      }
    }
    $route = $form_state->get('product_id') ? 'hs_stock_csv.product' : 'hs_stock_csv.variations';
    $parameters = $form_state->get('product_id') ? ['commerce_product' => $form_state->get('product_id')] : [];
    $form_state->setRedirect($route, $parameters, ['query' => $query]);
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    if (($form_state->getTriggeringElement()['#submit'] ?? NULL) !== NULL) {
      return;
    }
    if (($form_state->getUserInput()['worksheet_complete'] ?? NULL) !== '1') {
      $form_state->setErrorByName('rows', 'Serwer nie odebrał całego formularza. Wybierz mniej wariantów na stronę lub zwiększ max_input_vars w PHP.');
      return;
    }
    [$payload, $signature] = array_pad(explode('.', (string) $form_state->getValue('worksheet_snapshot'), 2), 2, '');
    if ($payload === '' || !hash_equals($this->signSnapshot($payload, $form_state), $signature)) {
      $form_state->setErrorByName('worksheet_snapshot', 'Nie można potwierdzić danych tabeli. Odśwież stronę i wpisz zmiany ponownie.');
      return;
    }
    $snapshots = json_decode(base64_decode($payload), TRUE, 512, JSON_THROW_ON_ERROR);
    $prepared = [];
    foreach ($snapshots as $id => $snapshot) {
      try {
        $variation = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->load($id);
        $values = $form_state->getValue(['rows', $id], []);
        $data = ['sku' => $snapshot['sku']];
        $quantity = trim($values['quantity'] ?? '');
        if ($snapshot['before'] !== NULL && $quantity !== '' && str_replace(',', '.', $quantity) != (string) ($snapshot['before'] / 100)) {
          $data['quantity'] = $quantity;
        }
        $price = trim($values['price'] ?? '');
        if ($price !== '' && str_replace(',', '.', $price) != ($snapshot['price_before']['number'] ?? '')) {
          $data['price'] = $price;
        }
        foreach ($snapshot['lists'] as $slot => $list) {
          $number = trim($values['list' . $slot] ?? '');
          if ($number !== '' && ($list['before'] === NULL || str_replace(',', '.', $number) != $list['before']['number'])) {
            $data['price_list_' . $list['id']] = $number;
          }
        }
        if (count($data) === 1) {
          continue;
        }
        if (!$variation || !$variation->access('update')) {
          throw new \RuntimeException('Brak dostępu do edycji wariantu.');
        }
        $row = CsvReader::validateRecord(['line' => $snapshot['sku'], 'data' => $data]);
        $target = $snapshot;
        unset($target['lists']);
        $target['target'] = $row['quantity'];
        if (isset($row['price'])) {
          if (!$this->currentUser()->hasPermission('import variation prices csv')) {
            throw new \RuntimeException('Brak uprawnienia do zmiany cen.');
          }
          $target['price_target'] = ['number' => $row['price'], 'currency_code' => $snapshot['price_before']['currency_code'] ?? ''];
          ImportTools::validatePrice($variation, $target['price_target']);
        }
        $target['list_prices'] = PriceLists::prepare($variation, $row['list_prices'] ?? []);
        foreach ($snapshot['lists'] as $list) {
          if (isset($target['list_prices'][$list['id']])) {
            $target['list_prices'][$list['id']]['before'] = $list['before'];
            $target['list_prices'][$list['id']]['item_id'] = $list['item_id'];
          }
        }
        $prepared[$id] = $target;
      }
      catch (\Throwable $e) {
        $form_state->setErrorByName('rows][' . $id, $snapshot['sku'] . ': ' . $e->getMessage());
      }
    }
    $form_state->set('prepared', $prepared);
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $lock = \Drupal::lock();
    if (!$lock->acquire('hs_stock_csv.import', 120.0)) {
      $this->messenger()->addError('Trwa inny zapis. Spróbuj ponownie.');
      $form_state->setRebuild();
      return;
    }
    $saved = 0;
    try {
      foreach ($form_state->get('prepared') ?? [] as $id => $row) {
        try {
          $variation = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->load($id);
          if (!$variation || !$variation->access('update')) {
            throw new \RuntimeException('Brak dostępu do wariantu.');
          }
          $result = ImportBatch::applyRow($id, $row, $form_state->get('location_id'));
          $saved += (int) ($result['stock'] || $result['price']);
        }
        catch (\Throwable $e) {
          $this->messenger()->addError($row['sku'] . ': ' . $e->getMessage());
        }
      }
      $this->messenger()->addStatus('Zapisano zmiany wariantów: ' . $saved . '. Błędne pozycje pozostają bez zmian.');
    }
    finally {
      $lock->release('hs_stock_csv.import');
    }
  }

  public function export(array &$form, FormStateInterface $form_state): void {
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    $search = $storage->getQuery()->accessCheck(TRUE)->sort('variation_id');
    if ($id = $form_state->get('product_id')) {
      $search->condition('product_id', $id);
    }
    if ($sku = $this->getRequest()->query->get('sku')) {
      $search->condition('sku', $sku, 'CONTAINS');
    }
    $ids = $search->range(0, CsvReader::MAX_ROWS + 1)->execute();
    if (count($ids) > CsvReader::MAX_ROWS) {
      $this->messenger()->addError('Eksport do 10 000 wariantów. Zawęź filtr SKU.');
      return;
    }
    $selected = array_unique(array_filter($form_state->get('selected_lists')));
    $location_id = $form_state->get('location_id');
    // Prepare before streaming so an error never yields a truncated download.
    $handle = fopen('php://temp/maxmemory:5242880', 'w+');
    try {
      fwrite($handle, "\xEF\xBB\xBF");
      $header = ['sku', 'quantity', 'price', 'currency_code'];
      foreach ($selected as $list_id) {
        $header[] = 'price_list_' . $list_id;
        $header[] = 'price_list_' . $list_id . '_currency';
      }
      $header[] = 'image_url';
      fputcsv($handle, $header, ';', '"', '');
      foreach (array_chunk($ids, 50) as $chunk) {
        foreach ($storage->loadMultiple($chunk) as $variation) {
          $price = ImportTools::priceSnapshot($variation);
          $quantity = '';
          if ($location_id) {
            try {
              $location = ImportBatch::location($location_id);
              ImportTools::checkVariation($variation, $location, \Drupal::service('commerce_stock.service_manager'), \Drupal::entityTypeManager()->getStorage('commerce_stock_location'));
              $quantity = (string) (ImportTools::level($variation, $location, \Drupal::service('commerce_stock.local_stock_checker')) / 100);
            }
            catch (\RuntimeException $e) {
              // Unsupported stock service/location is represented by a blank.
            }
          }
          $row = [$variation->getSku(), $quantity, $price['number'] ?? '', $price['currency_code'] ?? ''];
          foreach ($selected as $list_id) {
            $item = PriceLists::item($variation, $list_id);
            $list_price = $item ? ImportTools::priceSnapshot($item) : NULL;
            $row[] = $list_price['number'] ?? '';
            $row[] = $list_price['currency_code'] ?? '';
          }
          $row[] = VariantImage::url($variation, $this->currentUser());
          fputcsv($handle, $row, ';', '"', '');
        }
        $storage->resetCache($chunk);
      }
      rewind($handle);
      $response = new StreamedResponse(static function () use ($handle) {
        fpassthru($handle);
        fclose($handle);
      });
      $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
      $response->headers->set('Content-Disposition', 'attachment; filename="warianty.csv"');
      $response->headers->set('Cache-Control', 'private, no-store');
      $form_state->setResponse($response);
    }
    catch (\Throwable $e) {
      fclose($handle);
      $this->messenger()->addError('Eksport przerwany: ' . $e->getMessage());
    }
  }

}
