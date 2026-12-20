<?php

\Drupal\tv_catalog\ProductStructureSetup::install();
// Set a color meaning only for the existing demo attribute with these values.
$attribute = \Drupal\commerce_product\Entity\ProductAttribute::load('tv_variant');
if ($attribute && !$attribute->getThirdPartySetting('tv_catalog', 'schema_property')) {
  $labels = array_map(static fn($v) => $v->label(), $attribute->getValues());
  sort($labels);
  if ($labels === ['Grafitowy', 'Srebrny']) { $attribute->setThirdPartySetting('tv_catalog', 'schema_property', 'color')->save(); }
}
// Fill questions only for known demo SKUs and only from their existing facts.
$questions = ['TV-TEST-001' => ['Łączność' => 'Jaką łączność obsługuje ten model?', 'Czas pracy' => 'Jaki czas pracy podano dla tego modelu?'], 'TV-TEST-002' => ['Moc' => 'Jaką moc ma ten ekspres?', 'Pojemność zbiornika' => 'Jaką pojemność ma zbiornik wody?'], 'TV-TEST-003' => ['Źródło światła' => 'Jakie źródło światła ma ta lampka?', 'Regulacja' => 'Co można regulować w tej lampce?']];
foreach (\Drupal::entityTypeManager()->getStorage('commerce_product')->loadByProperties(['type' => 'default']) as $product) {
  $changed = FALSE;
  if ($product->get('field_product_reviews')->isEmpty()) { $product->set('field_product_reviews', ['status' => 1]); $changed = TRUE; }
  $sku = $product->getDefaultVariation()?->getSku();
  if (isset($questions[$sku]) && $product->get('field_product_questions')->isEmpty()) {
    $answers = [];
    foreach (\Drupal\tv_catalog\ProductFacts::rows($product) as $row) {
      if (isset($questions[$sku][$row['label']])) { $answers[] = ['question' => $questions[$sku][$row['label']], 'answer' => 'W specyfikacji tego produktu podano: ' . trim($row['value'] . ' ' . $row['unit']) . '.']; }
    }
    if ($answers) { $product->set('field_product_questions', $answers); $changed = TRUE; }
  }
  if ($changed) { $product->save(); }
}
echo "Product structure configured; existing descriptions, images and specifications preserved.\n";
