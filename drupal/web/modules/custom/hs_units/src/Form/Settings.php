<?php

namespace Drupal\hs_units\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class Settings extends FormBase {

  private const HEADER = ['sku', 'unit', 'min', 'step', 'max', 'pack_size'];

  public function getFormId() {
    return 'hs_units_settings';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $lines = [];
    foreach (hs_units_options() as $code => $symbol) {
      $lines[] = "$code=$symbol";
    }
    $form['units'] = [
      '#type' => 'textarea',
      '#title' => 'Jednostki sprzedaży',
      '#description' => 'Każda linia zawiera kod=symbol. Zachowaj pcs jako domyślną jednostkę. Zmiana symbolu dotyczy wszystkich wariantów z tym kodem.',
      '#default_value' => implode("\n", $lines),
      '#rows' => 13,
    ];
    $form['save'] = ['#type' => 'submit', '#value' => 'Zapisz jednostki'];
    $form['export'] = [
      '#type' => 'link', '#title' => 'Pobierz CSV wariantów',
      '#url' => Url::fromRoute('hs_units.export'),
    ];
    $form['#attributes']['enctype'] = 'multipart/form-data';
    $form['csv'] = [
      '#type' => 'file', '#title' => 'Import ustawień po SKU',
      '#description' => 'UTF-8, separator średnik, do 2 MB. Nagłówek ' . implode(';', self::HEADER) . '. Puste max oznacza brak limitu. Import korzysta z zapisanej listy jednostek.',
    ];
    $form['import'] = ['#type' => 'submit', '#value' => 'Importuj CSV', '#import' => TRUE];
    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    if (empty($form_state->getTriggeringElement()['#import'])) {
      $units = [];
      foreach (preg_split('/\R/u', trim($form_state->getValue('units'))) as $line) {
        if (!preg_match('/^([a-z][a-z0-9_]{0,30})=([\pL\pN.²³%\/ -]{1,24})$/uD', trim($line), $m)
            || isset($units[$m[1]]) || trim($m[2]) === '') {
          $form_state->setErrorByName('units', 'Sprawdź format i unikalność kodów jednostek.');
          return;
        }
        $units[$m[1]] = trim($m[2]);
      }
      $removed = array_keys(array_diff_key(hs_units_options(), $units));
      if (!isset($units['pcs']) || ($removed && $storage->getQuery()->accessCheck(FALSE)
          ->condition('hs_unit', $removed, 'IN')->range(0, 1)->execute())) {
        $form_state->setErrorByName('units', 'Zachowaj pcs i wszystkie jednostki używane przez warianty.');
      }
      $form_state->set('units', $units);
      return;
    }
    $file = $this->getRequest()->files->all('files')['csv'] ?? NULL;
    if (!$file || !$file->isValid() || $file->getSize() > 2097152) {
      $form_state->setErrorByName('csv', 'Wybierz prawidłowy plik CSV do 2 MB.');
      return;
    }
    $fp = fopen($file->getPathname(), 'rb');
    if (fread($fp, 3) !== "\xEF\xBB\xBF") {
      rewind($fp);
    }
    if (fgetcsv($fp, 0, ';', '"', '') !== self::HEADER) {
      $form_state->setErrorByName('csv', 'Nieprawidłowy nagłówek. Użyj pliku z eksportu.');
      fclose($fp);
      return;
    }
    $units = hs_units_options();
    $changes = [];
    $n = 1;
    while (($row = fgetcsv($fp, 0, ';', '"', '')) !== FALSE) {
      ++$n;
      if ($row === [NULL]) {
        continue;
      }
      $error = "Wiersz $n. ";
      if (count($row) !== 6 || !isset($units[$row[1]]) || $row[0] === '') {
        $form_state->setErrorByName('csv', $error . 'Sprawdź SKU, jednostkę i liczbę kolumn.');
        break;
      }
      foreach ([2, 3, 4, 5] as $i) {
        if ($i === 4 && $row[$i] === '') {
          continue;
        }
        if (!ctype_digit($row[$i]) || $row[$i] < 1 || $row[$i] > 2147483647) {
          $form_state->setErrorByName('csv', $error . 'Wymagane są dodatnie liczby całkowite.');
          break 2;
        }
      }
      if ($row[4] !== '' && $row[4] < $row[2]) {
        $form_state->setErrorByName('csv', $error . 'Maksimum jest mniejsze od minimum.');
        break;
      }
      $sku = preg_replace("/^'(?=[=+@'\t\r-])/", '', $row[0]);
      $matches = $storage->loadByProperties(['sku' => $sku]);
      $v = reset($matches);
      if (count($matches) !== 1 || !$v->access('update') || isset($changes[$v->id()])) {
        $form_state->setErrorByName('csv', $error . 'Brak dostępu, nieznane lub powtórzone SKU.');
        break;
      }
      $changes[$v->id()] = array_slice($row, 1);
    }
    fclose($fp);
    $form_state->set('changes', $changes);
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    if ($units = $form_state->get('units')) {
      $this->configFactory()->getEditable('hs_units.settings')->set('units', $units)->save();
      $this->messenger()->addStatus('Zapisano jednostki.');
      return;
    }
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    $transaction = \Drupal::database()->startTransaction();
    $count = 0;
    try {
      foreach ($form_state->get('changes') as $id => $row) {
        $v = $storage->load($id);
        if (!$v || !$v->access('update')) {
          throw new \RuntimeException();
        }
        if (self::values($v) === $row) {
          continue;
        }
        foreach (array_combine(array_keys(hs_units_labels()), $row) as $key => $value) {
          $v->set($key, $value === '' ? NULL : $value);
        }
        $v->save();
        ++$count;
      }
      unset($transaction);
      $this->messenger()->addStatus("Zmieniono wariantów — $count.");
    }
    catch (\Throwable $e) {
      if (isset($transaction)) {
        $transaction->rollBack();
      }
      \Drupal::logger('hs_units')->error('@error', ['@error' => $e->getMessage()]);
      $this->messenger()->addError('Import nie powiódł się. Sprawdź dziennik.');
    }
  }

  private static function values($v): array {
    return [$v->hs_unit->value ?: 'pcs', (string) ($v->hs_min->value ?: 1),
      (string) ($v->hs_step->value ?: 1), (string) $v->hs_max->value,
      (string) ($v->hs_pack_size->value ?: 1)];
  }

  public function download() {
    return new StreamedResponse(function () {
      $fp = fopen('php://output', 'wb');
      fwrite($fp, "\xEF\xBB\xBF");
      fputcsv($fp, self::HEADER, ';', '"', '');
      $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
      $ids = $storage->getQuery()->accessCheck(TRUE)->sort('sku')->execute();
      foreach (array_chunk($ids, 100) as $batch) {
        foreach ($storage->loadMultiple($batch) as $v) {
          if ($v->access('update')) {
            $sku = preg_replace("/^(?=[=+@'\t\r-])/", "'", $v->getSku());
            fputcsv($fp, [$sku, ...self::values($v)], ';', '"', '');
          }
        }
      }
      fclose($fp);
    }, 200, ['Content-Type' => 'text/csv; charset=UTF-8',
      'Content-Disposition' => 'attachment; filename="hs-units.csv"',
      'Cache-Control' => 'private, no-store']);
  }

}