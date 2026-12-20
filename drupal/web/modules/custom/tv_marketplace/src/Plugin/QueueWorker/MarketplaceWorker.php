<?php
namespace Drupal\tv_marketplace\Plugin\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
/**
 * @QueueWorker(id = "tv_marketplace", title = @Translation("Tavariva marketplace"), cron = {"time" = 30})
 */
final class MarketplaceWorker extends QueueWorkerBase {public function processItem($data): void {\Drupal\tv_marketplace\Jobs::process((int)$data['id']);}}
