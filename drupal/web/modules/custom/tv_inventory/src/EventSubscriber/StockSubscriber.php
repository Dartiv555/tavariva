<?php
namespace Drupal\tv_inventory\EventSubscriber;
use Drupal\commerce_stock_local\Event\LocalStockTransactionEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Drupal\tv_inventory\Stock;
final class StockSubscriber implements EventSubscriberInterface {
  public static function getSubscribedEvents(): array { return [LocalStockTransactionEvents::LOCAL_STOCK_TRANSACTION_INSERT => ['changed', -50]]; }
  public function changed($event): void { Stock::refresh($event->getEntity()); }
}
