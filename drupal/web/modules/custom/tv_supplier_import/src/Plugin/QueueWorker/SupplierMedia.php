<?php
namespace Drupal\tv_supplier_import\Plugin\QueueWorker;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\Queue\DelayedRequeueException;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\File\FileSystemInterface;
use Drupal\tv_supplier_import\Transport;
use Drupal\tv_supplier_import\Jobs;
use Drupal\tv_supplier_import\Entity\Source;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;

#[QueueWorker(id: 'tv_supplier_media', title: new TranslatableMarkup('Tavariva — zdjęcia dostawców'), cron: ['time' => 15])]
final class SupplierMedia extends QueueWorkerBase {
  public function processItem($data): void {
    $lock = \Drupal::lock(); $key = 'tv_supplier_image:' . (int) $data['variant_id'];
    if (!$lock->acquire($key, 360)) throw new DelayedRequeueException(60);
    $temp = NULL;
    try {
      $map = \Drupal::database()->select('tv_supplier_item', 'i')->fields('i')->condition('source_id', $data['source_id'])->condition('variation_id', $data['variant_id'])->execute()->fetchAssoc();
      $variant = ProductVariation::load($data['variant_id']);
      $hash = hash('sha256', $data['url']);
      if (!$map || !$variant || $map['checksum'] !== $data['checksum'] || (!$variant->get('field_variant_image')->isEmpty() && (!$data['overwrite'] || $map['image_hash'] === $hash))) return;
      $settings = Source::defaults(); $settings['auth'] = 'none'; $settings['max_mb'] = 15;
      $directory = 'private://supplier-import/images'; \Drupal::service('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY);
      $temp = \Drupal::service('file_system')->realpath($directory) . '/' . $data['variant_id'] . '-' . $hash;
      Transport::download($data['url'], $temp, $settings);
      $info = @getimagesize($temp);
      $extension = $info ? ([IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? NULL) : NULL;
      if (!$extension || $info[0] * $info[1] > 25000000) throw new \RuntimeException('Nieobsługiwany format lub zbyt duże zdjęcie.');
      $public = 'public://supplier-images/' . $data['source_id']; \Drupal::service('file_system')->prepareDirectory($public, FileSystemInterface::CREATE_DIRECTORY);
      $uri = $public . '/' . $hash . '.' . $extension;
      $files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
      $file = $files ? reset($files) : NULL;
      if (!$file) {
        $destination = \Drupal::service('file_system')->realpath($public) . '/' . $hash . '.' . $extension;
        if (!copy($temp, $destination)) throw new \RuntimeException('Nie można zapisać zdjęcia.');
        $file = File::create(['uri' => $uri, 'filename' => $hash . '.' . $extension, 'filemime' => $info['mime'], 'status' => 1, 'uid' => 1]); $file->save();
      }
      $mediaType = \Drupal\media\Entity\MediaType::load('tv_image');
      $field = $mediaType->getSource()->getConfiguration()['source_field'];
      $media = Media::create(['bundle' => 'tv_image', 'name' => mb_substr($variant->label(), 0, 255), 'status' => TRUE, 'uid' => 1, $field => ['target_id' => $file->id(), 'alt' => mb_substr($variant->label(), 0, 512)]]); $media->save();
      $variant->set('field_variant_image', $media->id())->save();
      if (($product = $variant->getProduct()) && $product->get('field_product_images')->isEmpty()) $product->set('field_product_images', $media->id())->save();
      \Drupal::database()->update('tv_supplier_item')->fields(['image_hash' => $hash])->condition('source_id', $data['source_id'])->condition('variation_id', $variant->id())->execute();
    } catch (\Throwable) {
      $data['attempt'] = (int) ($data['attempt'] ?? 0) + 1;
      if ($data['attempt'] < 3) { \Drupal::queue('tv_supplier_media')->createItem($data); }
      else {
        \Drupal::database()->update('tv_supplier_job')->expression('media_errors', 'media_errors + 1')->condition('id', $data['job_id'])->execute();
        Jobs::error((int) $data['job_id'], 0, 'Nie udało się pobrać zdjęcia wariantu ' . (int) $data['variant_id'] . '. Produkt i pozostałe dane zachowano.');
      }
    } finally { if ($temp && is_file($temp)) unlink($temp); $lock->release($key); }
  }
}
