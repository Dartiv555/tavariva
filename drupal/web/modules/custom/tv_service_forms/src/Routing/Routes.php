<?php
namespace Drupal\tv_service_forms\Routing;
use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;
final class Routes extends RouteSubscriberBase {
  protected function alterRoutes(RouteCollection $collection): void {
    foreach(['tv_support.contact'=>'contact','tv_support.withdrawal'=>'withdrawal']as$name=>$method)if($route=$collection->get($name)){
      $defaults=$route->getDefaults();unset($defaults['_form']);$defaults['_controller']='\Drupal\tv_service_forms\Controller\ServiceController::'.$method;$route->setDefaults($defaults);
    }
  }
}
