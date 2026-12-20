<?php
namespace Drupal\tv_supplier_import;
use Drupal\Core\File\FileSystemInterface;
use Drupal\tv_supplier_import\Entity\Source;

final class Jobs {
  public const ACTIVE = ['queued', 'running', 'retry'];
  public static function get(int $id): ?array {
    $row = \Drupal::database()->select('tv_supplier_job', 'j')->fields('j')->condition('id', $id)->execute()->fetchAssoc();
    if (!$row) return NULL;
    $row['options'] = json_decode($row['settings'], TRUE, 64, JSON_THROW_ON_ERROR);
    return $row;
  }
  public static function path(int $id, int $page = 1, string $extension = 'data'): string {
    if ($id < 1 || $page < 1 || !in_array($extension, ['data', 'ndjson'], TRUE)) throw new ImportException('Nieprawidłowy plik zadania.');
    $directory = 'private://supplier-import/jobs/' . $id;
    if (!\Drupal::service('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) throw new ImportException('Brak prywatnego katalogu plików importu.');
    return \Drupal::service('file_system')->realpath($directory) . '/' . $page . '.' . $extension;
  }
  public static function create(Source $source, string $mode, ?string $upload = NULL): int {
    if (!in_array($mode, ['download', 'import'], TRUE)) throw new ImportException('Nieprawidłowy tryb zadania.');
    $lock = \Drupal::lock(); $key = 'tv_supplier_start:' . $source->id();
    if (!$lock->acquire($key, 30)) throw new ImportException('Inne zadanie jest właśnie uruchamiane.');
    $id = 0;
    try {
      if (\Drupal::database()->select('tv_supplier_job', 'j')->condition('source_id', $source->id())->condition('status', self::ACTIVE, 'IN')->countQuery()->execute()->fetchField()) throw new ImportException('To źródło ma aktywne zadanie. Poczekaj na zakończenie albo je anuluj.');
      $options = $source->options();
      if (!$upload) Transport::credentials($options);
      if ($upload) $options['pagination'] = FALSE;
      $now = \Drupal::time()->getCurrentTime();
      $id = (int) \Drupal::database()->insert('tv_supplier_job')->fields(['source_id' => $source->id(), 'settings' => json_encode($options, JSON_THROW_ON_ERROR), 'mode' => $mode, 'status' => 'queued', 'phase' => $upload ? 'normalize' : 'download', 'page' => 1, 'created' => $now, 'changed' => $now])->execute();
      if ($upload) {
        $file = fopen($upload, 'rb'); $destination = fopen(self::path($id), 'wb');
        if (!$file || !$destination) throw new ImportException('Nie można otworzyć przesłanego pliku.');
        try { $bytes = stream_copy_to_stream($file, $destination, $options['max_mb'] * 1048576 + 1); } finally { fclose($file); fclose($destination); }
        if ($bytes > $options['max_mb'] * 1048576) { self::update($id, ['status' => 'failed', 'message' => 'Przesłany plik jest zbyt duży.']); throw new ImportException('Przesłany plik jest zbyt duży.'); }
      }
      \Drupal::state()->set('tv_supplier_last:' . $source->id(), $now);
      self::enqueue($id);
      return $id;
    } catch (\Throwable $e) {
      if ($id) self::update($id, ['status' => 'failed', 'message' => 'Nie udało się przygotować pliku zadania.']);
      throw $e;
    } finally { $lock->release($key); }
  }
  public static function update(int $id, array $fields): void {
    $fields['changed'] = \Drupal::time()->getCurrentTime();
    \Drupal::database()->update('tv_supplier_job')->fields($fields)->condition('id', $id)->execute();
  }
  public static function enqueue(int $id): void { \Drupal::queue('tv_supplier_import')->createItem(['id' => $id]); }
  public static function error(int $id, int $row, string $message): void {
    if ((int) \Drupal::database()->select('tv_supplier_error', 'e')->condition('job_id', $id)->countQuery()->execute()->fetchField() < 500) \Drupal::database()->insert('tv_supplier_error')->fields(['job_id' => $id, 'row_no' => $row, 'message' => mb_substr($message, 0, 500)])->execute();
  }
  public static function schedule(): void {
    $now = \Drupal::time()->getCurrentTime();
    foreach (Source::loadMultiple() as $source) {
      $s = $source->options();
      if (!$s['enabled'] || !$s['interval'] || $now < \Drupal::state()->get('tv_supplier_last:' . $source->id(), 0) + $s['interval']) continue;
      try { self::create($source, 'import'); } catch (ImportException) { /* Another run or missing credentials; visible on the source page. */ }
    }
    // Recover a worker killed between committing its checkpoint and enqueueing.
    $ids = \Drupal::database()->select('tv_supplier_job', 'j')->fields('j', ['id'])->condition('status', self::ACTIVE, 'IN')->condition('changed', $now - 1800, '<')->range(0, 50)->execute()->fetchCol();
    foreach ($ids as $id) { self::update((int) $id, ['message' => 'Wznowiono zadanie od ostatniego punktu zapisu.']); self::enqueue((int) $id); }
  }
}
