<?php
use Drupal\tv_supplier_import\Entity\Source;
$root = dirname(__DIR__);
$manifest = $root . '/.local/supplier-test-fixture.json';
$fixture = is_file($manifest) ? json_decode(file_get_contents($manifest), TRUE, 64, JSON_THROW_ON_ERROR) : [];
$sourceIds = [];
foreach (Source::loadMultiple() as $source) if (str_starts_with($source->id(), 'test_supply_')) {
  if (!str_starts_with($source->label(), 'TEST SUPPLY')) throw new RuntimeException('Fixture source ownership check failed.');
  $sourceIds[] = $source->id();
}
$db = \Drupal::database();
foreach ($sourceIds as $sourceId) {
  $productIds = $db->select('tv_supplier_item','i')->fields('i',['product_id'])->condition('source_id',$sourceId)->distinct()->execute()->fetchCol();
  foreach (\Drupal\commerce_product\Entity\Product::loadMultiple($productIds) as $product) {
    $ids=[]; $paragraphs=[];
    foreach ($product->getVariations() as $variant) {
      if (!str_starts_with($variant->getSku(), $sourceId . '-')) throw new RuntimeException('Fixture variant ownership check failed.');
      $ids[]=$variant->id();
    }
    if ($product->hasField('field_sections')) $paragraphs=$product->get('field_sections')->referencedEntities();
    $product->delete();
    foreach ($paragraphs as $paragraph) if (\Drupal\paragraphs\Entity\Paragraph::load($paragraph->id())) $paragraph->delete();
    if ($ids) {
      $db->delete('commerce_stock_transaction')->condition('entity_type','commerce_product_variation')->condition('entity_id',$ids,'IN')->execute();
      if ($db->schema()->tableExists('commerce_stock_location_level')) $db->delete('commerce_stock_location_level')->condition('entity_type','commerce_product_variation')->condition('entity_id',$ids,'IN')->execute();
    }
  }
  $jobs=$db->select('tv_supplier_job','j')->fields('j',['id'])->condition('source_id',$sourceId)->execute()->fetchCol();
  if ($jobs) {
    $jobRoot=\Drupal::service('file_system')->realpath('private://supplier-import/jobs');
    foreach($jobs as$jobId){$directory=$jobRoot?realpath($jobRoot.'/'.(int)$jobId):FALSE;if(!$directory)continue;if(str_replace('\\','/',dirname($directory))!==str_replace('\\','/',$jobRoot))throw new RuntimeException('Fixture job directory ownership check failed.');foreach(scandir($directory)as$name)if(preg_match('/^\d+\.(data|ndjson)(\.part)?$/D',$name)&&is_file($directory.'/'.$name))unlink($directory.'/'.$name);if(count(scandir($directory))===2)rmdir($directory);}
    $db->delete('tv_supplier_error')->condition('job_id',$jobs,'IN')->execute();
    foreach (['tv_supplier_import','tv_supplier_media'] as $name) foreach ($db->select('queue','q')->fields('q')->condition('name',$name)->execute() as $row) {
      $data=unserialize($row->data,['allowed_classes'=>FALSE]);
      if (in_array((string)($data['id'] ?? $data['job_id'] ?? ''), array_map('strval',$jobs), TRUE)) \Drupal::queue($name)->deleteItem($row);
    }
  }
  $db->delete('tv_supplier_job')->condition('source_id',$sourceId)->execute();
  $db->delete('tv_supplier_item')->condition('source_id',$sourceId)->execute();
  Source::load($sourceId)->delete();
  if ($key=\Drupal\key\Entity\Key::load('tv_supplier_'.$sourceId)) {
    $key->delete();
    $path=\Drupal::service('file_system')->realpath('private://supplier-keys');
    if ($path && is_file($path.'/'.$sourceId.'.key')) unlink($path.'/'.$sourceId.'.key');
  }
}
if(!empty($fixture['token'])){
  $prefix='private://supplier-import/uploads/supplier-fixture-'.$fixture['token'].'-ui';
  $files=\Drupal::entityTypeManager()->getStorage('file')->getQuery()->accessCheck(FALSE)->condition('uri',$prefix,'STARTS_WITH')->execute();
  foreach(\Drupal\file\Entity\File::loadMultiple($files)as$file)if(str_starts_with($file->getFileUri(),$prefix)&&!\Drupal::service('file.usage')->listUsage($file))$file->delete();
}
foreach ($fixture['raw_files'] ?? [] as $file) {
  if (dirname(str_replace('\\','/',$file)) !== str_replace('\\','/',$root).'/.local' || !str_starts_with(basename($file),'supplier-fixture-')) throw new RuntimeException('Fixture file ownership check failed.');
  if (is_file($file)) unlink($file);
}
if (is_file($manifest)) unlink($manifest);
foreach (['tv_variant_filters','tv_faceted_products','tv_products'] as $id) {
  $index=\Drupal\search_api\Entity\Index::load($id);
  while ($index && $index->getTrackerInstance()->getRemainingItemsCount()) if (!$index->indexItems(50) && $index->getTrackerInstance()->getRemainingItemsCount()) throw new RuntimeException('Index cleanup stalled.');
}
echo "Supplier fixture sources, owned products, transactions and queue entries removed.\n";
