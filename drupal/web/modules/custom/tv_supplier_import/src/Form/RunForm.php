<?php
namespace Drupal\tv_supplier_import\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\tv_supplier_import\Entity\Source;
use Drupal\tv_supplier_import\Jobs;
use Drupal\tv_supplier_import\ImportException;

final class RunForm extends FormBase {
  public function getFormId(): string { return 'tv_supplier_run_form'; }
  public function buildForm(array $form, FormStateInterface $form_state, ?Source $source = NULL): array {
    if (!$source) throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    $form_state->set('source_id', $source->id());
    $form['source'] = ['#type' => 'item', '#title' => 'Źródło', '#plain_text' => $source->label()];
    $form['help'] = ['#markup' => '<p>„Pobierz plik do podglądu” zapisuje prywatną kopię bez zmian produktów. „Pobierz i importuj” aktualizuje tylko produkty należące do tego źródła. Zadanie trafia do kolejki; możesz śledzić postęp i pobrać oryginalny plik. Duże importy uruchamiaj przez pracownika CLI.</p>'];
    $form['upload'] = ['#type' => 'managed_file', '#title' => 'Opcjonalnie: plik z komputera', '#upload_location' => 'private://supplier-import/uploads', '#upload_validators' => ['FileExtension' => ['extensions' => 'csv xml json jsonl ndjson txt'], 'FileSizeLimit' => ['fileLimit' => min(2147483648, $source->options()['max_mb'] * 1048576)]], '#description' => 'Przesłanie pliku pomija połączenie z API. Format i mapowanie pochodzą z konfiguracji źródła. Limit przeglądarki zależy także od PHP; duże pliki pobieraj bezpośrednio z API.'];
    $form['actions'] = ['#type' => 'actions'];
    foreach (['download' => 'Pobierz plik do podglądu', 'import' => 'Pobierz i importuj'] as $mode => $label) $form['actions'][$mode] = ['#type' => 'submit', '#value' => $label, '#name' => $mode];
    $form['edit'] = ['#type' => 'link', '#title' => 'Edytuj mapowanie i klucz API', '#url' => Url::fromRoute('tv_supplier_import.source', ['source' => $source->id()])];
    return $form;
  }
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $source = Source::load($form_state->get('source_id'));
    $fileId = $form_state->getValue('upload')[0] ?? NULL;
    $file = $fileId ? \Drupal\file\Entity\File::load($fileId) : NULL;
    try {
      $id = Jobs::create($source, $form_state->getTriggeringElement()['#name'], $file?->getFileUri());
      $this->messenger()->addStatus('Zadanie dodane do kolejki.');
      $form_state->setRedirect('tv_supplier_import.job', ['job' => $id]);
    } catch (ImportException $e) { $this->messenger()->addError($e->getMessage()); $form_state->setRebuild(); }
  }
}
