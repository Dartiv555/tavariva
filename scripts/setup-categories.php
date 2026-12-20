<?php
/** Preview by default. TAVARIVA_CATEGORIES_APPLY=1 enables native content writes. */
use Drupal\tv_catalog\CategoryTree;
$apply = getenv('TAVARIVA_CATEGORIES_APPLY') === '1';
$lock = \Drupal::lock();
if (!$lock->acquire('tv_catalog.category_tree', 900)) throw new RuntimeException('Struktura kategorii jest już aktualizowana.');
try {
  $result = CategoryTree::run($apply);
  $suffix = $apply ? 'applied-' . date('Ymd-His') : 'preview';
  file_put_contents(dirname(__DIR__) . '/.local/category-tree-' . $suffix . '.json', json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
  echo json_encode($result['summary'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
  echo $apply ? "Kategorie i menu zapisane. Istniejące przypisania produktów zachowano.\n" : "Podgląd; żadnych zmian w bazie.\n";
}
finally { $lock->release('tv_catalog.category_tree'); }
