<?php
namespace Drupal\tv_supplier_import;
use Drupal\search_api\Entity\Index;
use Drupal\Core\Queue\DelayedRequeueException;

final class Engine {
  public static function step(int $id): void {
    $job = Jobs::get($id);
    if (!$job || !in_array($job['status'], Jobs::ACTIVE, TRUE)) return;
    $lock = \Drupal::lock(); $name = 'tv_supplier_job:' . $id;
    if (!$lock->acquire($name, 1200)) throw new DelayedRequeueException(30);
    try {
      $job = Jobs::get($id);
      if (!in_array($job['status'], Jobs::ACTIVE, TRUE)) return;
      if ((int) $job['retry_after'] > time()) throw new DelayedRequeueException(max(1, (int) $job['retry_after'] - time()));
      Jobs::update($id, ['status' => 'running']);
      $settings = $job['options'];
      switch ($job['phase']) {
        case 'download':
          Transport::download($settings['url'], Jobs::path($id, (int) $job['page']), $settings, (int) $job['page']);
          if (!in_array(Jobs::get($id)['status'], Jobs::ACTIVE, TRUE)) return;
          Jobs::update($id, ['phase' => 'normalize', 'attempts' => 0, 'message' => 'Pobrano prywatny plik źródłowy.']);
          break;
        case 'normalize':
          $pageHash = hash_file('sha256', Jobs::path($id, (int) $job['page']));
          if ($settings['pagination'] && (int) $job['page'] > 1 && ($settings['_previous_page_hash'] ?? '') === $pageHash) throw new ImportException('API zwraca tę samą stronę. Sprawdź parametry stronicowania.');
          $count = Normalizer::spool(Jobs::path($id, (int) $job['page']), Jobs::path($id, (int) $job['page'], 'ndjson'), $settings);
          if (!in_array(Jobs::get($id)['status'], Jobs::ACTIVE, TRUE)) return;
          $settings['_previous_page_hash'] = $pageHash;
          Jobs::update($id, ['settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'page_rows' => $count, 'offset' => 0, 'phase' => 'import', 'attempts' => 0, 'status' => $job['mode'] === 'download' ? 'ready' : 'queued', 'message' => 'Plik gotowy. Liczba wierszy strony: ' . $count . '.']);
          if ($job['mode'] === 'download') return;
          break;
        case 'import':
          self::importChunk($job);
          break;
        case 'index':
          $pending = FALSE;
          foreach (['tv_variant_filters', 'tv_faceted_products', 'tv_products'] as $indexId) {
            if (($index = Index::load($indexId)) && $index->status() && $index->getTrackerInstance()->getRemainingItemsCount()) {
              if (!$index->indexItems(50)) throw new ImportException('Indeksowanie nie postępuje. Sprawdź Search API.');
              $pending = TRUE; break;
            }
          }
          if (!$pending) { Jobs::update($id, ['status' => 'completed', 'message' => 'Import i indeksowanie zakończone. Zdjęcia są przetwarzane w osobnej kolejce.']); return; }
          break;
        default: throw new ImportException('Nieznany etap zadania.');
      }
      $latest = Jobs::get($id);
      if (in_array($latest['status'], Jobs::ACTIVE, TRUE)) Jobs::enqueue($id);
    } catch (DelayedRequeueException $e) { throw $e; }
    catch (\Throwable $e) {
      if ((Jobs::get($id)['status'] ?? '') === 'cancelled') return;
      $message = $e instanceof ImportException ? $e->getMessage() : 'Błąd przetwarzania (' . (new \ReflectionClass($e))->getShortName() . '). Sprawdź format i mapowanie źródła.';
      $attempt = (int) (Jobs::get($id)['attempts'] ?? 0) + 1;
      Jobs::update($id, ['attempts' => $attempt, 'status' => $attempt < 3 ? 'retry' : 'failed', 'retry_after' => time() + $attempt * 60, 'message' => mb_substr($message, 0, 500)]);
      if ($attempt < 3) throw new DelayedRequeueException($attempt * 60, $message);
    } finally { $lock->release($name); }
  }
  private static function importChunk(array $job): void {
    $id = (int) $job['id']; $s = $job['options'];
    $file = fopen(Jobs::path($id, (int) $job['page'], 'ndjson'), 'rb');
    if (!$file || fseek($file, (int) $job['offset']) !== 0) throw new ImportException('Nie można wznowić pliku roboczego.');
    $indexes = [];
    foreach (['tv_variant_filters', 'tv_faceted_products', 'tv_products'] as $indexId) if ($index = Index::load($indexId)) { $indexes[$indexId] = [$index, $index->getOption('index_directly')]; $index->setOption('index_directly', FALSE); }
    try {
      for ($i = 0; $i < $s['batch_size']; ++$i) {
        $line = fgets($file, Normalizer::MAX_ROW + 2);
        if ($line === FALSE) {
          if ($s['pagination'] && (int) $job['page_rows'] > 0) {
            if ((int) $job['page'] >= $s['max_pages']) throw new ImportException('Osiągnięto limit stron API. Import nie został uznany za kompletny.');
            Jobs::update($id, ['page' => (int) $job['page'] + 1, 'phase' => 'download', 'offset' => 0, 'attempts' => 0]);
          } else Jobs::update($id, ['phase' => 'index', 'attempts' => 0]);
          return;
        }
        if (!in_array(Jobs::get($id)['status'], Jobs::ACTIVE, TRUE)) return;
        $transaction = \Drupal::database()->startTransaction();
        $counter = 'unchanged_count'; $error = NULL;
        try {
          $record = json_decode($line, TRUE, 64, JSON_THROW_ON_ERROR);
          $counter = RecordImporter::import($record, $job);
        } catch (\Throwable $e) {
          $transaction->rollBack(); unset($transaction);
          $transaction = \Drupal::database()->startTransaction();
          $counter = 'error_count';
          $error = $e instanceof ImportException ? $e->getMessage() : 'Produkt nie został zapisany (' . (new \ReflectionClass($e))->getShortName() . '). Sprawdź dane i zgodność pól.';
        }
        $current = Jobs::get($id);
        if ($error) Jobs::error($id, (int) $current['processed'] + 1, $error);
        Jobs::update($id, ['offset' => ftell($file), 'processed' => (int) $current['processed'] + 1, $counter => (int) $current[$counter] + 1, 'attempts' => 0]);
        unset($transaction);
        if ((int) $current['error_count'] >= 1000) throw new ImportException('Przerwano import po 1000 błędach wierszy. Sprawdź mapowanie.');
      }
    } finally {
      fclose($file);
      foreach ($indexes as [$index, $direct]) $index->setOption('index_directly', $direct);
      foreach (['commerce_product_variation', 'commerce_product', 'taxonomy_term', 'media', 'file'] as $type) \Drupal::entityTypeManager()->getStorage($type)->resetCache();
    }
  }
}
