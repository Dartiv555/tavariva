<?php
/** Reviewed content migration; preview unless TAVARIVA_WATER_APPLY=1. */
use Drupal\tv_supplier_import\HydrostrefaContent as Water;
use Drupal\taxonomy\Entity\Term;
use Drupal\commerce_product\Entity\Product;
use Drupal\search_api\Entity\Index;

$apply = getenv('TAVARIVA_WATER_APPLY') === '1';
$storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
$find = static function(string $name) use ($storage): Term {
  $items = $storage->loadByProperties(['vid' => 'tv_categories', 'name' => $name]);
  if (count($items) !== 1) throw new RuntimeException('Oczekiwano jednej kategorii: ' . $name);
  return reset($items);
};
$parents = []; foreach ($storage->loadTree('tv_categories') as $term) $parents[(int) $term->tid] = (int) $term->parents[0];
$originalParents = $parents; $nodes = [];
foreach (['Uzdatnianie wody', 'Instalacje hydrauliczne'] as $name) {
  $term = $find($name); $nodes[(int) $term->id()] = ['name' => $name, 'parent' => (int) $find('Budowa i remont')->id(), 'path' => ['Budowa i remont', $name]];
}
foreach (Water::types() as $kind => $type) {
  $path = Water::path($kind); $term = $find($type[0]);
  $nodes[(int) $term->id()] = ['name' => $term->label(), 'parent' => (int) $find($path[1])->id(), 'path' => $path];
}
foreach ($nodes as $id => $row) $parents[$id] = $row['parent'];
$ancestors = static function(int $id, array $map): array {
  $result = [];
  while ($id = ($map[$id] ?? 0)) {
    if (isset($result[$id])) throw new RuntimeException('Cykl w hierarchii kategorii.');
    $result[$id] = $id;
  }
  return array_values($result);
};
$products = []; $ids = \Drupal::entityTypeManager()->getStorage('commerce_product')->getQuery()->accessCheck(FALSE)->execute();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach (Product::loadMultiple($chunk) as $product) {
    $before = array_map('intval', array_column($product->get('field_categories')->getValue(), 'target_id'));
    if (!array_intersect($before, array_keys($nodes))) continue;
    $derived = []; foreach ($before as $id) $derived = array_merge($derived, $ancestors($id, $originalParents));
    $leaves = array_values(array_diff($before, $derived));
    $after = $leaves;
    foreach ($leaves as $id) $after = array_merge($after, $ancestors($id, $parents));
    $after = array_values(array_unique($after));
    if ($after !== $before) $products[] = ['id' => (int) $product->id(), 'before' => $before, 'after' => $after];
  }
  \Drupal::entityTypeManager()->getStorage('commerce_product')->resetCache($chunk);
}
$moves = array_filter($nodes, static fn($row, $id) => $row['parent'] !== ($originalParents[$id] ?? 0), ARRAY_FILTER_USE_BOTH);
$plan = ['apply' => $apply, 'moves' => $moves, 'products' => $products];
$root = dirname(__DIR__);
file_put_contents($root . '/.local/water-category-' . ($apply ? date('Ymd-His') : 'preview') . '.json', json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
echo 'Category moves: ', count($moves), '; product category updates: ', count($products), PHP_EOL;
foreach ($moves as $row) echo implode(' > ', $row['path']), PHP_EOL;
if (!$apply) { echo "Preview only; no database changes.\n"; return; }
$lock = \Drupal::lock();
if (!$lock->acquire('tv_catalog.category_tree', 900)) throw new RuntimeException('Kategorie są już aktualizowane.');
$indexes = [];
try {
  foreach (['tv_variant_filters', 'tv_faceted_products', 'tv_products'] as $id) if ($index = Index::load($id)) { $indexes[] = [$index, $index->getOption('index_directly')]; $index->setOption('index_directly', FALSE); }
  $transaction = \Drupal::database()->startTransaction();
  try {
    foreach ($moves as $id => $row) {
      $term = Term::load($id); $term->set('parent', $row['parent'])->save();
      $links = \Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'tv-catalog', 'link.uri' => 'internal:/kategoria/' . $id]);
      $target = \Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'tv-catalog', 'link.uri' => 'internal:/kategoria/' . $row['parent']]);
      if (!$links || !$target) throw new RuntimeException('Brakuje powiązanego elementu menu.');
      $parentLink = reset($target)->getPluginId();
      foreach ($links as $link) $link->set('parent', $parentLink)->save();
    }
    foreach (array_chunk($products, 50) as $chunk) {
      foreach ($chunk as $row) {
        $product = Product::load($row['id']);
        $now = array_map('intval', array_column($product->get('field_categories')->getValue(), 'target_id'));
        if ($now !== $row['before']) throw new RuntimeException('Kategorie produktu zmieniono podczas przygotowania planu.');
        $product->set('field_categories', array_map(static fn($id) => ['target_id' => $id], $row['after']));
        $product->save();
        if ($index = Index::load('tv_variant_filters')) foreach ($product->getVariations() as $variant) $index->trackItemsUpdated('entity:commerce_product_variation', [$variant->id() . ':' . $variant->language()->getId()]);
      }
      \Drupal::entityTypeManager()->getStorage('commerce_product')->resetCache(array_column($chunk, 'id'));
    }
    $result = \Drupal\tv_catalog\CategoryTree::run(TRUE);
    if ($result['summary']['created_terms']) throw new RuntimeException('Migracja nie powinna tworzyć nowych kategorii.');
    unset($transaction);
  } catch (Throwable $error) { $transaction->rollBack(); throw $error; }
} finally {
  foreach ($indexes as [$index, $direct]) $index->setOption('index_directly', $direct);
  $lock->release('tv_catalog.category_tree');
}
foreach (['tv_variant_filters', 'tv_faceted_products', 'tv_products'] as $id) if ($index = Index::load($id)) {
  while ($index->getTrackerInstance()->getRemainingItemsCount()) if (!$index->indexItems(50)) throw new RuntimeException('Indeksowanie zostało zatrzymane.');
}
echo "Applied; old aliases and category IDs preserved; indexes updated.\n";
