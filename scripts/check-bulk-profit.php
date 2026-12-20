<?php
use Drupal\tv_profitability\BulkAnalysis;
use Drupal\commerce_price\Calculator as D;
$original=\Drupal::state()->get('tv_profitability.latest_run');$db=\Drupal::database();$id=BulkAnalysis::start('10');
try{
  while(BulkAnalysis::get($id)['status']!=='completed')BulkAnalysis::process($id,100);
  $run=BulkAnalysis::get($id);$expected=(int)\Drupal::entityTypeManager()->getStorage('commerce_product_variation')->getQuery()->accessCheck(FALSE)->count()->execute();if((int)$run['processed']!==$expected)throw new RuntimeException('Not all variants analysed.');
  $samples=$db->select('tv_profit_row','r')->fields('r')->condition('run_id',$id)->isNotNull('profit')->range(0,20)->execute();$n=0;
  foreach($samples as$r){$fee=D::round(D::multiply((string)$r->sale_price,'0.10'),2);$expectedProfit=D::round(D::subtract(D::subtract((string)$r->sale_price,(string)$r->purchase_price),$fee),2);if(D::compare((string)$r->profit,$expectedProfit)!==0||D::compare((string)$r->commission,$fee)!==0)throw new RuntimeException('Global rate not correctly reflected.');$n++;}
  if(!$n)throw new RuntimeException('No confirmed purchase costs.');
  foreach([['50','25','high'],['15','15','good'],['1','1','thin'],['-1','-1','loss'],['0','0','zero']]as[$profit,$margin,$rating])if(BulkAnalysis::rating($profit,$margin)!==$rating)throw new RuntimeException('Colour classification incorrect.');
  $missing=(int)$db->select('tv_profit_row','r')->condition('run_id',$id)->condition('rating','unknown')->countQuery()->execute()->fetchField();
  echo 'PASS all ',$expected,' variants, global 10% calculation on ',$n,' samples, five colour thresholds and ',$missing," missing-cost rows kept separate.\n";
}finally{$db->delete('tv_profit_row')->condition('run_id',$id)->execute();$db->delete('tv_profit_run')->condition('id',$id)->execute();if(\Drupal::state()->get('tv_profitability.latest_run')!==$original)throw new RuntimeException('Read-only test changed active report.');}
