<?php

namespace Drupal\hs_stock_csv;

use Drupal\commerce_price\Price;
use Drupal\commerce_stock\StockTransactionsInterface;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Progressive preparation and writing; no unbounded entity loads per request.
 */
final class ImportBatch {

  public static function store() {
    return \Drupal::service('tempstore.private')->get('hs_stock_csv');
  }

  public static function location($id) {
    $location = $id ? \Drupal::entityTypeManager()->getStorage('commerce_stock_location')->load($id) : NULL;
    if (!$location || !$location->isActive()) {
      throw new \RuntimeException('Wybierz istniejący, aktywny magazyn dla aktualizacji stanów.');
    }
    return $location;
  }

  private static function requireAccess(int $owner): void {
    if ((int) \Drupal::currentUser()->id() !== $owner || !\Drupal::currentUser()->hasPermission('import stock csv')) {
      throw new \RuntimeException('Brak uprawnienia do tego importu CSV.');
    }
  }

  public static function startPrepare(array $records, $location_id, bool $zero_missing, array $zero_ids): void {
    $owner = (int) \Drupal::currentUser()->id();
    self::requireAccess($owner);
    $job = \Drupal::service('uuid')->generate();
    $operations = [];
    $part = 0;
    // Each queue item and stored preview part stays small, even at 10 000 rows.
    foreach (array_chunk($records, 50) as $chunk) {
      $operations[] = [[self::class, 'prepareChunk'], [$chunk, $location_id, $zero_missing, $job, $part++, $owner]];
    }
    if ($zero_missing) {
      foreach (array_chunk($zero_ids, 50) as $chunk) {
        $operations[] = [[self::class, 'prepareZeroChunk'], [$chunk, $location_id, $job, $part++, $owner]];
      }
    }
    batch_set([
      'title' => 'Przygotowanie podglądu CSV',
      'operations' => $operations,
      'finished' => [self::class, 'prepareFinished'],
      'progress_message' => 'Sprawdzanie CSV: @percentage% (@current z @total partii).',
      'progressive' => TRUE,
    ]);
  }

  public static function prepareChunk(array $records, $location_id, bool $zero_missing, string $job, int $part, int $owner, array &$context): void {
    if (!empty($context['results']['error'])) {
      return;
    }
    $results =& $context['results'];
    $results += ['job' => $job, 'owner' => $owner, 'location' => $location_id, 'parts' => [], 'seen' => [], 'count' => 0, 'matched' => 0, 'skipped' => 0, 'has_stock' => FALSE];
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    $ids = [];
    try {
      self::requireAccess($owner);
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('sku', array_column(array_column($records, 'data'), 'sku'), 'IN')->execute();
      $by_sku = [];
      foreach ($storage->loadMultiple($ids) as $variation) {
        // Prefix numeric SKUs and compare the actual spelling, not DB collation.
        $by_sku['sku:' . $variation->getSku()][] = $variation;
      }
      $rows = [];
      foreach ($records as $record) {
        $matches = $by_sku['sku:' . $record['data']['sku']] ?? [];
        if (!$matches) {
          // Do not validate quantities/prices of SKUs absent from the store.
          $results['skipped']++;
          continue;
        }
        if (count($matches) !== 1) {
          throw new \RuntimeException('Niejednoznaczne SKU w sklepie: ' . $record['data']['sku']);
        }
        $variation = reset($matches);
        if (isset($results['seen'][$variation->id()])) {
          throw new \RuntimeException('Powtórzone SKU w CSV: ' . $variation->getSku());
        }
        $row = CsvReader::validateRecord($record, TRUE);
        if ($zero_missing && $row['quantity'] === NULL) {
          throw new \RuntimeException('Zerowanie brakujących SKU wymaga quantity dla każdego dopasowanego SKU.');
        }
        $rows[$variation->id()] = self::prepareRow($variation, $row, $location_id);
        $results['seen'][$variation->id()] = TRUE;
        $results['matched']++;
        $results['has_stock'] = $results['has_stock'] || $row['quantity'] !== NULL;
      }
      self::savePart($job, $part, $rows, $results);
    }
    catch (\Throwable $e) {
      $results['error'] = $e->getMessage();
    }
    finally {
      if ($ids) {
        $storage->resetCache($ids);
      }
    }
  }

  private static function prepareRow($variation, array $row, $location_id): array {
    $before = NULL;
    if ($row['quantity'] !== NULL) {
      $location = self::location($location_id);
      ImportTools::checkVariation($variation, $location, \Drupal::service('commerce_stock.service_manager'), \Drupal::entityTypeManager()->getStorage('commerce_stock_location'));
      $before = ImportTools::level($variation, $location, \Drupal::service('commerce_stock.local_stock_checker'));
    }
    $price_before = ImportTools::priceSnapshot($variation);
    $price_target = NULL;
    if (isset($row['price'])) {
      if (!\Drupal::currentUser()->hasPermission('import variation prices csv')) {
        throw new \RuntimeException('Brak uprawnienia do importu cen wariantów CSV.');
      }
      $currency = $row['currency_code'] ?? ($price_before['currency_code'] ?? NULL);
      if (!$currency) {
        throw new \RuntimeException('Podaj currency_code dla SKU bez obecnej ceny: ' . $row['sku']);
      }
      $price_target = ['number' => $row['price'], 'currency_code' => $currency];
      ImportTools::validatePrice($variation, $price_target);
    }
    $prepared = ['sku' => $row['sku'], 'before' => $before, 'target' => $row['quantity'], 'price_before' => $price_before, 'price_target' => $price_target];
    if (!empty($row['list_prices'])) {
      $prepared['list_prices'] = PriceLists::prepare($variation, $row['list_prices']);
    }
    return $prepared;
  }

  public static function prepareZeroChunk(array $ids, $location_id, string $job, int $part, int $owner, array &$context): void {
    $results =& $context['results'];
    // A CSV containing no known SKU must never clear the warehouse.
    if (!empty($results['error']) || empty($results['matched'])) {
      return;
    }
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    try {
      self::requireAccess($owner);
      $location = self::location($location_id);
      $locations = \Drupal::entityTypeManager()->getStorage('commerce_stock_location');
      $stock = \Drupal::service('commerce_stock.service_manager');
      $rows = [];
      foreach ($storage->loadMultiple($ids) as $variation) {
        if (isset($results['seen'][$variation->id()]) || $stock->getService($variation)->getId() !== 'local_stock' || !isset($locations->loadEnabled($variation)[$location->id()])) {
          continue;
        }
        $rows[$variation->id()] = self::prepareRow($variation, ['sku' => $variation->getSku(), 'quantity' => 0], $location_id);
        $results['seen'][$variation->id()] = TRUE;
        $results['has_stock'] = TRUE;
      }
      self::savePart($job, $part, $rows, $results);
    }
    catch (\Throwable $e) {
      $results['error'] = $e->getMessage();
    }
    finally {
      $storage->resetCache($ids);
    }
  }

  private static function savePart(string $job, int $part, array $rows, array &$results): void {
    if (!$rows) {
      return;
    }
    if ($results['count'] + count($rows) > CsvReader::MAX_ROWS) {
      throw new \RuntimeException('Cały podgląd może zawierać maksymalnie 10 000 wariantów.');
    }
    $key = $job . ':rows:' . $part;
    self::store()->set($key, $rows);
    $results['parts'][$key] = count($rows);
    $results['count'] += count($rows);
  }

  public static function prepareFinished(bool $success, array $results, array $operations, $elapsed = NULL) {
    if (!$success || !empty($results['error']) || empty($results['count'])) {
      foreach ($results['parts'] ?? [] as $key => $count) {
        self::store()->delete($key);
      }
      if (!$success || !empty($results['error'])) {
        \Drupal::messenger()->addError('Nie przygotowano importu. ' . ($results['error'] ?? 'Przetwarzanie zostało przerwane.'));
      }
      else {
        \Drupal::messenger()->addWarning('Nie znaleziono żadnego pasującego SKU. Pominięto ' . ($results['skipped'] ?? 0) . ' pozycji. Nic nie zmieniono.');
      }
      return self::redirect();
    }
    unset($results['seen']);
    try {
      $location = !empty($results['has_stock']) ? self::location($results['location']) : NULL;
    }
    catch (\Throwable $e) {
      foreach ($results['parts'] as $key => $count) {
        self::store()->delete($key);
      }
      \Drupal::messenger()->addError('Nie przygotowano importu. ' . $e->getMessage());
      return self::redirect();
    }
    $results['location'] = $location ? $location->id() : NULL;
    $results['label'] = $location ? $location->label() : 'Nie dotyczy — tylko ceny';
    $results['version'] = 3;
    $results['status'] = 'ready';
    self::store()->set($results['job'], $results);
    return self::redirect(['import' => $results['job']]);
  }

  public static function previewPage(array $plan, int $offset, int $limit): array {
    $page = [];
    foreach ($plan['parts'] as $key => $count) {
      if ($offset >= $count) {
        $offset -= $count;
        continue;
      }
      $rows = self::store()->get($key);
      if (!is_array($rows)) {
        throw new \RuntimeException('Podgląd wygasł. Wgraj CSV ponownie.');
      }
      $slice = array_slice($rows, $offset, $limit - count($page), TRUE);
      $page += $slice;
      $offset = 0;
      if (count($page) >= $limit) {
        break;
      }
    }
    return $page;
  }

  public static function startApply(string $job): void {
    $lock = \Drupal::lock();
    $name = 'hs_stock_csv.job.' . $job;
    if (!$lock->acquire($name, 30.0)) {
      throw new \RuntimeException('Ten import jest już uruchamiany.');
    }
    try {
      $plan = self::store()->get($job);
      if (!$plan || ($plan['version'] ?? NULL) !== 3 || $plan['status'] !== 'ready') {
        throw new \RuntimeException('Podgląd wygasł lub został już zatwierdzony. Wgraj CSV ponownie.');
      }
      self::requireAccess($plan['owner']);
      $operations = [];
      foreach ($plan['parts'] as $key => $count) {
        $operations[] = [[self::class, 'applyPart'], [$job, $key, $plan['location'], $plan['owner'], $plan['skipped']]];
      }
      $plan['status'] = 'running';
      self::store()->set($job, $plan);
      batch_set([
        'title' => 'Aktualizacja stanów i cen CSV',
        'operations' => $operations,
        'finished' => [self::class, 'applyFinished'],
        'progress_message' => 'Zapisywanie CSV: @percentage% (@current z @total partii).',
        'progressive' => TRUE,
      ]);
    }
    finally {
      $lock->release($name);
    }
  }

  public static function applyPart(string $job, string $key, $location_id, int $owner, int $initial_skipped, array &$context): void {
    $results =& $context['results'];
    $results += ['job' => $job, 'processed' => 0, 'stock' => 0, 'price' => 0, 'unchanged' => 0, 'skipped' => $initial_skipped, 'failed' => 0, 'messages' => []];
    if (!empty($results['halted'])) {
      return;
    }
    $lock = \Drupal::lock();
    $acquired = FALSE;
    try {
      self::requireAccess($owner);
      if (!$acquired = $lock->acquire('hs_stock_csv.import', 120.0)) {
        throw new \RuntimeException('Trwa inny zapis CSV. Import przerwany; wcześniej zapisane pozycje pozostają zapisane.');
      }
      $rows = self::store()->get($key);
      if (!is_array($rows)) {
        throw new \RuntimeException('Dane partii wygasły. Wgraj CSV ponownie.');
      }
      $ids = array_keys($rows);
      $index = $context['sandbox']['index'] ?? 0;
      $start = microtime(TRUE);
      $steps = 0;
      while ($index < count($ids)) {
        $id = $ids[$index];
        $row = $rows[$id];
        try {
          $changes = self::applyRow($id, $row, $location_id);
          $results['stock'] += $changes['stock'];
          $results['price'] += $changes['price'];
          $results['skipped'] += $changes['skipped'];
          $results['unchanged'] += $changes['unchanged'];
        }
        catch (\Throwable $e) {
          $results['failed']++;
          if (count($results['messages']) < 20) {
            $results['messages'][] = $row['sku'] . ': ' . $e->getMessage();
          }
          \Drupal::logger('hs_stock_csv')->error('SKU @sku: @message', ['@sku' => $row['sku'], '@message' => $e->getMessage()]);
        }
        $results['processed']++;
        $index++;
        $steps++;
        // Yield to Batch API after at most 10 rows or roughly one second.
        if ($steps >= 10 || microtime(TRUE) - $start >= 1.0) {
          break;
        }
      }
      $context['sandbox']['index'] = $index;
      $context['finished'] = $index / max(1, count($ids));
      // Keep this part until the finished callback. If a request dies before
      // Batch API saves its checkpoint, replay can safely see target values.
    }
    catch (\Throwable $e) {
      $results['halted'] = $e->getMessage();
      $context['finished'] = 1;
    }
    finally {
      if ($acquired) {
        $lock->release('hs_stock_csv.import');
      }
    }
  }

  public static function applyRow($id, array $row, $location_id): array {
    $changes = ['stock' => 0, 'price' => 0, 'skipped' => 0, 'unchanged' => 0];
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    $transaction = NULL;
    try {
      $transaction = \Drupal::database()->startTransaction();
      $storage->resetCache([$id]);
      $variation = $storage->load($id);
      if (!$variation || $variation->getSku() !== $row['sku']) {
        $changes['skipped'] = 1;
        return $changes;
      }
      $delta = 0;
      if ($row['target'] !== NULL) {
        $locations = \Drupal::entityTypeManager()->getStorage('commerce_stock_location');
        $locations->resetCache();
        $location = self::location($location_id);
        ImportTools::checkVariation($variation, $location, \Drupal::service('commerce_stock.service_manager'), $locations);
        $current = ImportTools::level($variation, $location, \Drupal::service('commerce_stock.local_stock_checker'));
        if ($current !== $row['before'] && $current !== $row['target']) {
          throw new \RuntimeException('Stan zmienił się od podglądu; pozycja pominięta bez zapisu.');
        }
        $delta = $row['target'] - $current;
      }
      $save_variation = FALSE;
      if ($row['price_target'] !== NULL) {
        if (!\Drupal::currentUser()->hasPermission('import variation prices csv')) {
          throw new \RuntimeException('Brak uprawnienia do importu cen wariantów CSV.');
        }
        $current = ImportTools::priceSnapshot($variation);
        $price_change = !ImportTools::pricesEqual($current, $row['price_target']);
        if ($price_change && !ImportTools::pricesEqual($current, $row['price_before'])) {
          throw new \RuntimeException('Cena zmieniła się od podglądu; pozycja pominięta bez zapisu.');
        }
        ImportTools::validatePrice($variation, $row['price_target']);
        if ($price_change) {
          $variation->setPrice(new Price($row['price_target']['number'], $row['price_target']['currency_code']));
          $save_variation = TRUE;
          $changes['price'] = 1;
        }
      }
      if (!empty($row['list_prices'])) {
        $changes['price'] += PriceLists::apply($variation, $row['list_prices']);
      }
      if ($delta !== 0) {
        \Drupal::service('commerce_stock.service_manager')->createTransaction($variation, $location->id(), '', $delta / 100, NULL, NULL,
          $delta > 0 ? StockTransactionsInterface::STOCK_IN : StockTransactionsInterface::STOCK_OUT,
          ['related_uid' => \Drupal::currentUser()->id(), 'data' => ['message' => 'HS Stock CSV: ustawienie docelowego stanu', 'before' => $row['before'] / 100, 'target' => $row['target'] / 100]]);
        $changes['stock'] = 1;
        $save_variation = TRUE;
      }
      // Run variation save hooks against the new stock, like a manual edit.
      if ($save_variation) {
        $variation->save();
      }
      $transaction = NULL;
      $changes['unchanged'] = (int) (!$changes['stock'] && !$changes['price']);
      return $changes;
    }
    catch (\Throwable $e) {
      if ($transaction) {
        $transaction->rollBack();
      }
      throw $e;
    }
    finally {
      $storage->resetCache([$id]);
    }
  }

  public static function applyFinished(bool $success, array $results, array $operations, $elapsed = NULL) {
    $summary = 'Przetworzono: ' . ($results['processed'] ?? 0) . '. Zmienione stany: ' . ($results['stock'] ?? 0) . ', ceny: ' . ($results['price'] ?? 0) . ', bez zmian: ' . ($results['unchanged'] ?? 0) . ', pominięte nieznane SKU: ' . ($results['skipped'] ?? 0) . ', błędy: ' . ($results['failed'] ?? 0) . '.';
    if (!$success || !empty($results['halted'])) {
      \Drupal::messenger()->addError('Import przerwany. ' . ($results['halted'] ?? '') . ' ' . $summary . ' Wcześniejsze poprawne pozycje pozostają zapisane.');
    }
    elseif (!empty($results['failed'])) {
      \Drupal::messenger()->addWarning('Import zakończony z błędami niektórych pozycji. ' . $summary);
    }
    else {
      \Drupal::messenger()->addStatus('Import zakończony. ' . $summary);
    }
    foreach ($results['messages'] ?? [] as $message) {
      \Drupal::messenger()->addWarning($message);
    }
    if (!empty($results['job'])) {
      self::deletePlan($results['job']);
    }
    return self::redirect();
  }

  public static function deletePlan(string $job): void {
    $plan = self::store()->get($job);
    foreach ($plan['parts'] ?? [] as $key => $count) {
      self::store()->delete($key);
    }
    self::store()->delete($job);
  }

  private static function redirect(array $query = []): RedirectResponse {
    return new RedirectResponse(Url::fromRoute('hs_stock_csv.import', [], ['query' => $query])->toString());
  }

}
