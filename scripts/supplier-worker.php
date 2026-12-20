<?php
/** One bounded CLI cycle; checkpointed jobs can outlive this PHP process. */
use Drupal\Core\Queue\DelayedRequeueException;
use Drupal\Core\Queue\DelayableQueueInterface;
use Drupal\tv_supplier_import\Jobs;
if (!\Drupal::moduleHandler()->moduleExists('tv_supplier_import')) throw new RuntimeException('Supplier importer is not enabled.');
Jobs::schedule();
if(\Drupal::moduleHandler()->moduleExists('tv_marketplace'))tv_marketplace_cron();
$deadline = microtime(TRUE) + 45;
$stop = dirname(__DIR__) . '/.local/supplier-worker.stop';
$processed = 0;
foreach (array_filter(['tv_supplier_import', 'tv_supplier_media', \Drupal::moduleHandler()->moduleExists('tv_marketplace')?'tv_marketplace':NULL, \Drupal::moduleHandler()->moduleExists('tv_service_forms')?'tv_service_mail':NULL]) as $name) {
  $queue = \Drupal::queue($name);
  $plugin = \Drupal::service('plugin.manager.queue_worker')->createInstance($name);
  $budget = min($deadline, microtime(TRUE) + ($name === 'tv_supplier_import' ? 25 : 6));
  while (microtime(TRUE) < $budget && !is_file($stop) && ($item = $queue->claimItem(1200))) {
    try { $plugin->processItem($item->data); $queue->deleteItem($item); ++$processed; }
    catch (DelayedRequeueException $e) { if ($queue instanceof DelayableQueueInterface) $queue->delayItem($item, $e->getDelay()); }
    catch (Throwable $e) { if ($queue instanceof DelayableQueueInterface) $queue->delayItem($item, 120); echo 'Worker error: ', (new ReflectionClass($e))->getShortName(), " (payload omitted).\n"; }
  }
}
echo date('c'), ' Supplier worker: processed ', $processed, '; import pending ', \Drupal::queue('tv_supplier_import')->numberOfItems(), '; media pending ', \Drupal::queue('tv_supplier_media')->numberOfItems(), ".\n";
