<?php
namespace Drupal\tv_catalog\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\tv_catalog\CategoryTree;

/** Reviewable, CSRF-protected update of native category content. */
final class CategoryUpdateForm extends FormBase {
  public function getFormId() { return 'tv_catalog_category_update'; }

  private static function options(FormStateInterface $state): array {
    $values = $state->getValue('options', []);
    return ['fill_descriptions' => (bool) ($values['fill_descriptions'] ?? TRUE), 'sync_menu' => (bool) ($values['sync_menu'] ?? TRUE), 'sync_names' => (bool) ($values['sync_names'] ?? FALSE)];
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['intro'] = ['#markup' => '<p>Aktualizuj kategorie z definicji dostarczonej razem z kodem sklepu. Najpierw przygotuj podgląd, a następnie zastosuj wskazane zmiany. Istniejące przypisania produktów i adresy pozostają zachowane.</p>'];
    $form['edit'] = ['#type' => 'link', '#title' => $this->t('Edytuj kategorie ręcznie'), '#url' => Url::fromRoute('entity.taxonomy_vocabulary.overview_form', ['taxonomy_vocabulary' => 'tv_categories']), '#prefix' => '<p>', '#suffix' => '</p>'];
    if ($last = \Drupal::state()->get('tv_catalog.category_update_last')) {
      $form['last'] = ['#type' => 'item', '#title' => $this->t('Ostatnia zakończona aktualizacja'), '#plain_text' => \Drupal::service('date.formatter')->format($last['time'], 'short') . ' — ' . $last['summary']['changed_categories'] . ' kategorii'];
    }
    $options = self::options($form_state);
    $form['options'] = ['#type' => 'fieldset', '#title' => $this->t('Zakres aktualizacji'), '#tree' => TRUE];
    $form['options']['fill_descriptions'] = ['#type' => 'checkbox', '#title' => $this->t('Uzupełnij puste opisy kategorii'), '#default_value' => $options['fill_descriptions'], '#description' => $this->t('Istniejące opisy zostaną zachowane.')];
    $form['options']['sync_menu'] = ['#type' => 'checkbox', '#title' => $this->t('Dopasuj tytuły i rodziców odnośników menu do kategorii'), '#default_value' => $options['sync_menu'], '#description' => $this->t('Własna kolejność i wyłączenie odnośnika pozostają bez zmian.')];
    $form['options']['sync_names'] = ['#type' => 'checkbox', '#title' => $this->t('Przywróć nazwy kategorii zgodnie z definicją projektu'), '#default_value' => $options['sync_names'], '#description' => $this->t('Domyślnie ręcznie zmienione nazwy zostają zachowane. Podgląd pokaże każdą proponowaną zmianę.')];
    $form['actions'] = ['#type' => 'actions', '#weight' => 100];
    $form['actions']['preview'] = ['#type' => 'submit', '#value' => $this->t('Pokaż plan aktualizacji'), '#submit' => ['::submitForm']];
    if ($plan = $form_state->get('category_plan')) {
      $summary = $plan['summary'];
      $form['plan'] = ['#type' => 'details', '#title' => $this->t('Plan aktualizacji'), '#open' => TRUE, '#weight' => 5];
      $form['plan']['summary'] = ['#type' => 'item', '#title' => $this->t('Podsumowanie'), '#plain_text' => $this->t('@changed z @total kategorii: nowe @new, aktualizacja danych @updated, nowe odnośniki @links, poprawki menu @menu, nowe adresy @aliases.', ['@changed' => $summary['changed_categories'], '@total' => $summary['defined'], '@new' => $summary['created_terms'], '@updated' => $summary['updated_terms'], '@links' => $summary['created_links'], '@menu' => $summary['updated_links'], '@aliases' => $summary['created_aliases']])];
      if ($plan['conflicts']) $form['plan']['conflicts'] = ['#theme' => 'item_list', '#title' => $this->t('Konflikty — zapis zablokowany'), '#items' => array_map(static fn($text) => ['#plain_text' => $text], $plan['conflicts'])];
      $rows = [];
      foreach ($plan['categories'] as $row) if ($row['actions']) $rows[] = [['data' => ['#plain_text' => implode(' → ', $row['path'])]], ['data' => ['#plain_text' => implode('; ', $row['actions'])]]];
      $form['plan']['table'] = ['#type' => 'table', '#header' => [$this->t('Kategoria'), $this->t('Zmiana')], '#rows' => $rows, '#empty' => $this->t('Kategorie są aktualne. Nie ma zmian do zapisania.')];
      $form['actions']['apply'] = ['#type' => 'submit', '#name' => 'apply_categories', '#value' => $this->t('Zaktualizuj dane kategorii'), '#button_type' => 'primary', '#submit' => ['::applyForm'], '#disabled' => !$summary['changed_categories'] || (bool) $plan['conflicts']];
    }
    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (($form_state->getTriggeringElement()['#name'] ?? '') !== 'apply_categories') return;
    $previous = $form_state->get('category_plan');
    try { $current = CategoryTree::run(FALSE, self::options($form_state)); }
    catch (\Throwable $error) { $form_state->setErrorByName('category_update_plan', $this->t('Nie udało się odczytać definicji kategorii. Szczegóły zapisano w dzienniku.')); \Drupal::logger('tv_catalog')->error('Category preview failed: @error', ['@error' => $error->getMessage()]); return; }
    if (!$previous || $previous['fingerprint'] !== $current['fingerprint'] || $current['conflicts'] || !$current['summary']['changed_categories']) $form_state->setErrorByName('category_update_plan', $this->t('Dane lub opcje zmieniły się od podglądu. Ponownie wybierz „Pokaż plan aktualizacji”.'));
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    try { $form_state->set('category_plan', CategoryTree::run(FALSE, self::options($form_state))); }
    catch (\Throwable $error) { $this->messenger()->addError($this->t('Nie udało się przygotować planu. Szczegóły zapisano w dzienniku.')); \Drupal::logger('tv_catalog')->error('Category preview failed: @error', ['@error' => $error->getMessage()]); }
    $form_state->setRebuild();
  }

  public function applyForm(array &$form, FormStateInterface $form_state): void {
    $operations = [[[self::class, 'applyBatch'], [self::options($form_state), $form_state->get('category_plan')['fingerprint']]]];
    foreach (['tv_variant_filters', 'tv_faceted_products', 'tv_products'] as $id) $operations[] = [[self::class, 'indexBatch'], [$id]];
    batch_set(['title' => $this->t('Aktualizacja kategorii'), 'operations' => $operations, 'finished' => [self::class, 'finishedBatch'], 'error_message' => $this->t('Aktualizacja nie została zakończona. Sprawdź dziennik i przygotuj ponownie plan.')]);
    $form_state->setRedirect('tv_catalog.category_update');
  }

  public static function applyBatch(array $options, string $fingerprint, array &$context): void {
    if (!\Drupal::currentUser()->hasPermission('administer taxonomy') || !\Drupal::currentUser()->hasPermission('administer menu')) throw new \RuntimeException('Brak uprawnień do aktualizacji kategorii i menu.');
    $lock = \Drupal::lock();
    if (!$lock->acquire('tv_catalog.category_tree', 900)) throw new \RuntimeException('Inna aktualizacja kategorii jest w toku. Spróbuj ponownie.');
    try {
      $plan = CategoryTree::run(FALSE, $options);
      if ($plan['fingerprint'] !== $fingerprint || $plan['conflicts']) throw new \RuntimeException('Plan kategorii zmienił się. Przygotuj ponownie podgląd.');
      $result = CategoryTree::run(TRUE, $options);
      $context['results']['summary'] = $result['summary'];
      $context['message'] = t('Zapisano dane kategorii.');
    } finally { $lock->release('tv_catalog.category_tree'); }
  }

  public static function indexBatch(string $id, array &$context): void {
    $index = \Drupal\search_api\Entity\Index::load($id);
    if (!$index || !$index->status()) return;
    $remaining = $index->getTrackerInstance()->getRemainingItemsCount();
    if (!$remaining) return;
    $context['sandbox']['total'] ??= $remaining;
    if (!$index->indexItems(50)) throw new \RuntimeException('Indeksowanie nie postępuje: ' . $id);
    $remaining = $index->getTrackerInstance()->getRemainingItemsCount();
    $context['finished'] = $remaining ? min(.99, max(.01, 1 - $remaining / $context['sandbox']['total'])) : 1;
    $context['message'] = t('Odświeżanie indeksu @name; pozostało @count.', ['@name' => $index->label(), '@count' => $remaining]);
  }

  public static function finishedBatch(bool $success, array $results, array $operations, string $elapsed): void {
    if ($success && isset($results['summary'])) {
      \Drupal::state()->set('tv_catalog.category_update_last', ['time' => time(), 'uid' => \Drupal::currentUser()->id(), 'summary' => $results['summary']]);
      \Drupal::messenger()->addStatus(t('Zaktualizowano dane @count kategorii i odświeżono wyszukiwanie.', ['@count' => $results['summary']['changed_categories']]));
      \Drupal::logger('tv_catalog')->notice('Category update completed: @count categories.', ['@count' => $results['summary']['changed_categories']]);
    } else \Drupal::messenger()->addError(t('Aktualizacja nie została w pełni zakończona. Sprawdź dziennik i przygotuj nowy podgląd.'));
  }
}
