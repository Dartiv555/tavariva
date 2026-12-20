<?php

namespace Drupal\tv_support\Plugin\QueueWorker;

use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[QueueWorker(id: 'tv_support_mail', title: new TranslatableMarkup('Tavariva customer confirmations'), cron: ['time' => 20])]
final class SupportMail extends QueueWorkerBase {
  public function processItem($data): void { (new \Drupal\tv_support\SupportMailer())->send((int) $data['id'], (bool) $data['customer']); }
}
