<?php

/** Restore missing image styles without replacing existing merchant settings. */
use Drupal\Component\Serialization\Yaml;
use Drupal\image\Entity\ImageStyle;

$createdImageStyles = 0;
foreach (['tv_product_large', 'tv_product_card', 'tv_product_card_small', 'tv_product_thumb', 'tv_promotion'] as $imageStyleId) {
  if (ImageStyle::load($imageStyleId)) {
    continue;
  }
  $imageStyleData = Yaml::decode(file_get_contents(dirname(__DIR__) . '/drupal/config/sync/image.style.' . $imageStyleId . '.yml'));
  unset($imageStyleData['uuid'], $imageStyleData['_core']);
  ImageStyle::create($imageStyleData)->save();
  echo 'Created image style: ' . $imageStyleId . PHP_EOL;
  $createdImageStyles++;
}
echo 'Image styles ready. Created: ' . $createdImageStyles . PHP_EOL;
