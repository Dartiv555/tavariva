<?php
namespace Drupal\tv_supplier_import\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Url;
use Drupal\key\Entity\Key;
use Drupal\tv_supplier_import\Entity\Source;
use Drupal\tv_supplier_import\Transport;

final class SourceForm extends FormBase {
  public function getFormId(): string { return 'tv_supplier_source_form'; }
  public function buildForm(array $form, FormStateInterface $form_state, ?Source $source = NULL): array {
    $form_state->set('source_id', $source?->id());
    $s = $source?->options() ?? Source::defaults();
    $form['intro'] = ['#markup' => '<p>Każdy dostawca ma własne mapowanie i historię importów. Klucz jest przechowywany przez Key poza eksportem konfiguracji. Nowe produkty domyślnie trafiają do szkiców.</p>'];
    $form['label'] = ['#type' => 'textfield', '#title' => 'Nazwa źródła', '#required' => TRUE, '#maxlength' => 128, '#default_value' => $source?->label()];
    $form['id'] = ['#type' => 'textfield', '#title' => 'Identyfikator źródła', '#description' => 'Małe litery, cyfry i podkreślenia; identyfikator stanie się prefiksem SKU, np. hydrostrefa-ABC-1.', '#required' => TRUE, '#maxlength' => 48, '#default_value' => $source?->id(), '#disabled' => (bool) $source];
    $form['connection'] = ['#type' => 'details', '#title' => 'Połączenie i klucz API', '#open' => TRUE];
    $form['connection']['url'] = ['#type' => 'url', '#title' => 'Adres pliku lub API (HTTPS)', '#required' => TRUE, '#maxlength' => 2048, '#default_value' => $s['url']];
    $form['connection']['auth'] = ['#type' => 'select', '#title' => 'Autoryzacja', '#options' => ['none' => 'Publiczny plik', 'bearer' => 'Authorization: Bearer', 'header' => 'Klucz w osobnym nagłówku', 'query' => 'Klucz w parametrze API'], '#default_value' => $s['auth']];
    $keys = ['' => '— wybierz lub wpisz nowy klucz poniżej —'];
    foreach (Key::loadMultiple() as $key) $keys[$key->id()] = $key->label();
    $form['connection']['key_id'] = ['#type' => 'select', '#title' => 'Istniejący klucz Key', '#options' => $keys, '#default_value' => $s['key_id']];
    $form['connection']['api_secret'] = ['#type' => 'password', '#title' => 'Nowy klucz API / rotacja klucza źródła', '#maxlength' => 8192, '#description' => 'Pozostaw puste, aby zachować obecny klucz. Zapisany klucz nie będzie ponownie wyświetlany.', '#attributes' => ['autocomplete' => 'new-password']];
    $form['connection']['auth_name'] = ['#type' => 'textfield', '#title' => 'Nazwa nagłówka lub parametru API', '#default_value' => $s['auth_name'], '#maxlength' => 64, '#description' => 'Dla Bearer nie trzeba zmieniać. Dla pozostałych trybów np. X-API-Key lub api_key.'];
    $form['parser'] = ['#type' => 'details', '#title' => 'Format i odczyt danych', '#open' => TRUE];
    $form['parser']['format'] = ['#type' => 'select', '#title' => 'Format', '#options' => ['csv' => 'CSV', 'xml' => 'XML', 'json' => 'JSON / API', 'jsonl' => 'JSON Lines'], '#default_value' => $s['format']];
    $form['parser']['delimiter'] = ['#type' => 'select', '#title' => 'Separator CSV', '#options' => [';' => 'Średnik', ',' => 'Przecinek', "\t" => 'Tabulator', '|' => 'Pionowa kreska'], '#default_value' => $s['delimiter']];
    $form['parser']['encoding'] = ['#type' => 'select', '#title' => 'Kodowanie CSV', '#options' => ['UTF-8' => 'UTF-8', 'Windows-1250' => 'Windows-1250', 'ISO-8859-2' => 'ISO-8859-2'], '#default_value' => $s['encoding']];
    $form['parser']['xml_item'] = ['#type' => 'textfield', '#title' => 'Nazwa elementu produktu w XML', '#default_value' => $s['xml_item'], '#maxlength' => 128, '#description' => 'Np. product, item lub offer. Atrybut XML odczytasz jako @sku.'];
    $form['parser']['json_pointer'] = ['#type' => 'textfield', '#title' => 'JSON Pointer do tablicy produktów', '#default_value' => $s['json_pointer'], '#maxlength' => 256, '#description' => 'Puste dla tablicy głównej; np. /products lub /data/items.'];
    $form['mapping'] = ['#type' => 'details', '#title' => 'Mapowanie pól', '#open' => TRUE, '#tree' => TRUE];
    foreach (['sku' => 'SKU dostawcy (wymagane)', 'product_id' => 'ID produktu nadrzędnego (opcjonalnie — grupuje warianty)', 'title' => 'Nazwa produktu', 'price' => 'Cena sprzedaży brutto', 'currency' => 'Waluta ceny sprzedaży', 'purchase_price' => 'Cena zakupu (prywatna)', 'purchase_currency' => 'Waluta ceny zakupu', 'stock' => 'Stan magazynowy', 'ean' => 'EAN / GTIN', 'mpn' => 'Kod producenta', 'description' => 'Opis HTML', 'image_url' => 'Publiczny adres zdjęcia', 'brand' => 'Marka', 'category' => 'Kategoria (hierarchia oddzielona >)', 'delivery_days' => 'Czas wysyłki w dniach'] as $name => $label) $form['mapping'][$name] = ['#type' => 'textfield', '#title' => $label, '#default_value' => $s['mapping'][$name] ?? '', '#maxlength' => 256, '#required' => $name === 'sku'];
    $form['mapping_help'] = ['#markup' => '<p>W CSV wpisz dokładny nagłówek kolumny. W XML/JSON możesz używać ścieżek z kropką, np. prices.retail. Puste pole wyłącza aktualizację danej wartości. Cena zakupu nie jest publikowana ani automatycznie używana jako cena sprzedaży.</p>'];
    $technical = [];
    foreach ($s['technical'] as $item) $technical[] = $item['label'] . ($item['unit'] ? '|' . $item['unit'] : '') . '=' . $item['path'];
    $form['technical'] = ['#type' => 'textarea', '#title' => 'Parametry techniczne wariantu', '#default_value' => implode("\n", $technical), '#description' => 'Jedna reguła w wierszu: Moc|W=power lub Kolor=attributes.color. Maksymalnie 20 reguł. Nazwy parametrów do filtrowania wybierzesz w ustawieniach faset.'];
    $form['catalog'] = ['#type' => 'details', '#title' => 'Zasady katalogu i aktualizacji', '#open' => TRUE];
    $stores = [];
    foreach (\Drupal\commerce_store\Entity\Store::loadMultiple() as $store) $stores[$store->id()] = $store->label();
    $form['catalog']['store_id'] = ['#type' => 'select', '#title' => 'Sklep', '#options' => $stores, '#default_value' => $s['store_id'], '#required' => TRUE];
    $form['catalog']['category_id'] = ['#type' => 'entity_autocomplete', '#title' => 'Kategoria domyślna', '#target_type' => 'taxonomy_term', '#selection_settings' => ['target_bundles' => ['tv_categories']], '#default_value' => $s['category_id'] ? \Drupal\taxonomy\Entity\Term::load($s['category_id']) : NULL];
    $form['catalog']['currency'] = ['#type' => 'textfield', '#title' => 'Waluta domyślna', '#default_value' => $s['currency'], '#maxlength' => 3, '#required' => TRUE];
    $form['catalog']['purchase_basis'] = ['#type'=>'select','#title'=>'Podstawa cen zakupu do kalkulacji opłacalności','#options'=>[''=>'Niepotwierdzona','gross'=>'Brutto','net'=>'Netto'],'#default_value'=>$s['purchase_basis']??''];
    foreach (['publish_new' => 'Publikuj nowe produkty od razu (domyślnie tworzymy szkice)', 'overwrite_content' => 'Aktualizuj również nazwy, opisy, kategorie i wcześniej dodane zdjęcia', 'download_images' => 'Pobieraj zdjęcia do biblioteki mediów (osobna kolejka)'] as $name => $label) $form['catalog'][$name] = ['#type' => 'checkbox', '#title' => $label, '#default_value' => $s[$name]];
    $form['limits'] = ['#type' => 'details', '#title' => 'Harmonogram, API stronicowane i limity'];
    $form['limits']['enabled'] = ['#type' => 'checkbox', '#title' => 'Źródło aktywne do automatycznego pobierania', '#default_value' => $s['enabled']];
    $form['limits']['interval'] = ['#type' => 'select', '#title' => 'Odstęp synchronizacji', '#options' => [0 => 'Ręcznie', 900 => 'Co 15 minut', 3600 => 'Co godzinę', 21600 => 'Co 6 godzin', 86400 => 'Raz dziennie'], '#default_value' => $s['interval']];
    $form['limits']['pagination'] = ['#type' => 'checkbox', '#title' => 'API z numerem strony i limitem (koniec przy pustej stronie)', '#default_value' => $s['pagination']];
    foreach (['page_parameter' => 'Parametr numeru strony', 'size_parameter' => 'Parametr wielkości strony'] as $name => $label) $form['limits'][$name] = ['#type' => 'textfield', '#title' => $label, '#default_value' => $s[$name], '#maxlength' => 64];
    foreach (['page_size' => ['Liczba rekordów strony API', 1, 10000], 'max_pages' => ['Maksymalna liczba stron API', 1, 100000], 'max_mb' => ['Maksymalny rozmiar pojedynczego pliku (MB)', 1, 2048], 'batch_size' => ['Wiersze na partię importu', 1, 200]] as $name => [$label, $min, $max]) $form['limits'][$name] = ['#type' => 'number', '#title' => $label, '#default_value' => $s[$name], '#min' => $min, '#max' => $max, '#required' => TRUE];
    $form['actions'] = ['#type' => 'actions', 'submit' => ['#type' => 'submit', '#value' => 'Zapisz źródło']];
    $form['back'] = ['#type' => 'link', '#title' => 'Wróć do dostawców', '#url' => Url::fromRoute('tv_supplier_import.dashboard')];
    return $form;
  }
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $id = $form_state->get('source_id') ?: $form_state->getValue('id');
    if (!preg_match('/^[a-z][a-z0-9_]{0,47}$/D', $id ?? '')) $form_state->setErrorByName('id', 'Nieprawidłowy identyfikator źródła.');
    elseif (!$form_state->get('source_id') && Source::load($id)) $form_state->setErrorByName('id', 'Takie źródło już istnieje.');
    try { Transport::validateUrl($form_state->getValue('url')); } catch (\Throwable $e) { $form_state->setErrorByName('url', $e->getMessage()); }
    if (!preg_match('/^[a-zA-Z_][\w.-]*$/D', $form_state->getValue('xml_item') ?? '')) $form_state->setErrorByName('xml_item', 'Podaj nazwę elementu XML.');
    $pointer = $form_state->getValue('json_pointer');
    if ($pointer !== '' && !str_starts_with($pointer, '/')) $form_state->setErrorByName('json_pointer', 'JSON Pointer musi zaczynać się od /.');
    foreach (['auth_name', 'page_parameter', 'size_parameter'] as $name) if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,63}$/D', $form_state->getValue($name) ?? '')) $form_state->setErrorByName($name, 'Podaj nazwę składającą się z liter, cyfr, - lub _.');
    if ($form_state->getValue('auth') === 'header' && in_array(strtolower($form_state->getValue('auth_name')), ['host', 'cookie', 'content-length', 'connection', 'proxy-authorization'], TRUE)) $form_state->setErrorByName('auth_name', 'Ten nagłówek nie może służyć do autoryzacji źródła.');
    $secret = $form_state->getValue('api_secret') ?? '';
    if (preg_match('/[\r\n\x00]/', $secret)) $form_state->setErrorByName('api_secret', 'Klucz nie może zawierać znaków nowej linii.');
    if ($form_state->getValue('enabled') && $form_state->getValue('auth') !== 'none' && !$secret && !$form_state->getValue('key_id')) $form_state->setErrorByName('api_secret', 'Aktywacja źródła wymaga klucza.');
    $currency = \Drupal\commerce_price\Entity\Currency::load(strtoupper($form_state->getValue('currency')));
    if (!$currency || !$currency->status()) $form_state->setErrorByName('currency', 'Wybierz aktywną walutę sklepu.');
    $rules = [];
    foreach (preg_split('/\R/u', $form_state->getValue('technical') ?? '') as $line) {
      if (!trim($line)) continue;
      if (!str_contains($line, '=')) { $form_state->setErrorByName('technical', 'Reguła musi mieć postać Nazwa|jednostka=ścieżka.'); continue; }
      [$label, $path] = array_map('trim', explode('=', $line, 2));
      [$label, $unit] = array_pad(explode('|', $label, 2), 2, '');
      if ($label === '' || $path === '' || mb_strlen($label) > 128 || mb_strlen($unit) > 64 || strlen($path) > 256) $form_state->setErrorByName('technical', 'Nieprawidłowa reguła parametru.');
      $rules[] = ['label' => $label, 'unit' => $unit, 'path' => $path];
    }
    if (count($rules) > 20) $form_state->setErrorByName('technical', 'Maksymalnie 20 parametrów.');
    $form_state->set('technical_rules', $rules);
  }
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $id = $form_state->get('source_id') ?: $form_state->getValue('id');
    $source = Source::load($id) ?? Source::create(['id' => $id]);
    $settings = $source->options();
    foreach (array_keys(Source::defaults()) as $name) {
      if (in_array($name, ['technical', 'mapping'], TRUE)) continue;
      $value = $form_state->getValue($name);
      if (is_bool(Source::defaults()[$name])) $value = (bool) $value;
      elseif (is_int(Source::defaults()[$name])) $value = (int) $value;
      $settings[$name] = $value;
    }
    $settings['currency'] = strtoupper($settings['currency']);
    $settings['mapping'] = array_map('trim', $form_state->getValue('mapping'));
    $settings['technical'] = $form_state->get('technical_rules');
    $secret = $form_state->getValue('api_secret');
    if ($secret !== '') {
      $directory = 'private://supplier-keys';
      if (!\Drupal::service('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) throw new \RuntimeException('Prywatny katalog kluczy jest niedostępny.');
      $path = \Drupal::service('file_system')->realpath($directory) . '/' . $id . '.key';
      if (file_put_contents($path . '.new', $secret, LOCK_EX) === FALSE || !rename($path . '.new', $path)) throw new \RuntimeException('Nie można zapisać klucza.');
      @chmod($path, 0600);
      $keyId = 'tv_supplier_' . $id;
      $key = Key::load($keyId) ?? Key::create(['id' => $keyId]);
      $key->set('label', 'Dostawca: ' . $form_state->getValue('label'))->set('key_type', 'authentication')->set('key_type_settings', [])->set('key_provider', 'file')->set('key_provider_settings', ['file_location' => $directory . '/' . $id . '.key', 'base64_encoded' => FALSE, 'strip_line_breaks' => FALSE])->set('key_input', 'none')->set('key_input_settings', [])->save();
      $settings['key_id'] = $keyId;
      $form_state->setValue('api_secret', ''); $input = $form_state->getUserInput(); unset($input['api_secret']); $form_state->setUserInput($input);
    }
    $source->set('label', $form_state->getValue('label'))->set('settings', $settings)->save();
    $this->messenger()->addStatus('Zapisano źródło. Możesz pobrać plik do podglądu albo rozpocząć import.');
    $form_state->setRedirect('tv_supplier_import.run', ['source' => $id]);
  }
}

