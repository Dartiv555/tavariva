<?php
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\commerce_product\Entity\Product;
use Drupal\tv_merchandising\Products;

function tv_merch_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$cache = new CacheableMetadata();
$product = Product::load(2);
$data = Products::data($product, $cache);
tv_merch_check($data && $data['id'] === 2, 'Published stocked product resolves.');
tv_merch_check(str_contains($data['url'], 'v='), 'Link selects the available variation.');
$product->setUnpublished();
try { tv_merch_check(Products::data($product, new CacheableMetadata()) === NULL, 'Unpublished product must be excluded.'); }
finally { $product->setPublished(); }
tv_merch_check(Products::load('missing-product') === NULL, 'Missing UUID does not resolve.');
$terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'tv_categories', 'name' => 'AGD']);
$term = reset($terms);
tv_merch_check((bool) $term, 'AGD term exists.');
$auto = Products::automatic((int) $term->id(), new CacheableMetadata());
tv_merch_check($auto && $auto['id'] === 2, 'Automatic choice belongs to the department.');
$block = \Drupal\block\Entity\Block::load('tavariva_product_slider');
$build = $block->getPlugin()->build();
tv_merch_check(count($build['#slides']) === 2, 'Two product banners resolve.');
tv_merch_check($build['#slides'][0]['title'] === $data['title'], 'Blank title falls back to product.');
tv_merch_check($build['#slides'][0]['primary_url'] === $data['url'], 'Product link resolved.');
tv_merch_check(str_contains($build['#slides'][0]['image_src'], '/styles/tv_promotion/'), 'Image derivative used.');
$variant = $product->getDefaultVariation();
tv_merch_check(in_array('commerce_product_variation:' . $variant->id(), $build['#cache']['tags']), 'Inventory invalidates banners.');
tv_merch_check(!str_contains(json_encode($build), 'purchase_price'), 'No procurement data in public output.');
echo "PASS: publication, department selection, fallback fields, variant URL, derivatives and stock cache tags.\n";
