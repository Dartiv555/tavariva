<?php

namespace Drupal\tv_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\Plugin\Field\FieldFormatter\EntityReferenceFormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[FieldFormatter(id: 'tv_documents', label: new TranslatableMarkup('Pliki Tavariva'), field_types: ['entity_reference'])]
final class DocumentsFormatter extends EntityReferenceFormatterBase {
  public static function isApplicable(FieldDefinitionInterface $field_definition): bool {
    return $field_definition->getSetting('target_type') === 'media';
  }
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $documents = [];
    $cache = new CacheableMetadata();
    foreach ($this->getEntitiesToView($items, $langcode) as $media) {
      $cache->addCacheableDependency($media);
      if ($media->getSource()->getPluginId() !== 'file') { continue; }
      $source = $media->getSource()->getConfiguration()['source_field'];
      $file = $media->get($source)->entity;
      if (!$file) { continue; }
      $cache->addCacheableDependency($file);
      $documents[] = [
        'label' => $media->label(), 'url' => $file->createFileUrl(),
        'extension' => strtoupper(pathinfo($file->getFilename(), PATHINFO_EXTENSION)),
        'size' => \Drupal\Core\StringTranslation\ByteSizeMarkup::create($file->getSize()),
      ];
    }
    if (!$documents) { return []; }
    $build = [0 => ['#theme' => 'tv_documents', '#documents' => $documents]];
    $cache->applyTo($build);
    return $build;
  }
}
