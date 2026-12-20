<?php
$product = \Drupal\commerce_product\Entity\Product::load(1);
if (!$product) { throw new \RuntimeException('Missing demo product.'); }
$product->set('field_product_facts', [['label' => 'Moc', 'value' => '1450', 'unit' => 'W']]);
$rows = \Drupal\tv_catalog\ProductFacts::rows($product);
if ($rows !== [['label' => 'Moc', 'value' => '1450', 'unit' => 'W']]) { throw new \RuntimeException('Typed facts did not override legacy fallback.'); }
if (count($product->get('field_product_facts')->validate())) { throw new \RuntimeException('Valid fact rejected.'); }
$product->set('field_product_facts', [['label' => 'Moc', 'value' => '']]);
if (!count($product->get('field_product_facts')->validate())) { throw new \RuntimeException('Partial fact accepted.'); }
$product->set('field_product_questions', [['question' => 'Pytanie', 'answer' => '']]);
if (!count($product->get('field_product_questions')->validate())) { throw new \RuntimeException('Unanswered question accepted.'); }
echo "PASS typed facts, units, legacy fallback priority and partial-entry validation (no entity saved).\n";
