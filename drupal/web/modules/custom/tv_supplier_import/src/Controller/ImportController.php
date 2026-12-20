<?php
namespace Drupal\tv_supplier_import\Controller;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\tv_supplier_import\Entity\Source;
use Drupal\tv_supplier_import\Jobs;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
final class ImportController extends ControllerBase {
  public function dashboard(): array {
    $build = ['#cache' => ['max-age' => 0]];
    $build['intro'] = ['#markup' => '<p>Źródła CSV, XML i API mają osobne klucze, mapowanie i harmonogramy. Najpierw pobierz plik do podglądu. Cena zakupu pozostaje prywatna, a produkty tworzone są domyślnie jako szkice.</p>'];
    $build['add'] = ['#type' => 'link', '#title' => 'Dodaj źródło', '#url' => Url::fromRoute('tv_supplier_import.add'), '#attributes' => ['class' => ['button', 'button--primary']]];
    $rows = [];
    foreach (Source::loadMultiple() as $source) {
      $s = $source->options();
      $key = $s['key_id'] ? \Drupal\key\Entity\Key::load($s['key_id']) : NULL;
      $rows[] = [
        ['data' => ['#plain_text' => $source->label()]], strtoupper($s['format']), $s['auth'] === 'none' ? 'Publiczne' : ($key ? 'Klucz podłączony' : 'Uzupełnij klucz'),
        $s['enabled'] && $s['interval'] ? 'Co ' . ($s['interval'] / 60) . ' min (cron/worker)' : 'Ręcznie',
        ['data' => ['#type' => 'link', '#title' => 'Konfiguracja', '#url' => Url::fromRoute('tv_supplier_import.source', ['source' => $source->id()])]],
        ['data' => ['#type' => 'link', '#title' => 'Pobierz / importuj', '#url' => Url::fromRoute('tv_supplier_import.run', ['source' => $source->id()])]],
      ];
    }
    $build['sources'] = ['#type' => 'table', '#header' => ['Źródło', 'Format', 'Dostęp', 'Synchronizacja', '', ''], '#rows' => $rows, '#empty' => 'Dodaj pierwsze źródło.'];
    $rows = [];
    $query = \Drupal::database()->select('tv_supplier_job', 'j')->fields('j', ['id', 'source_id', 'status', 'phase', 'processed', 'error_count', 'created'])->orderBy('id', 'DESC')->extend('Drupal\Core\Database\Query\PagerSelectExtender')->limit(25);
    foreach ($query->execute() as $job) $rows[] = [
      ['data' => ['#type' => 'link', '#title' => '#' . $job->id, '#url' => Url::fromRoute('tv_supplier_import.job', ['job' => $job->id])]], ['data' => ['#plain_text' => $job->source_id]], $job->status . ' / ' . $job->phase, $job->processed, $job->error_count, date('Y-m-d H:i', $job->created),
    ];
    $build['jobs'] = ['#type' => 'table', '#caption' => 'Historia pobrań i importów', '#header' => ['Zadanie', 'Źródło', 'Status / etap', 'Wiersze', 'Błędy', 'Utworzono'], '#rows' => $rows, '#empty' => 'Brak zadań.'];
    $build['pager'] = ['#type' => 'pager'];
    foreach (['hs_stock_csv.import' => 'Ręczny import CSV cen i stanów istniejących SKU', 'queue_ui.overview_form' => 'Zarządzaj kolejkami'] as $route => $title) $build[$route] = ['#type' => 'link', '#title' => $title, '#url' => Url::fromRoute($route), '#prefix' => '<p>', '#suffix' => '</p>'];
    return $build;
  }
  public function download(int $job): BinaryFileResponse {
    $data = Jobs::get($job);
    if (!$data) throw new NotFoundHttpException();
    $path = Jobs::path($job, (int) $data['page']);
    if (!is_file($path)) throw new NotFoundHttpException();
    $extension = ['csv' => 'csv', 'xml' => 'xml', 'json' => 'json', 'jsonl' => 'jsonl'][$data['options']['format']] ?? 'txt';
    $response = new BinaryFileResponse($path);
    $response->setContentDisposition('attachment', $data['source_id'] . '-' . $job . '-strona-' . $data['page'] . '.' . $extension);
    $response->headers->set('Content-Type', 'application/octet-stream');
    $response->headers->set('Cache-Control', 'private, no-store');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    return $response;
  }
}
