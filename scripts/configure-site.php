<?php

/** Applies versioned technical SEO and performance defaults without reseeding content. */
\Drupal\tv_site\SiteSetup::install();
$generator = \Drupal::service('pathauto.generator');
$aliases = \Drupal::service('path_alias.manager');
foreach (['commerce_product' => ['type' => 'default'], 'taxonomy_term' => ['vid' => 'tv_categories']] as $type => $conditions) {
  foreach (\Drupal::entityTypeManager()->getStorage($type)->loadByProperties($conditions) as $entity) {
    $source = $entity->toUrl()->getInternalPath();
    if ($aliases->getAliasByPath('/' . $source, $entity->language()->getId()) === '/' . $source) {
      $generator->updateEntityAlias($entity, 'insert');
    }
  }
}
\Drupal::service('simple_sitemap.generator')->rebuildQueue()->generate('backend');
echo "Site defaults, missing aliases and sitemap updated.\n";
