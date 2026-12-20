<?php
use Drupal\tv_catalog\CategoryTree;
function category_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$result = CategoryTree::run(FALSE);
category_check($result['summary']['created_terms'] === 0, 'Category definition must be idempotent.');
$terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
$menus = \Drupal::entityTypeManager()->getStorage('menu_link_content');
$parents = []; $links = []; $aliases = [];
foreach ($result['categories'] as $row) {
  $term = $terms->load($row['id']);
  category_check($term && $term->isPublished(), 'Published category missing.');
  $path = $row['path']; $key = implode(' / ', $path);
  $parentKey = implode(' / ', array_slice($path, 0, -1));
  category_check((int) $term->get('parent')->target_id === ($parents[$parentKey] ?? 0), 'Wrong taxonomy parent: ' . $key);
  $parents[$key] = (int) $term->id();
  $found = $menus->loadByProperties(['menu_name' => 'tv-catalog', 'link.uri' => 'internal:/kategoria/' . $term->id()]);
  category_check((bool) $found, 'Missing category menu link: ' . $key);
  $link = reset($found);
  category_check($link->getParentId() === ($links[$parentKey] ?? ''), 'Wrong menu hierarchy: ' . $key);
  $links[$key] = $link->getPluginId();
  $alias = \Drupal::service('path_alias.manager')->getAliasByPath('/kategoria/' . $term->id(), 'pl');
  category_check($alias !== '/kategoria/' . $term->id(), 'Missing readable alias.');
  category_check(!isset($aliases[$alias]), 'Duplicate alias.'); $aliases[$alias] = TRUE;
}
$baseline = getenv('TAVARIVA_CATEGORIES_BASELINE');
if ($baseline) {
  $before = new SQLite3($baseline, SQLITE3_OPEN_READONLY);
  $db = \Drupal::database();
  $old = $before->query('SELECT entity_id, delta, field_categories_target_id FROM commerce_product__field_categories ORDER BY entity_id, delta');
  $oldRows = []; while ($row = $old->fetchArray(SQLITE3_ASSOC)) $oldRows[] = array_map('intval', $row);
  $newRows = array_map(static fn($row) => array_map('intval', (array) $row), $db->select('commerce_product__field_categories', 'c')->fields('c', ['entity_id', 'delta', 'field_categories_target_id'])->orderBy('entity_id')->orderBy('delta')->execute()->fetchAll());
  category_check($newRows === $oldRows, 'Existing product assignments changed.');
  $old = $before->query("SELECT tid, name FROM taxonomy_term_field_data WHERE vid='tv_categories'");
  $preserved = 0;
  while ($row = $old->fetchArray(SQLITE3_ASSOC)) {
    $term = $terms->load($row['tid']);
    category_check($term && $term->label() === $row['name'], 'Existing term changed.'); $preserved++;
  }
  $old = $before->query('SELECT id, path, alias FROM path_alias');
  while ($row = $old->fetchArray(SQLITE3_ASSOC)) {
    $alias = \Drupal\path_alias\Entity\PathAlias::load($row['id']);
    category_check($alias && $alias->getPath() === $row['path'] && $alias->getAlias() === $row['alias'], 'Existing URL alias changed.');
  }
  echo "PASS: baseline product assignments, $preserved original categories and all old aliases preserved.\n";
}
echo 'PASS: ', count($parents), " managed categories, parents, native menu links and unique aliases; zero duplicate terms on rerun.\n";
