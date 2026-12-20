<?php
use Drupal\tv_catalog\CategoryTree;
use Drupal\taxonomy\Entity\Term;
function category_update_check($ok, $message) { if (!$ok) throw new RuntimeException($message); }
$switcher = \Drupal::service('account_switcher');
$switcher->switchTo(new \Drupal\Core\Session\AnonymousUserSession());
try {
  $denied = FALSE; $context = [];
  try { \Drupal\tv_catalog\Form\CategoryUpdateForm::applyBatch([], 'not-a-plan', $context); } catch (RuntimeException $error) { $denied = str_contains($error->getMessage(), 'Brak uprawnień'); }
  category_update_check($denied, 'Batch callback must independently enforce permissions.');
} finally { $switcher->switchBack(); }
$name = 'TEST AKTUALIZACJI ' . bin2hex(random_bytes(4));
$definition = [$name => ['Grupa testowa' => ['Liść testowy']]];
$options = ['fill_descriptions' => TRUE, 'sync_menu' => TRUE, 'sync_names' => FALSE];
$ids = [];
try {
  $plan = CategoryTree::run(FALSE, $options, $definition);
  category_update_check($plan['summary']['created_terms'] === 3 && $plan['summary']['created_links'] === 3 && $plan['summary']['created_aliases'] === 3, 'Preview must include categories, menus and aliases.');
  $written = CategoryTree::run(TRUE, $options, $definition);
  $ids = array_column($written['categories'], 'id');
  category_update_check(CategoryTree::run(FALSE, $options, $definition)['summary']['changed_categories'] === 0, 'Update must be idempotent.');
  $root = Term::load($ids[0]); $root->setName($name . ' RĘCZNA')->set('description', ['value' => 'Własny opis sprzedawcy', 'format' => 'plain_text'])->save();
  $leaf = Term::load($ids[2]); $leaf->set('description', [])->save();
  $aliases = \Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['path' => '/kategoria/' . $root->id()]);
  $oldAlias = reset($aliases)->getAlias();
  $plan = CategoryTree::run(FALSE, $options, $definition);
  category_update_check($plan['summary']['updated_terms'] === 1 && $plan['summary']['updated_links'] === 1, 'Preview must detect blank description and menu mismatch.');
  category_update_check($plan['fingerprint'] === CategoryTree::run(FALSE, $options, $definition)['fingerprint'], 'Reading an empty field must not invalidate an unchanged preview.');
  CategoryTree::run(TRUE, $options, $definition);
  $root = Term::load($ids[0]);
  category_update_check($root->label() === $name . ' RĘCZNA' && $root->get('description')->value === 'Własny opis sprzedawcy', 'Merchant name/description must be preserved.');
  category_update_check(Term::load($ids[2])->get('description')->value !== '', 'Blank description not filled.');
  $options['sync_names'] = TRUE;
  $plan = CategoryTree::run(FALSE, $options, $definition);
  category_update_check($plan['summary']['updated_terms'] === 1, 'Name reset must be explicit.');
  CategoryTree::run(TRUE, $options, $definition);
  category_update_check(Term::load($ids[0])->label() === $name, 'Explicit name update failed.');
  category_update_check(\Drupal::service('path_alias.manager')->getAliasByPath('/kategoria/' . $ids[0], 'pl') === $oldAlias, 'Existing URL must remain unchanged.');
  $leaf = Term::load($ids[2]); $leaf->set('parent', 0)->save();
  $managed = \Drupal::state()->get('tv_catalog.category_tree', []);
  unset($managed[$name . ' / Grupa testowa / Liść testowy']);
  \Drupal::state()->set('tv_catalog.category_tree', $managed);
  $plan = CategoryTree::run(FALSE, $options, $definition);
  category_update_check(count($plan['conflicts']) === 1, 'Manual hierarchy change must be a conflict.');
  category_update_check($plan['summary']['created_terms'] === 0, 'Legacy category in another branch must not be duplicated.');
  $failed = FALSE;
  try { CategoryTree::run(TRUE, $options, $definition); } catch (RuntimeException $error) { $failed = TRUE; }
  category_update_check($failed, 'Conflicting apply must fail.');
  echo "PASS: accurate preview, creation, idempotency, merchant data preservation, explicit renaming, menu sync, aliases and hierarchy conflict.\n";
} finally {
  foreach (array_reverse($ids) as $id) {
    foreach (\Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'tv-catalog', 'link.uri' => 'internal:/kategoria/' . $id]) as $link) $link->delete();
    foreach (\Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['path' => '/kategoria/' . $id]) as $alias) $alias->delete();
    if ($term = Term::load($id)) $term->delete();
  }
  $managed = \Drupal::state()->get('tv_catalog.category_tree', []);
  foreach (array_keys($managed) as $key) if ($key === $name || str_starts_with($key, $name . ' / ')) unset($managed[$key]);
  \Drupal::state()->set('tv_catalog.category_tree', $managed);
}
