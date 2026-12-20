<?php
namespace Drupal\tv_supplier_import\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\tv_supplier_import\Jobs;
use Drupal\tv_supplier_import\Engine;

final class JobForm extends FormBase {
  public function getFormId(): string { return 'tv_supplier_job_form'; }
  public function buildForm(array $form, FormStateInterface $form_state, int $job = 0): array {
    $data = Jobs::get($job);
    if (!$data) throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    $form_state->set('job_id', $job);
    $form['#cache']['max-age'] = 0;
    $form['summary'] = ['#theme' => 'item_list', '#items' => array_map(static fn($v) => ['#plain_text' => $v], [
      'Zadanie #' . $job . ' · źródło: ' . $data['source_id'],
      'Status: ' . $data['status'] . ' · etap: ' . $data['phase'] . ' · strona API: ' . $data['page'],
      'Przetworzono: ' . $data['processed'] . '; nowe warianty: ' . $data['created_count'] . '; zmienione: ' . $data['updated_count'] . '; bez zmian: ' . $data['unchanged_count'] . '; błędy: ' . $data['error_count'] . '; błędy zdjęć: ' . $data['media_errors'],
      $data['message'],
    ])];
    if (is_file(Jobs::path($job, (int) $data['page']))) $form['download'] = ['#type' => 'link', '#title' => 'Pobierz oryginalny plik bieżącej strony', '#url' => Url::fromRoute('tv_supplier_import.download', ['job' => $job])];
    $normalized = Jobs::path($job, (int) $data['page'], 'ndjson');
    if (is_file($normalized)) {
      $file = fopen($normalized, 'rb'); $rows = [];
      try {
        for ($i = 0; $i < 10 && ($line = fgets($file, 4194306)) !== FALSE; ++$i) {
          $record = json_decode($line, TRUE, 64, JSON_THROW_ON_ERROR);
          $values = [];
          foreach (['sku', 'title', 'price', 'stock'] as $name) {
            $value = \Drupal\tv_supplier_import\Normalizer::value($record, $data['options']['mapping'][$name] ?? '');
            $values[] = ['data' => ['#plain_text' => is_scalar($value) ? mb_substr((string) $value, 0, 250) : '—']];
          }
          $rows[] = $values;
        }
      } finally { fclose($file); }
      $form['preview'] = ['#type' => 'table', '#caption' => 'Podgląd pierwszych 10 wierszy (przed mapowaniem do katalogu)', '#header' => ['SKU dostawcy', 'Nazwa', 'Cena sprzedaży', 'Stan'], '#rows' => $rows];
    }
    $errors = [];
    foreach (\Drupal::database()->select('tv_supplier_error', 'e')->fields('e', ['row_no', 'message'])->condition('job_id', $job)->orderBy('id', 'DESC')->range(0, 50)->execute() as $error) $errors[] = [$error->row_no, ['data' => ['#plain_text' => $error->message]]];
    if ($errors) $form['errors'] = ['#type' => 'table', '#caption' => 'Ostatnie błędy (do 50)', '#header' => ['Wiersz', 'Komunikat'], '#rows' => $errors];
    $form['actions'] = ['#type' => 'actions'];
    if (in_array($data['status'], Jobs::ACTIVE, TRUE)) {
      $form['actions']['process'] = ['#type' => 'submit', '#name' => 'process', '#value' => 'Przetwarzaj w przeglądarce'];
      $form['actions']['cancel'] = ['#type' => 'submit', '#name' => 'cancel', '#value' => 'Anuluj dalsze przetwarzanie'];
    }
    if ($data['status'] === 'ready') $form['actions']['import'] = ['#type' => 'submit', '#name' => 'import', '#value' => 'Importuj pobrany plik'];
    if (in_array($data['status'], ['failed', 'cancelled'], TRUE)) $form['actions']['resume'] = ['#type' => 'submit', '#name' => 'resume', '#value' => 'Wznów od punktu zapisu'];
    $form['refresh'] = ['#type' => 'link', '#title' => 'Odśwież postęp', '#url' => Url::fromRoute('tv_supplier_import.job', ['job' => $job])];
    $form['back'] = ['#type' => 'link', '#title' => 'Wszystkie źródła i zadania', '#url' => Url::fromRoute('tv_supplier_import.dashboard'), '#prefix' => '<p>', '#suffix' => '</p>'];
    $form['cli'] = ['#markup' => '<p>Dla dużych plików użyj <code>scripts/supplier-worker.ps1</code> lub kolejek CLI: <code>tv_supplier_import</code> i <code>tv_supplier_media</code>. W przeglądarce używany jest Batch API. Anulowanie zatrzymuje dalsze partie; już zapisane produkty pozostają w katalogu.</p>'];
    return $form;
  }
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $id = (int) $form_state->get('job_id');
    $action = $form_state->getTriggeringElement()['#name'];
    if ($action === 'cancel') { Jobs::update($id, ['status' => 'cancelled', 'message' => 'Anulowano dalsze przetwarzanie. Zapisane dane zachowano.']); return; }
    if (in_array($action, ['import', 'resume'], TRUE)) {
      $job = Jobs::get($id);
      $lock = \Drupal::lock(); $key = 'tv_supplier_start:' . $job['source_id'];
      if (!$lock->acquire($key, 30)) { $this->messenger()->addError('Źródło jest zajęte.'); return; }
      try {
        $active = \Drupal::database()->select('tv_supplier_job', 'j')->condition('source_id', $job['source_id'])->condition('status', Jobs::ACTIVE, 'IN')->condition('id', $id, '<>')->countQuery()->execute()->fetchField();
        if ($active) { $this->messenger()->addError('To źródło ma inne aktywne zadanie.'); return; }
        Jobs::update($id, ['status' => 'queued', 'mode' => $action === 'import' ? 'import' : $job['mode'], 'attempts' => 0, 'retry_after' => 0, 'message' => 'Dodano do kolejki od ostatniego punktu zapisu.']);
        Jobs::enqueue($id);
      } finally { $lock->release($key); }
      return;
    }
    if ($action === 'process') batch_set(['title' => 'Pobieranie i import produktów', 'operations' => [[[self::class, 'batchStep'], [$id]]], 'finished' => [self::class, 'batchFinished']]);
  }
  public static function batchStep(int $id, array &$context): void {
    if (!\Drupal::currentUser()->hasPermission('administer supplier imports')) throw new \RuntimeException('Brak dostępu do importu.');
    try { Engine::step($id); }
    catch (\Drupal\Core\Queue\DelayedRequeueException) { $context['finished'] = 1; $context['results']['retry'] = TRUE; return; }
    $job = Jobs::get($id);
    $context['results']['id'] = $id;
    $context['message'] = 'Etap: ' . $job['phase'] . '; zapisano/przetworzono wierszy: ' . $job['processed'];
    $context['finished'] = in_array($job['status'], Jobs::ACTIVE, TRUE) ? 0.5 : 1;
  }
  public static function batchFinished(bool $success, array $results, array $operations, string $elapsed): void {
    \Drupal::messenger()->addStatus(!empty($results['retry']) ? 'Zadanie czeka na ponowienie w kolejce. Odśwież postęp.' : 'Zakończono przetwarzanie w przeglądarce. Sprawdź podsumowanie i ewentualne błędy.');
  }
}
