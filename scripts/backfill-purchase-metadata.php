<?php
use Drupal\tv_supplier_import\Jobs;
use Drupal\tv_supplier_import\Normalizer;
use Drupal\tv_supplier_import\Entity\Source;
$db=\Drupal::database();$jobs=$db->select('tv_supplier_job','j')->fields('j',['id','page'])->condition('source_id','hydrostrefa')->condition('mode','import')->condition('status','completed')->orderBy('id','DESC')->execute();$seen=[];$currencies=[];$count=0;
foreach($jobs as$j){$job=Jobs::get((int)$j->id);$s=$job['options'];if($s['format']!=='csv')continue;for($page=1;$page<=(int)$j->page;$page++){$file=Jobs::path((int)$j->id,$page);if(!is_file($file))continue;foreach(Normalizer::rows($file,$s)as$row){$sku=trim((string)Normalizer::value($row,$s['mapping']['sku']));if(isset($seen[$sku]))continue;$currency=strtoupper(trim((string)Normalizer::value($row,'waluta_zakupu')));if(!preg_match('/^[A-Z]{3}$/D',$currency))continue;$seen[$sku]=TRUE;$n=$db->update('tv_supplier_item')->fields(['purchase_currency'=>$currency,'purchase_basis'=>'gross'])->condition('source_id','hydrostrefa')->condition('external_key',hash('sha256',$sku))->execute();$count+=$n;$currencies[$currency]=($currencies[$currency]??0)+$n;}}}
if($count){$source=Source::load('hydrostrefa');$settings=$source->options();if(($settings['mapping']['purchase_price']??'')==='cena_zakupu_brutto'){$settings['mapping']['purchase_currency']='waluta_zakupu';$settings['purchase_basis']='gross';$source->set('settings',$settings)->save();}}
echo 'Purchase metadata confirmed from saved CSV: ',$count,' rows; currencies: ',json_encode($currencies),PHP_EOL;

