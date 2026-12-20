<?php

namespace Drupal\tv_site\EventSubscriber;

use Drupal\tv_site\SitePolicy;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class ResponsePolicy implements EventSubscriberInterface {
  public static function getSubscribedEvents(): array { return [KernelEvents::RESPONSE => ['respond', -1000]]; }

  public function respond(ResponseEvent $event): void {
    if (!$event->isMainRequest()) { return; }
    $response = $event->getResponse();
    if (\Drupal\Core\Site\Settings::get('tv_site.environment') === 'drupal12-preview') {
      $response->headers->set('X-Tavariva-Environment', 'drupal12-preview');
    }
    $private = SitePolicy::privateRoute() || \Drupal::currentUser()->isAuthenticated();
    if (!SitePolicy::indexable() || SitePolicy::privateRoute()) {
      $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
    }
    elseif (SitePolicy::filtered()) { $response->headers->set('X-Robots-Tag', 'noindex, follow'); }
    if ($private) {
      $response->setPrivate();
      $response->headers->addCacheControlDirective('no-store');
      $response->setMaxAge(0);
      $response->setSharedMaxAge(0);
      // Symfony's setSharedMaxAge() calls setPublic(); private must be last.
      $response->setPrivate();
    }
  }
}
