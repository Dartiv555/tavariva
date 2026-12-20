<?php
namespace Drupal\tv_catalog;

use Drupal\Component\Serialization\Yaml;
use Drupal\taxonomy\Entity\Term;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\path_alias\Entity\PathAlias;

/** Installs native taxonomy and menu content without replacing merchant data. */
final class CategoryTree {
  public static function definition(): array {
    $path = \Drupal::service('extension.list.module')->getPath('tv_catalog');
    return Yaml::decode(file_get_contents($path . '/data/category-tree.yml'));
  }

  public static function paths(): array {
    $paths = [];
    foreach (self::definition() as $root => $groups) {
      $paths[] = [$root];
      foreach ($groups as $group => $leaves) {
        $paths[] = [$root, $group];
        foreach ($leaves as $leaf) $paths[] = [$root, $group, $leaf];
      }
    }
    return $paths;
  }

  public static function run(bool $apply = FALSE): array {
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    $existing = [];
    foreach ($storage->loadTree('tv_categories') as $term) {
      foreach ($term->parents as $parent) $existing[$parent . '|' . $term->name] = (int) $term->tid;
    }
    $managed = \Drupal::state()->get('tv_catalog.category_tree', []);
    $ids = []; $links = []; $rows = [];
    $counts = ['defined' => count(self::paths()), 'roots' => count(self::definition()), 'created_terms' => 0, 'created_links' => 0, 'created_aliases' => 0, 'reused_terms' => 0, 'apply' => $apply];
    $db = \Drupal::database();
    $transaction = $apply ? $db->startTransaction() : NULL;
    try {
      foreach (self::paths() as $position => $path) {
        $key = implode(' / ', $path);
        $name = end($path);
        $parentPath = array_slice($path, 0, -1);
        $parentKey = implode(' / ', $parentPath);
        $parent = $parentPath ? $ids[$parentKey] : 0;
        $term = NULL;
        if (!empty($managed[$key])) {
          $matches = $storage->loadByProperties(['uuid' => $managed[$key], 'vid' => 'tv_categories']);
          $term = $matches ? reset($matches) : NULL;
          if ($term && (int) $term->get('parent')->target_id !== $parent) throw new \RuntimeException('Kategoria została przeniesiona ręcznie; sprawdź definicję przed ponowieniem: ' . $key);
        }
        $id = $term ? (int) $term->id() : ($existing[$parent . '|' . $name] ?? NULL);
        if (!$id) {
          $counts['created_terms']++;
          if ($apply) {
            $description = count($path) < 3
              ? 'Wybierz podkategorię w dziale „' . $name . '” i zawęź ofertę do potrzebnego rodzaju produktu.'
              : 'Przeglądaj produkty z kategorii „' . $name . '”. Porównaj dostępne warianty, parametry i ceny.';
            $term = Term::create(['vid' => 'tv_categories', 'name' => $name, 'parent' => $parent, 'langcode' => 'pl', 'weight' => $position, 'description' => ['value' => $description, 'format' => 'plain_text']]);
            $term->save(); $id = (int) $term->id();
          }
          else $id = -($position + 1);
        }
        else { $counts['reused_terms']++; if ($apply && !$term) $term = Term::load($id); }
        $ids[$key] = $id;
        $rows[] = ['path' => $path, 'id' => $id];
        if (!$apply) continue;
        $managed[$key] = $term->uuid();
        $uri = 'internal:/kategoria/' . $id;
        $menuStorage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
        $matches = $menuStorage->loadByProperties(['menu_name' => 'tv-catalog', 'link.uri' => $uri]);
        if (!$matches) {
          // Also recognise an existing link using a human-readable alias.
          $alias = \Drupal::service('path_alias.manager')->getAliasByPath('/kategoria/' . $id, 'pl');
          $matches = $menuStorage->loadByProperties(['menu_name' => 'tv-catalog', 'link.uri' => 'internal:' . $alias]);
        }
        if ($matches) $link = reset($matches);
        else {
          $link = MenuLinkContent::create(['menu_name' => 'tv-catalog', 'title' => $term->label(), 'link' => ['uri' => $uri], 'parent' => $parentPath ? $links[$parentKey] : '', 'expanded' => TRUE, 'enabled' => TRUE, 'weight' => $position, 'langcode' => 'pl']);
          $link->save(); $counts['created_links']++;
        }
        $links[$key] = $link->getPluginId();
        $aliasStorage = \Drupal::entityTypeManager()->getStorage('path_alias');
        if (!$aliasStorage->loadByProperties(['path' => '/kategoria/' . $id, 'langcode' => 'pl'])) {
          $slugs = array_map(static function ($label) {
            $ascii = mb_strtolower(\Drupal::transliteration()->transliterate($label, 'pl'));
            return trim(preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
          }, $path);
          $alias = '/kategoria/' . implode('/', $slugs);
          if ($aliasStorage->loadByProperties(['alias' => $alias, 'langcode' => 'pl'])) throw new \RuntimeException('Adres jest już zajęty: ' . $alias);
          PathAlias::create(['path' => '/kategoria/' . $id, 'alias' => $alias, 'langcode' => 'pl'])->save();
          $counts['created_aliases']++;
        }
      }
      if ($apply) \Drupal::state()->set('tv_catalog.category_tree', $managed);
      unset($transaction);
    }
    catch (\Throwable $error) { if ($transaction) $transaction->rollBack(); throw $error; }
    return ['summary' => $counts, 'categories' => $rows];
  }
}
