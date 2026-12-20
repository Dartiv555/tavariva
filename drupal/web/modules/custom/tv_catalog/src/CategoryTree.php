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

  public static function paths(?array $definition = NULL): array {
    $paths = [];
    foreach ($definition ?? self::definition() as $root => $groups) {
      $paths[] = [$root];
      foreach ($groups as $group => $leaves) {
        $paths[] = [$root, $group];
        foreach ($leaves as $leaf) $paths[] = [$root, $group, $leaf];
      }
    }
    return $paths;
  }

  public static function run(bool $apply = FALSE, array $options = [], ?array $definition = NULL): array {
    $options += ['fill_descriptions' => FALSE, 'sync_menu' => FALSE, 'sync_names' => FALSE];
    $definition ??= self::definition();
    $paths = self::paths($definition);
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    $existing = []; $byName = [];
    foreach ($storage->loadTree('tv_categories') as $term) {
      foreach ($term->parents as $parent) $existing[$parent . '|' . $term->name] = (int) $term->tid;
      $byName[$term->name][] = (int) $term->tid;
    }
    $managed = \Drupal::state()->get('tv_catalog.category_tree', []);
    $ids = []; $links = []; $rows = []; $conflicts = [];
    $counts = ['defined' => count($paths), 'roots' => count($definition), 'created_terms' => 0, 'created_links' => 0, 'created_aliases' => 0, 'reused_terms' => 0, 'updated_terms' => 0, 'updated_links' => 0, 'changed_categories' => 0, 'apply' => $apply];
    $db = \Drupal::database();
    $transaction = $apply ? $db->startTransaction() : NULL;
    try {
      foreach ($paths as $position => $path) {
        $actions = []; $before = [];
        $key = implode(' / ', $path);
        $name = end($path);
        $parentPath = array_slice($path, 0, -1);
        $parentKey = implode(' / ', $parentPath);
        $parent = $parentPath ? $ids[$parentKey] : 0;
        $term = NULL;
        if (!empty($managed[$key])) {
          $matches = $storage->loadByProperties(['uuid' => $managed[$key], 'vid' => 'tv_categories']);
          $term = $matches ? reset($matches) : NULL;
        }
        $id = $term ? (int) $term->id() : ($existing[$parent . '|' . $name] ?? NULL);
        // An older installation may have this category in a different branch.
        // Block duplicate creation and require the reviewed content migration.
        if (!$id && count($byName[$name] ?? []) === 1) $id = $byName[$name][0];
        if ($id && !$term) $term = Term::load($id);
        if ($term && (int) $term->get('parent')->target_id !== $parent) $conflicts[] = 'Kategoria istnieje w innej gałęzi: ' . $key . '. Uzgodnij hierarchię przed aktualizacją; nie utworzono duplikatu.';
        $descriptionName = $term && !$options['sync_names'] ? $term->label() : $name;
        $description = count($path) < 3
          ? 'Wybierz podkategorię w dziale „' . $descriptionName . '” i zawęź ofertę do potrzebnego rodzaju produktu.'
          : 'Przeglądaj produkty z kategorii „' . $descriptionName . '”. Porównaj dostępne warianty, parametry i ceny.';
        if (!$id) {
          $counts['created_terms']++;
          $actions[] = 'Dodaj kategorię';
          if ($apply) {
            $term = Term::create(['vid' => 'tv_categories', 'name' => $name, 'parent' => $parent, 'langcode' => 'pl', 'weight' => $position, 'description' => ['value' => $description, 'format' => 'plain_text']]);
            $term->save(); $id = (int) $term->id();
          }
          else $id = -($position + 1);
        }
        else {
          $counts['reused_terms']++;
          $before['term'] = [$term->uuid(), $term->label(), (int) $term->get('parent')->target_id, (string) $term->get('description')->value, (string) $term->get('description')->format, $term->isPublished()];
          $changed = FALSE;
          if ($options['sync_names'] && $term->label() !== $name) {
            $actions[] = 'Nazwa: „' . $term->label() . '” → „' . $name . '”'; $changed = TRUE;
            if ($apply) $term->setName($name);
          }
          if ($options['fill_descriptions'] && trim((string) $term->get('description')->value) === '') {
            $actions[] = 'Uzupełnij pusty opis'; $changed = TRUE;
            if ($apply) $term->set('description', ['value' => $description, 'format' => 'plain_text']);
          }
          if ($changed) { $counts['updated_terms']++; if ($apply) $term->save(); }
        }
        $ids[$key] = $id;
        if ($apply) $managed[$key] = $term->uuid();
        $uri = 'internal:/kategoria/' . $id;
        $menuStorage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
        $matches = $id > 0 ? $menuStorage->loadByProperties(['menu_name' => 'tv-catalog', 'link.uri' => $uri]) : [];
        if (!$matches && $id > 0) {
          // Also recognise an existing link using a human-readable alias.
          $alias = \Drupal::service('path_alias.manager')->getAliasByPath('/kategoria/' . $id, 'pl');
          $matches = $menuStorage->loadByProperties(['menu_name' => 'tv-catalog', 'link.uri' => 'internal:' . $alias]);
        }
        $targetParent = $parentPath ? $links[$parentKey] : '';
        $targetTitle = $term && !$options['sync_names'] ? $term->label() : $name;
        if ($matches) {
          $link = reset($matches);
          $before['menu'] = [$link->uuid(), $link->label(), $link->getParentId(), $link->isEnabled(), $link->getWeight()];
          if ($options['sync_menu'] && ($link->label() !== $targetTitle || $link->getParentId() !== $targetParent)) {
            $actions[] = 'Zsynchronizuj tytuł lub rodzica w menu'; $counts['updated_links']++;
            if ($apply) $link->set('title', $targetTitle)->set('parent', $targetParent)->save();
          }
          $links[$key] = $link->getPluginId();
        }
        else {
          $actions[] = 'Dodaj odnośnik w menu'; $counts['created_links']++;
          if ($apply) {
            $link = MenuLinkContent::create(['menu_name' => 'tv-catalog', 'title' => $targetTitle, 'link' => ['uri' => $uri], 'parent' => $targetParent, 'expanded' => TRUE, 'enabled' => TRUE, 'weight' => $position, 'langcode' => 'pl']);
            $link->save(); $links[$key] = $link->getPluginId();
          }
          else $links[$key] = 'planned:' . $key;
        }
        $aliasStorage = \Drupal::entityTypeManager()->getStorage('path_alias');
        $aliases = $id > 0 ? $aliasStorage->loadByProperties(['path' => '/kategoria/' . $id]) : [];
        ksort($aliases, SORT_NUMERIC);
        $before['aliases'] = array_map(static fn($alias) => [$alias->id(), $alias->getAlias(), $alias->language()->getId()], $aliases);
        if (!$aliases) {
          $slugs = array_map(static function ($label) {
            $ascii = mb_strtolower(\Drupal::transliteration()->transliterate($label, 'pl'));
            return trim(preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
          }, $path);
          $alias = '/kategoria/' . implode('/', $slugs);
          if ($aliasStorage->loadByProperties(['alias' => $alias])) $conflicts[] = 'Adres jest już zajęty: ' . $alias;
          $actions[] = 'Dodaj adres: ' . $alias;
          if ($apply && !$conflicts) PathAlias::create(['path' => '/kategoria/' . $id, 'alias' => $alias, 'langcode' => 'pl'])->save();
          $counts['created_aliases']++;
        }
        if ($actions) $counts['changed_categories']++;
        $rows[] = ['path' => $path, 'id' => $id, 'actions' => $actions, 'before' => $before];
      }
      if ($apply && $conflicts) throw new \RuntimeException(implode(' ', array_unique($conflicts)));
      if ($apply) \Drupal::state()->set('tv_catalog.category_tree', $managed);
      unset($transaction);
    }
    catch (\Throwable $error) { if ($transaction) $transaction->rollBack(); throw $error; }
    return ['summary' => $counts, 'categories' => $rows, 'conflicts' => array_values(array_unique($conflicts)), 'fingerprint' => hash('sha256', serialize([$options, $rows, $conflicts]))];
  }
}
