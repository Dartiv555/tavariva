<?php

\Drupal::service('router.builder')->rebuild();
\Drupal::service('router.route_provider')->getRouteByName('tv_merchandising.home');
\Drupal::configFactory()->getEditable('system.site')->set('page.front', '/start')->save();
echo "Dedicated Tavariva homepage enabled. Product catalog remains at /katalog.\n";
