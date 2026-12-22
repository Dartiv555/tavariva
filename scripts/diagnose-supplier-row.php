<?php

/** Diagnose one saved supplier row; roll back all database writes. */
use Drupal\tv_supplier_import\Jobs;
use Drupal\tv_supplier_import\RecordImporter;
use Drupal\tv_supplier_import\Entity\Source;

$jobId = (int) getenv('TAVARIVA_DIAG_JOB');
if ($jobId < 1) {
  throw new RuntimeException('Set TAVARIVA_DIAG_JOB to the import job ID.');
}
$job = Jobs::get($jobId);
if (!$job) {
  throw new RuntimeException('Import job not found.');
}
if (in_array($job['status'], Jobs::ACTIVE, TRUE)) {
  throw new RuntimeException('Wait for the active import to finish before diagnosing it.');
}
$storeId = (int) $job['options']['store_id'];
$store = \Drupal\commerce_store\Entity\Store::load($storeId);
echo 'Job store ID: ' . $storeId . '; exists: ' . ($store ? 'yes' : 'NO') . PHP_EOL;
$source = Source::load($job['source_id']);
echo 'Current source store ID: ' . ($source?->options()['store_id'] ?? 'missing') . PHP_EOL;
if (!$store) {
  echo "FIX: select an existing store in the source settings and create a NEW import job. Old jobs keep their original settings.\n";
  return;
}
$file = fopen(Jobs::path($jobId, (int) $job['page'], 'ndjson'), 'rb');
if (!$file) {
  throw new RuntimeException('Normalized import file is missing.');
}
try {
  $line = fgets($file, \Drupal\tv_supplier_import\Normalizer::MAX_ROW + 2);
}
finally {
  fclose($file);
}
if ($line === FALSE) {
  throw new RuntimeException('Normalized import file is empty.');
}
$row = json_decode($line, TRUE, 64, JSON_THROW_ON_ERROR);
// Keep indexing inside this rollback-only diagnostic from persisting documents.
foreach (['tv_variant_filters', 'tv_faceted_products', 'tv_products'] as $id) {
  if ($index = \Drupal\search_api\Entity\Index::load($id)) {
    $index->setOption('index_directly', FALSE);
  }
}
$transaction = \Drupal::database()->startTransaction();
try {
  $result = RecordImporter::import($row, $job);
  echo 'First row result: ' . $result . PHP_EOL;
}
catch (\Throwable $e) {
  echo 'Exception: ' . get_class($e) . PHP_EOL;
  // Type errors contain signatures, not the source row or API credentials.
  if ($e instanceof \TypeError || $e instanceof \Drupal\tv_supplier_import\ImportException) {
    echo 'Message: ' . $e->getMessage() . PHP_EOL;
  }
  echo 'Location: ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL;
  foreach (array_slice($e->getTrace(), 0, 8) as $frame) {
    echo ($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? '') . ' at ' . ($frame['file'] ?? '?') . ':' . ($frame['line'] ?? '?') . PHP_EOL;
  }
}
finally {
  $transaction->rollBack();
  foreach (['commerce_product', 'commerce_product_variation', 'taxonomy_term', 'media', 'file'] as $type) {
    \Drupal::entityTypeManager()->getStorage($type)->resetCache();
  }
  echo "Diagnostic database writes rolled back. No source rows or API keys printed.\n";
}
