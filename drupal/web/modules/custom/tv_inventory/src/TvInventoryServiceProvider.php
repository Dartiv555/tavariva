<?php
namespace Drupal\tv_inventory;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
final class TvInventoryServiceProvider extends ServiceProviderBase {
  public function alter(ContainerBuilder $container): void {
    // Commerce Stock 3.0.0's base checker returns a boolean. Commerce 3 expects
    // an AvailabilityResult. Keep its neutral role; Tavariva enforces quantity.
    if ($container->hasDefinition('commerce_stock.availability_checker')) $container->getDefinition('commerce_stock.availability_checker')->setClass(StockAvailabilityProxy::class);
  }
}
