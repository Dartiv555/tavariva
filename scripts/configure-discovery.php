<?php

\Drupal::service('module_installer')->install(['tv_discovery']);
\Drupal\tv_discovery\Setup::install();
\Drupal\tv_discovery\StarterContent::install();
\Drupal::service('router.builder')->rebuild();
echo 'Shopping navigation, article editing and product collections configured.' . PHP_EOL;
echo 'Starter articles: ' . json_encode(\Drupal::state()->get('tv_discovery.starter_articles', [])) . PHP_EOL;
