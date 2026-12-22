<?php

/** Hide empty catalog menu entries. Set TAVARIVA_HIDE_EMPTY_APPLY=1 to apply. */
use Drupal\Core\File\FileSystemInterface;

$apply = getenv('TAVARIVA_HIDE_EMPTY_APPLY') === '1';
$db = \Drupal::database();
$query = $db->select('commerce_product__field_categories', 'c');
$query->join('commerce_product_field_data', 'p', 'p.product_id = c.entity_id AND p.langcode = c.langcode');
$populated = array_fill_keys($query->distinct()->fields('c', ['field_categories_target_id'])->condition('p.status', 1)->condition('c.deleted', 0)->execute()->fetchCol(), TRUE);
$parents = [];
foreach (\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree('tv_categories') as $term) {
  $parents[(int) $term->tid] = array_map('intval', $term->parents);
}
// Keep every ancestor of a populated category, including multiple-parent trees.
$pending = array_keys($populated);
while ($pending) {
  $id = array_pop($pending);
  foreach ($parents[$id] ?? [] as $parent) {
    if ($parent && !isset($populated[$parent])) {
      $populated[$parent] = TRUE;
      $pending[] = $parent;
    }
  }
}
$links = \Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'tv-catalog']);
$changes = [];
$backup = [];
$visible = 0;
foreach ($links as $link) {
  $uri = $link->get('link')->uri;
  $backup[] = ['id' => $link->id(), 'uuid' => $link->uuid(), 'enabled' => $link->isEnabled(), 'uri' => $uri];
  $path = str_starts_with($uri, 'internal:') ? substr($uri, 9) : '';
  if ($path) {
    $path = \Drupal::service('path_alias.manager')->getPathByAlias($path, $link->language()->getId());
  }
  $isCategory = preg_match('~^/(?:kategoria|taxonomy/term)/(\d+)$~D', $path, $match);
  if (!$isCategory && preg_match('~^entity:taxonomy_term/(\d+)$~D', $uri, $match)) {
    $isCategory = TRUE;
  }
  if (!$isCategory || !isset($parents[(int) $match[1]])) {
    continue;
  }
  if ($link->isEnabled() && !isset($populated[(int) $match[1]])) {
    $changes[] = $link;
  }
  elseif ($link->isEnabled()) {
    $visible++;
  }
}
echo 'Mode: ' . ($apply ? 'APPLY' : 'PREVIEW') . PHP_EOL;
echo 'Category menu links to hide: ' . count($changes) . PHP_EOL;
echo 'Populated category links remaining enabled: ' . $visible . PHP_EOL;
if ($apply && $changes) {
  $directory = 'private://menu-backups';
  if (!\Drupal::service('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY)) {
    throw new RuntimeException('Cannot create a private menu backup. No links changed.');
  }
  $backupPath = $directory . '/catalog-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.json';
  if (file_put_contents($backupPath, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === FALSE) {
    throw new RuntimeException('Cannot write the menu backup. No links changed.');
  }
  $transaction = $db->startTransaction();
  try {
    foreach ($changes as $link) {
      $link->set('enabled', FALSE)->save();
    }
  }
  catch (\Throwable $e) {
    $transaction->rollBack();
    throw $e;
  }
  unset($transaction);
  \Drupal::service('cache_tags.invalidator')->invalidateTags(['config:system.menu.tv-catalog']);
  echo 'Previous link states saved under private://menu-backups.' . PHP_EOL;
}
echo 'Products, category pages and manually disabled links were preserved.' . PHP_EOL;
