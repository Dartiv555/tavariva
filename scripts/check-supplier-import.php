<?php
use Drupal\tv_supplier_import\Entity\Source;
use Drupal\tv_supplier_import\Jobs;
use Drupal\tv_supplier_import\Engine;
use Drupal\tv_supplier_import\Normalizer;
use Drupal\tv_inventory\Stock;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\paragraphs\Entity\Paragraph;

function supplyAssert(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
function supplyFinish(int $id): array {
  for ($i = 0; $i < 100; ++$i) {
    $job = Jobs::get($id);
    if (!in_array($job['status'], Jobs::ACTIVE, TRUE)) { supplyAssert(in_array($job['status'], ['completed','ready']), 'Import failed: ' . $job['message']); return $job; }
    Engine::step($id);
  }
  throw new RuntimeException('Import did not reach a terminal state.');
}
$root = dirname(__DIR__);
$manifest = $root . '/.local/supplier-test-fixture.json';
if (is_file($manifest)) throw new RuntimeException('Clean previous supplier fixtures first.');
$token = bin2hex(random_bytes(4));
$ids = ['test_supply_' . $token, 'test_supply_b_' . $token];
$fixture = ['sources' => $ids, 'token' => $token, 'jobs' => [], 'nodes' => []];
file_put_contents($manifest, json_encode($fixture, JSON_PRETTY_PRINT));
$settings = Source::defaults();
$settings['auth'] = 'none'; $settings['url'] = 'https://example.com/feed.csv'; $settings['batch_size'] = 2;
$settings['mapping'] = ['sku'=>'sku','product_id'=>'group','title'=>'name','price'=>'price','stock'=>'stock','description'=>'description','purchase_price'=>'cost','ean'=>'ean'];
$settings['technical'] = [['label'=>'Moc','unit'=>'W','path'=>'power']];
$source = Source::create(['id'=>$ids[0],'label'=>'TEST SUPPLY ' . $token,'settings'=>$settings]); $source->save();
$other = Source::create(['id'=>$ids[1],'label'=>'TEST SUPPLY B ' . $token,'settings'=>$settings]); $other->save();
$file = $root . '/.local/supplier-fixture-' . $token . '.csv';
$csv = "sku;group;name;price;stock;description;cost;ean;power\n001;GROUP;TEST SUPPLY " . $token . ";19.99;7;Opis testowy;8.50;5901234123457;100\n002;GROUP;TEST SUPPLY " . $token . ";29.99;0;Opis drugi;9.50;;200\nBAD;BAD;Nieprawidłowy;foo;4;Błąd;1;;100\n";
file_put_contents($file, "\xEF\xBB\xBF" . $csv);
$id = Jobs::create($source, 'import', $file); $fixture['jobs'][] = $id;
$job = supplyFinish($id);
supplyAssert((int) $job['created_count'] === 2 && (int) $job['error_count'] === 1, 'Expected two variants and one isolated validation error.');
$maps = \Drupal::database()->select('tv_supplier_item','i')->fields('i')->condition('source_id',$source->id())->orderBy('external_id')->execute()->fetchAllAssoc('external_id');
supplyAssert(count($maps) === 2 && $maps['001']->product_id === $maps['002']->product_id, 'Variants did not group into one product.');
$variant = ProductVariation::load($maps['001']->variation_id);
supplyAssert(Stock::level($variant) === 7 && (int) $variant->get('field_stock_quantity')->value === 7, 'Native stock or indexed projection mismatch.');
supplyAssert(!$variant->getProduct()->isPublished(), 'New imported products must start unpublished.');
supplyAssert($variant->getSku() === $ids[0] . '-001' && $variant->get('field_supplier_sku')->value === '001', 'Leading zeros or source namespace lost.');
supplyAssert($variant->get('field_variant_facts')->first()->value === '100', 'Technical facts did not import.');
Stock::setLevel($variant, 5, 'TEST SUPPLY local sale simulation');
$before = \Drupal::database()->select('commerce_stock_transaction','t')->condition('entity_type','commerce_product_variation')->condition('entity_id',$variant->id())->countQuery()->execute()->fetchField();
$id = Jobs::create($source, 'import', $file); $fixture['jobs'][] = $id; $second = supplyFinish($id);
$variant = ProductVariation::load($variant->id());
supplyAssert((int) $second['unchanged_count'] === 2 && Stock::level($variant) === 5, 'Repeat feed duplicated rows or replenished locally sold stock.');
$after = \Drupal::database()->select('commerce_stock_transaction','t')->condition('entity_type','commerce_product_variation')->condition('entity_id',$variant->id())->countQuery()->execute()->fetchField();
supplyAssert($before === $after, 'Repeat feed created extra stock transactions.');
file_put_contents($file, str_replace('19.99;7;', '21.99;7;', $csv));
$id = Jobs::create($source, 'import', $file); $fixture['jobs'][] = $id; supplyFinish($id);
$variant = ProductVariation::load($variant->id());
supplyAssert($variant->getPrice()->getNumber() === '21.99' && Stock::level($variant) === 5, 'Price-only update reset stock or failed.');
file_put_contents($file, str_replace('19.99;7;', '21.99;8;', $csv));
$id = Jobs::create($source, 'import', $file); $fixture['jobs'][] = $id; supplyFinish($id);
$variant = ProductVariation::load($variant->id()); supplyAssert(Stock::level($variant) === 8, 'Changed upstream stock did not update native ledger.');
$id = Jobs::create($other, 'import', $file); $fixture['jobs'][] = $id; supplyFinish($id);
$otherVariant = \Drupal::database()->select('tv_supplier_item','i')->fields('i',['variation_id'])->condition('source_id',$other->id())->condition('external_id','001')->execute()->fetchField();
supplyAssert((int) $otherVariant !== (int) $variant->id(), 'Sources with equal SKUs crossed ownership.');
// XML attributes, CDATA and JSON objects map through the same bounded spool.
$xml = $root . '/.local/supplier-fixture-' . $token . '.xml';
file_put_contents($xml, '<products><product sku="XML-1"><name>Próba</name><description><![CDATA[<p>Opis</p>]]></description><price>12.50</price></product></products>');
$xmlSettings = $settings; $xmlSettings['format']='xml';
$rows = iterator_to_array(Normalizer::rows($xml, $xmlSettings));
supplyAssert($rows[0]['@sku'] === 'XML-1' && $rows[0]['description'] === '<p>Opis</p>', 'XML attribute or CDATA parsing failed.');
file_put_contents($xml, '<!DOCTYPE products [<!ENTITY xxe SYSTEM "file:///not-allowed">]><products><product><name>&xxe;</name></product></products>');
$rejected=FALSE; try { iterator_to_array(Normalizer::rows($xml,$xmlSettings)); } catch (\Drupal\tv_supplier_import\ImportException) { $rejected=TRUE; }
supplyAssert($rejected,'XML DTD must be rejected.');
$json = $root . '/.local/supplier-fixture-' . $token . '.json'; file_put_contents($json, '{"products":[{"sku":"JSON-1","price":"20.00"}]}');
$jsonSettings=$settings; $jsonSettings['format']='json'; $jsonSettings['json_pointer']='/products';
$rows=iterator_to_array(Normalizer::rows($json,$jsonSettings)); supplyAssert($rows[0]['sku']==='JSON-1','JSON pointer failed.');
// Two layout directions, attached to the unpublished fixture product only.
$product = $variant->getProduct(); $paragraphIds=[];
foreach (['left','right'] as $side) {
  $paragraph=Paragraph::create(['type'=>'tv_image_text','field_heading'=>'TEST SUPPLY ' . $side,'field_image_side'=>$side,'field_image'=>2,'field_text'=>['value'=>'<p>Przykładowy opis po przeciwnej stronie zdjęcia.</p>','format'=>'basic_html']]); $paragraph->save();
  $paragraphIds[]=['target_id'=>$paragraph->id(),'target_revision_id'=>$paragraph->getRevisionId()];
}
$product->set('field_sections',$paragraphIds)->save();
$fixture['product_id']=(int)$product->id(); $fixture['variant_id']=(int)$variant->id();
$fixture['csv']=$file; $fixture['raw_files']=[$file,$xml,$json];
file_put_contents($manifest,json_encode($fixture,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo "PASS queued import, grouped variants, namespace isolation, price and stock changes, replay idempotency, hidden drafts, validation isolation, technical facts, XML/JSON parsing, DTD rejection and two Paragraphs layouts.\n";
