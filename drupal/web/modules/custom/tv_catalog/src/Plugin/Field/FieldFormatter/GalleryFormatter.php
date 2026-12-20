<?php

namespace Drupal\tv_catalog\Plugin\Field\FieldFormatter;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\Plugin\Field\FieldFormatter\EntityReferenceFormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Entity\ImageStyle;

#[FieldFormatter(id: 'tv_gallery', label: new TranslatableMarkup('Galeria Tavariva'), field_types: ['entity_reference'])]
final class GalleryFormatter extends EntityReferenceFormatterBase {

  public static function isApplicable(FieldDefinitionInterface $field_definition): bool {
    return $field_definition->getSetting('target_type') === 'media';
  }

  public static function defaultSettings(): array {
    return ['card' => FALSE] + parent::defaultSettings();
  }

  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $photos = [];
    $cache = new CacheableMetadata();
    $card = $this->getSetting('card');
    $style = ImageStyle::load($card ? 'tv_product_card' : 'tv_product_large');
    if ($style) { $cache->addCacheableDependency($style); }
    foreach ($this->getEntitiesToView($items, $langcode) as $media) {
      $cache->addCacheableDependency($media);
      if ($media->getSource()->getPluginId() !== 'image') { continue; }
      $source = $media->getSource()->getConfiguration()['source_field'];
      $image = $media->get($source)->first();
      $file = $image?->entity;
      if (!$file) { continue; }
      $cache->addCacheableDependency($file);
      $uri = $file->getFileUri();
      $thumb = ImageStyle::load('tv_product_thumb');
      $small = ImageStyle::load('tv_product_card_small');
      if ($thumb) { $cache->addCacheableDependency($thumb); }
      if ($small) { $cache->addCacheableDependency($small); }
      $photos[] = [
        'url' => $style ? $style->buildUrl($uri) : $file->createFileUrl(),
        'original' => $file->createFileUrl(),
        'thumbnail' => $thumb ? $thumb->buildUrl($uri) : ($style ? $style->buildUrl($uri) : $file->createFileUrl()),
        'alt' => $image->alt ?? $media->label(),
        'image' => [
          '#theme' => 'image_style', '#style_name' => $card ? 'tv_product_card' : 'tv_product_large',
          '#uri' => $uri, '#alt' => $image->alt ?? $media->label(),
          '#width' => $image->width, '#height' => $image->height,
          '#attributes' => ['loading' => $card ? 'lazy' : 'eager', 'decoding' => 'async', 'fetchpriority' => $card ? 'auto' : 'high'] + ($card && $small && $style ? ['srcset' => $small->buildUrl($uri) . ' 320w, ' . $style->buildUrl($uri) . ' 640w', 'sizes' => '(max-width: 32rem) calc(100vw - 2rem), (max-width: 65rem) 45vw, 25vw'] : []),
        ],
      ];
      if ($card) { break; }
    }
    if (!$photos) { return []; }
    if ($card) {
      $build = [0 => $photos[0]['image']];
    }
    else {
      $build = [0 => ['#theme' => 'tv_media_gallery', '#photos' => $photos, '#gallery_id' => Html::getUniqueId('tv-gallery'), '#attached' => ['library' => ['tv_catalog/gallery']]]];
    }
    $cache->applyTo($build);
    return $build;
  }
}
