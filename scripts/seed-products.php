<?php

/** Local demonstration content for the real product fields, never for production. */
use Drupal\commerce_product\Entity\ProductAttributeValue;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\search_api\Entity\Index;
use Drupal\taxonomy\Entity\Term;

if (\Drupal::database()->driver() !== 'sqlite' || !str_contains(\Drupal::database()->getConnectionOptions()['database'], '/.local/')) {
  throw new RuntimeException('Sample product data may only run on the local SQLite database.');
}
$storage = \Drupal::entityTypeManager();
$projectRoot = dirname(DRUPAL_ROOT, 2);
$imageDirectory = $projectRoot . '/tavariva/src/assets/images/';

function tv_demo_term(string $name, string $vid, int $parent = 0): Term {
  $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['name' => $name, 'vid' => $vid]);
  if ($terms) { return reset($terms); }
  $term = Term::create(['name' => $name, 'vid' => $vid, 'parent' => $parent, 'langcode' => 'pl']);
  $term->save();
  return $term;
}

function tv_demo_media(string $name, string $type, string $data, string $filename): Media {
  $media = \Drupal::entityTypeManager()->getStorage('media')->loadByProperties(['name' => $name, 'bundle' => $type]);
  if ($media) { return reset($media); }
  $directory = 'public://products';
  \Drupal::service('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY);
  $file = \Drupal::service('file.repository')->writeData($data, $directory . '/' . $filename, FileExists::Replace);
  $field = MediaType::load($type)->getSource()->getConfiguration()['source_field'];
  $value = ['target_id' => $file->id()];
  if ($type === 'tv_image') { $value['alt'] = $name; }
  $media = Media::create(['bundle' => $type, 'name' => $name, 'status' => TRUE, 'uid' => 1, $field => $value, 'langcode' => 'pl']);
  $media->save();
  return $media;
}

function tv_demo_pdf(): string {
  $stream = "BT /F1 20 Tf 50 770 Td (Tavariva - dokument testowy) Tj 0 -35 Td /F1 11 Tf (Plik demonstracyjny do testowania pobierania.) Tj ET";
  $objects = [
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Length ' . strlen($stream) . ">>\nstream\n" . $stream . "\nendstream",
  ];
  $pdf = "%PDF-1.4\n";
  $offsets = [0];
  foreach ($objects as $i => $object) { $offsets[] = strlen($pdf); $pdf .= ($i + 1) . " 0 obj\n" . $object . "\nendobj\n"; }
  $xref = strlen($pdf);
  $pdf .= "xref\n0 6\n0000000000 65535 f \n";
  foreach (array_slice($offsets, 1) as $offset) { $pdf .= sprintf("%010d 00000 n \n", $offset); }
  return $pdf . "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
}

$document = tv_demo_media('Karta produktu — dokument demonstracyjny', 'tv_document', tv_demo_pdf(), 'tavariva-test.pdf');
$products = [];
$fixtures = [
  ['TV-TEST-001', 'Słuchawki bezprzewodowe ANC SoundCore Pro X1', 'AudioNova', 'SoundCore Pro X1', 'Elektronika', 'Słuchawki', 'product_sluchawki_anc_1797359285783.jpg', 'Hybrydowe ANC, do 55 godzin pracy i wygodne połączenie z dwoma urządzeniami.', ['Aktywna redukcja hałasu ANC', 'Do 55 godzin słuchania', 'Multipoint Bluetooth 5.3'], ['Łączność' => 'Bluetooth 5.3', 'Czas pracy' => 'Do 55 h', 'Redukcja hałasu' => 'Hybrydowe ANC'], 18, '5901234123457'],
  ['TV-TEST-002', 'Ekspres do kawy HomeRoast Aroma 1450', 'HomeRoast', 'Aroma 1450', 'AGD', 'Ekspresy do kawy', 'product_ekspres_kawa_1797359287815.jpg', 'Świeżo mielona kawa i ulubione espresso za dotknięciem przycisku.', ['Wbudowany młynek', 'Regulowana moc kawy', 'Łatwe czyszczenie'], ['Moc' => '1450 W', 'Pojemność zbiornika' => '1,8 l', 'Kolor' => 'Czarny'], 7, '5901234123464'],
  ['TV-TEST-003', 'Lampka biurkowa Lumio Desk LED', 'Lumio', 'Desk LED', 'Dom i ogród', 'Oświetlenie', 'product_lampka_biurkowa_1797359288970.jpg', 'Komfortowe światło do pracy i nauki z regulacją barwy i jasności.', ['Regulowana jasność', 'Trzy barwy światła', 'Oszczędne oświetlenie LED'], ['Źródło światła' => 'LED', 'Regulacja' => 'Jasność i temperatura', 'Zastosowanie' => 'Biurko / domowe biuro'], 24, '5901234123471'],
];
foreach ($fixtures as [$sku, $title, $brandName, $model, $departmentName, $categoryName, $imageFile, $summary, $features, $specs, $stock, $ean]) {
  $matches = $storage->getStorage('commerce_product_variation')->loadByProperties(['sku' => $sku]);
  if (!$matches) { continue; }
  $variation = reset($matches);
  $product = $variation->getProduct();
  $department = tv_demo_term($departmentName, 'tv_categories');
  $category = tv_demo_term($categoryName, 'tv_categories', (int) $department->id());
  $brand = tv_demo_term($brandName, 'tv_brands');
  $photo = tv_demo_media($title, 'tv_image', file_get_contents($imageDirectory . $imageFile), $imageFile);
  $html = '<table><tbody>';
  foreach ($specs as $label => $value) { $html .= '<tr><th>' . htmlspecialchars($label) . '</th><td>' . htmlspecialchars($value) . '</td></tr>'; }
  $html .= '</tbody></table>';
  $product->setTitle($title)->set('field_brand', $brand->id())->set('field_model', $model)
    ->set('field_categories', [$department->id(), $category->id()])
    ->set('field_short_description', $summary)->set('field_features', $features)
    ->set('field_specifications', ['value' => $html, 'format' => 'tv_product_html'])
    ->set('field_product_images', [$photo->id()])->set('field_product_documents', [$document->id()])
    ->set('field_supplier', $brandName . ' — dane demonstracyjne')->set('field_is_new', TRUE)
    ->set('body', ['value' => '<p>' . htmlspecialchars($summary) . '</p><p>Produkt demonstracyjny do testowania katalogu Tavariva. Dane techniczne i pliki służą do prezentacji struktury produktu i mogą być edytowane w panelu sklepu.</p>', 'format' => 'basic_html']);
  $variation->set('field_ean', $ean)->set('field_mpn', $model)->set('field_supplier_sku', 'SUP-' . $sku)->set('field_stock_quantity', $stock)->set('field_delivery_days', 2);
  $variation->save();
  $product->save();
  $products[] = $product;
  $links = $storage->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'tv-catalog', 'title' => $departmentName]);
  if (!$links) {
    $parent = MenuLinkContent::create(['title' => $departmentName, 'menu_name' => 'tv-catalog', 'link' => ['uri' => 'internal:/kategoria/' . $department->id()], 'expanded' => TRUE]);
    $parent->save();
    MenuLinkContent::create(['title' => $categoryName, 'menu_name' => 'tv-catalog', 'parent' => $parent->getPluginId(), 'link' => ['uri' => 'internal:/kategoria/' . $category->id()]])->save();
  }
}
if ($products) {
  $headphones = $products[0];
  $photo = tv_demo_media('Domowe biuro — przykładowa aranżacja', 'tv_image', file_get_contents($imageDirectory . 'hero_domowe_biuro_1797359286106.jpg'), 'hero_domowe_biuro_1797359286106.jpg');
  $headphones->get('field_product_images')->appendItem($photo->id());
  $attributeValues = [];
  foreach (['Grafitowy', 'Srebrny'] as $name) {
    $values = $storage->getStorage('commerce_product_attribute_value')->loadByProperties(['attribute' => 'tv_variant', 'name' => $name]);
    $value = $values ? reset($values) : ProductAttributeValue::create(['attribute' => 'tv_variant', 'name' => $name]);
    $value->save();
    $attributeValues[] = $value;
  }
  $variation = $headphones->getDefaultVariation();
  $variation->set('attribute_tv_variant', $attributeValues[0]->id())->save();
  $silver = $storage->getStorage('commerce_product_variation')->loadByProperties(['sku' => 'TV-TEST-001-SILVER']);
  if (!$silver) {
    $silver = ProductVariation::create([
      'type' => 'default', 'sku' => 'TV-TEST-001-SILVER', 'status' => TRUE,
      'price' => ['number' => '529.00', 'currency_code' => 'PLN'],
      'field_ean' => '5901234123488', 'field_mpn' => 'SC-X1-SILVER', 'field_supplier_sku' => 'SUP-X1-SILVER',
      'field_stock_quantity' => 0, 'field_delivery_days' => 5, 'attribute_tv_variant' => $attributeValues[1]->id(),
    ]);
    $silver->save();
    $headphones->addVariation($silver);
  }
  $headphones->save();
  foreach ($products as $product) {
    $product->set('field_related_products', array_map(fn ($related) => ['target_id' => $related->id()], array_filter($products, fn ($related) => $related->id() !== $product->id())))->save();
  }
}
$index = Index::load('tv_products');
$index->reindex();
$index->indexItems();
echo "Product fixtures ready: images, PDF, categories, brands and 4 variants.\n";
