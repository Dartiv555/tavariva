<?php
$db=\Drupal::database();
$sources=$db->select('tv_supplier_item','i')->fields('i',['source_id'])->distinct()->execute()->fetchCol();
$report=['sources'=>[],'categories'=>[]];
foreach($sources as$source){$query=$db->select('tv_supplier_item','i');$query->join('commerce_product_field_data','p','p.product_id=i.product_id');$query->fields('p',['product_id','title','status'])->condition('i.source_id',$source)->distinct()->orderBy('p.product_id');$rows=$query->execute()->fetchAll(\PDO::FETCH_ASSOC);$report['sources'][$source]=['count'=>count($rows),'products'=>$rows];}
foreach(\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree('tv_categories')as$term)$report['categories'][]=['id'=>(int)$term->tid,'name'=>$term->name,'parents'=>$term->parents];
$path=dirname(__DIR__).'/.local/imported-catalog-inspection.json';file_put_contents($path,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
foreach($report['sources']as$id=>$source){echo $id,': ',$source['count']," products\n";foreach(array_slice($source['products'],0,35)as$p)echo $p['product_id'],' | ',$p['title'],"\n";}
echo 'Categories: ',json_encode($report['categories'],JSON_UNESCAPED_UNICODE),"\nFull title list saved locally.\n";
