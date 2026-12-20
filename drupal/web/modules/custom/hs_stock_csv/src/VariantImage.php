<?php

namespace Drupal\hs_stock_csv;

/**
 * Resolves a publicly downloadable variant image without exposing private files.
 */
final class VariantImage {

  public static function url($variation, $account): string {
    foreach ([$variation, $variation->getProduct()] as $entity) {
      if (!$entity || !$entity->access('view', $account)) { continue; }
      if ($url = self::imageField($entity, $account)) { return $url; }
      foreach ($entity->getFieldDefinitions() as $name => $definition) {
        if (!in_array($definition->getType(), ['entity_reference', 'entity_reference_revisions'], TRUE) || $definition->getSetting('target_type') !== 'media') { continue; }
        $field = $entity->get($name);
        if (!$field->access('view', $account)) { continue; }
        foreach ($field->referencedEntities() as $media) {
          if ($media->access('view', $account) && ($url = self::imageField($media, $account))) { return $url; }
        }
      }
    }
    return '';
  }

  private static function imageField($entity, $account): string {
    foreach ($entity->getFieldDefinitions() as $name => $definition) {
      if ($definition->getType() !== 'image') { continue; }
      $field = $entity->get($name);
      if (!$field->access('view', $account)) { continue; }
      foreach ($field as $item) {
        $file = $item->entity;
        if ($file && str_starts_with($file->getFileUri(), 'public://')) {
          return \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
        }
      }
    }
    return '';
  }

}
