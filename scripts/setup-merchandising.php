<?php
/** Idempotent setup; never replaces an existing hero or saved menu settings. */
use Drupal\block\Entity\Block;
use Drupal\image\Entity\ImageStyle;
use Drupal\commerce_product\Entity\Product;

$menu = \Drupal::configFactory()->getEditable('tv_merchandising.menu');
if ($menu->isNew()) $menu->set('departments', [])->save();

if (!ImageStyle::load('tv_promotion')) {
  $style = ImageStyle::create(['name' => 'tv_promotion', 'label' => 'Tavariva — promocja (960 px)']);
  $style->addImageEffect(['id' => 'image_scale', 'weight' => 0, 'data' => ['width' => 960, 'height' => 720, 'upscale' => FALSE]]);
  $style->save();
}
$hero = FALSE;
foreach (Block::loadMultiple() as $block) if ($block->getTheme() === 'tavariva_them' && $block->getRegion() === 'hero' && $block->status()) $hero = TRUE;
if (!$hero && !Block::load('tavariva_product_slider')) {
  $slides = [];
  foreach ([2, 3] as $id) {
    $product = Product::load($id);
    if (!$product) continue;
    $slides[] = ['enabled' => TRUE, 'product_uuid' => $product->uuid(), 'product_link' => TRUE, 'badge' => 'Wybrane dla Ciebie', 'title' => '', 'description' => '', 'highlight' => '', 'image_media' => 0, 'mobile_image_media' => 0, 'position' => 'center', 'primary_label' => 'Zobacz produkt', 'primary_url' => '', 'secondary_label' => '', 'secondary_url' => ''];
  }
  Block::create(['id' => 'tavariva_product_slider', 'theme' => 'tavariva_them', 'region' => 'hero', 'plugin' => 'hs_slider', 'weight' => 0, 'status' => TRUE, 'settings' => ['id' => 'hs_slider', 'label' => 'Slider produktów Tavariva', 'label_display' => FALSE, 'provider' => 'hs_slider', 'slides' => $slides, 'autoplay' => FALSE, 'heading_tag' => 'p'], 'visibility' => ['request_path' => ['id' => 'request_path', 'negate' => FALSE, 'pages' => '<front>']]])->save();
  echo "Created product slider in hero.\n";
}
echo "Merchandising setup complete; existing configuration preserved.\n";
