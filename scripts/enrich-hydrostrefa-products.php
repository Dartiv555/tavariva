<?php
use Drupal\tv_supplier_import\HydrostrefaContent as Content;
use Drupal\commerce_product\Entity\Product;
use Drupal\taxonomy\Entity\Term;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\search_api\Entity\Index;

$db=\Drupal::database();$root=dirname(__DIR__);$apply=getenv('TAVARIVA_ENRICH_APPLY')==='1';
$ids=$db->select('tv_supplier_item','i')->fields('i',['product_id'])->condition('source_id','hydrostrefa')->distinct()->orderBy('product_id')->execute()->fetchCol();
$report=['products'=>count($ids),'groups'=>[],'unmatched'=>[],'rows'=>[]];
foreach(array_chunk($ids,50)as$chunk){foreach(Product::loadMultiple($chunk)as$p){$kind=Content::classify($p->label());if(!$kind){$report['unmatched'][]=['id'=>$p->id(),'title'=>$p->label()];continue;}$path=Content::path($kind);$report['groups'][implode(' > ',$path)]=($report['groups'][implode(' > ',$path)]??0)+1;$report['rows'][]=['id'=>(int)$p->id(),'title'=>$p->label(),'kind'=>$kind,'path'=>$path,'category_empty'=>$p->get('field_categories')->isEmpty(),'body_empty'=>$p->get('body')->isEmpty(),'short_empty'=>$p->get('field_short_description')->isEmpty()];}\Drupal::entityTypeManager()->getStorage('commerce_product')->resetCache($chunk);}
file_put_contents($root.'/.local/catalog-enrichment-plan.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo 'Products: ',$report['products'],'; classified: ',count($report['rows']),'; unmatched: ',count($report['unmatched']),PHP_EOL;
foreach($report['groups']as$path=>$count)echo $count,' | ',$path,PHP_EOL;
if($report['unmatched']){echo json_encode($report['unmatched'],JSON_UNESCAPED_UNICODE),PHP_EOL;if($apply)throw new RuntimeException('Review unmatched products before applying.');}
if(!$apply){echo "Preview saved; no products modified.\n";return;}
$journal=fopen($root.'/.local/catalog-enrichment-'.date('Ymd-His').'.ndjson','ab');$terms=[];$links=[];$counts=['categories'=>0,'descriptions'=>0,'short_descriptions'=>0,'preserved'=>0];$indexes=[];
foreach(['tv_variant_filters','tv_faceted_products','tv_products']as$id)if($index=Index::load($id)){$indexes[]=[$index,$index->getOption('index_directly')];$index->setOption('index_directly',FALSE);}
$ensurePath=static function(array $path)use(&$terms,&$links):array{
  $parent=0;$parentLink='';$result=[];$slugs=[];
  foreach($path as$name){$key=$parent.'|'.$name;if(!isset($terms[$key])){$storage=\Drupal::entityTypeManager()->getStorage('taxonomy_term');$found=$storage->getQuery()->accessCheck(FALSE)->condition('vid','tv_categories')->condition('name',$name)->condition('parent',$parent)->range(0,1)->execute();$term=$found?Term::load(reset($found)):Term::create(['vid'=>'tv_categories','name'=>$name,'parent'=>$parent,'langcode'=>'pl']);if($term->isNew())$term->save();$terms[$key]=(int)$term->id();}
    $parent=$terms[$key];$result[]=['target_id'=>$parent];$slug=strtolower(\Drupal::transliteration()->transliterate($name,'pl'));$slugs[]=trim(preg_replace('/[^a-z0-9]+/','-',$slug),'-');
    $uri='internal:/kategoria/'.$parent;if(!isset($links[$parent])){$existing=\Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name'=>'tv-catalog','link.uri'=>$uri]);$link=$existing?reset($existing):MenuLinkContent::create(['menu_name'=>'tv-catalog','title'=>$name,'link'=>['uri'=>$uri],'parent'=>$parentLink,'expanded'=>TRUE]);if($link->isNew())$link->save();$links[$parent]=$link->getPluginId();}
    $parentLink=$links[$parent];$source='/kategoria/'.$parent;$alias='/kategoria/'.implode('/',$slugs);$aliases=\Drupal::entityTypeManager()->getStorage('path_alias');if(!$aliases->loadByProperties(['path'=>$source,'langcode'=>'pl'])&&!$aliases->loadByProperties(['alias'=>$alias,'langcode'=>'pl']))\Drupal\path_alias\Entity\PathAlias::create(['path'=>$source,'alias'=>$alias,'langcode'=>'pl'])->save();
  }return array_reverse($result);
};
try{foreach(array_chunk($report['rows'],50)as$chunk){$transaction=$db->startTransaction();try{foreach($chunk as$row){$p=Product::load($row['id']);$sku=$db->select('tv_supplier_item','i')->fields('i',['external_id'])->condition('source_id','hydrostrefa')->condition('product_id',$p->id())->range(0,1)->execute()->fetchField();$before=['id'=>(int)$p->id(),'title'=>$p->label(),'field_categories'=>$p->get('field_categories')->getValue(),'body'=>$p->get('body')->getValue(),'field_short_description'=>$p->get('field_short_description')->getValue()];$changed=FALSE;
      if($p->get('field_categories')->isEmpty()){$p->set('field_categories',$ensurePath($row['path']));$counts['categories']++;$changed=TRUE;}
      $description=Content::description($p->label(),$sku,$row['kind']);
      if($p->get('body')->isEmpty()){$p->set('body',['value'=>$description['body'],'format'=>'basic_html']);$counts['descriptions']++;$changed=TRUE;}
      if($p->get('field_short_description')->isEmpty()){$p->set('field_short_description',$description['short']);$counts['short_descriptions']++;$changed=TRUE;}
      if($changed){fwrite($journal,json_encode($before,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n");if($p->getEntityType()->isRevisionable())$p->setNewRevision(TRUE);$p->save();}else$counts['preserved']++;
    }unset($transaction);}catch(Throwable $e){$transaction->rollBack();throw $e;}\Drupal::entityTypeManager()->getStorage('commerce_product')->resetCache(array_column($chunk,'id'));}
}finally{fclose($journal);foreach($indexes as[$index,$direct])$index->setOption('index_directly',$direct);}
foreach(['tv_variant_filters','tv_faceted_products','tv_products']as$id)if($i=Index::load($id))while($i->getTrackerInstance()->getRemainingItemsCount())if(!$i->indexItems(50)&&$i->getTrackerInstance()->getRemainingItemsCount())throw new RuntimeException('Indexing stalled.');
file_put_contents($root.'/.local/catalog-enrichment-result.json',json_encode($counts,JSON_PRETTY_PRINT));echo 'Applied: ',json_encode($counts),PHP_EOL;
