<?php
namespace Drupal\tv_supplier_import\Plugin\QueueWorker;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
#[QueueWorker(id: 'tv_supplier_import', title: new TranslatableMarkup('Tavariva — import dostawców'), cron: ['time' => 30])]
final class SupplierImport extends QueueWorkerBase {
  public function processItem($data): void { \Drupal\tv_supplier_import\Engine::step((int) $data['id']); }
}
