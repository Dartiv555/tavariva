<?php
namespace Drupal\tv_profitability;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_price\Calculator as D;

/** Private, checkpointed snapshots. A blank global rate means pre-fee potential. */
final class BulkAnalysis {
  public static function start(?string $rate=NULL): int {
    $confirmed=$rate!==NULL&&trim($rate)!=='';$rate=$confirmed?ProfitCalculator::number($rate):'0';if(D::compare($rate,'100')>=0)throw new \InvalidArgumentException('Prowizja musi być mniejsza niż 100%.');
    $storage=\Drupal::entityTypeManager()->getStorage('commerce_product_variation');$ids=$storage->getQuery()->accessCheck(FALSE)->sort('variation_id','DESC')->range(0,1)->execute();$max=$ids?(int)reset($ids):0;$total=(int)$storage->getQuery()->accessCheck(FALSE)->condition('variation_id',$max,'<=')->count()->execute();
    return (int)\Drupal::database()->insert('tv_profit_run')->fields(['uid'=>(int)\Drupal::currentUser()->id(),'created'=>time(),'changed'=>time(),'status'=>'queued','parameters'=>json_encode(['commission_rate'=>$rate,'commission_confirmed'=>$confirmed,'currency'=>'PLN','basis'=>'gross','quantity'=>1]),'last_id'=>0,'max_id'=>$max,'total'=>$total,'processed'=>0])->execute();
  }
  public static function get(int $id): ?array {$row=\Drupal::database()->select('tv_profit_run','r')->fields('r')->condition('id',$id)->execute()->fetchAssoc();if(!$row)return NULL;$row['options']=json_decode($row['parameters'],TRUE);return $row;}
  public static function process(int $id,int $limit=100): void {
    $lock=\Drupal::lock();if(!$lock->acquire('tv_profit_run:'.$id,180))throw new \RuntimeException('Analiza jest już przeliczana.');
    try{$run=self::get($id);if(!$run||$run['status']==='completed')return;$storage=\Drupal::entityTypeManager()->getStorage('commerce_product_variation');$ids=$storage->getQuery()->accessCheck(FALSE)->condition('variation_id',$run['last_id'],'>')->condition('variation_id',$run['max_id'],'<=')->sort('variation_id')->range(0,min(200,max(1,$limit)))->execute();$db=\Drupal::database();
      if(!$ids){$db->update('tv_profit_run')->fields(['status'=>'completed','total'=>$run['processed'],'changed'=>time()])->condition('id',$id)->execute();return;}
      $costs=[];if(\Drupal::moduleHandler()->moduleExists('tv_supplier_import'))foreach($db->select('tv_supplier_item','i')->fields('i',['variation_id','purchase_price','purchase_currency','purchase_basis'])->condition('variation_id',$ids,'IN')->execute()as$cost)$costs[$cost->variation_id][]=$cost;
      $transaction=$db->startTransaction();try{foreach($storage->loadMultiple($ids)as$variant){$row=self::row($variant,$costs[$variant->id()]??[],$run['options']);$db->merge('tv_profit_row')->keys(['run_id'=>$id,'variation_id'=>(int)$variant->id()])->fields($row)->execute();}$db->update('tv_profit_run')->fields(['last_id'=>max($ids),'processed'=>$run['processed']+count($ids),'status'=>'running','changed'=>time()])->condition('id',$id)->execute();unset($transaction);}catch(\Throwable $e){$transaction->rollBack();throw $e;}
      $storage->resetCache($ids);\Drupal::entityTypeManager()->getStorage('commerce_product')->resetCache();
    }finally{$lock->release('tv_profit_run:'.$id);}
  }
  private static function row($variant,array $costs,array $options): array {
    $product=$variant->getProduct();$price=$variant->getPrice();$category='';if($product?->hasField('field_categories')){$terms=$product->get('field_categories')->referencedEntities();if($terms)$category=reset($terms)->label();}
    $row=['product_id'=>(int)$variant->getProductId(),'sku'=>$variant->getSku(),'title'=>mb_substr($product?->label()??$variant->label(),0,255),'category'=>mb_substr($category,0,128),'currency'=>$price?->getCurrencyCode()??'PLN','purchase_price'=>NULL,'sale_price'=>$price?->getNumber(),'profit'=>NULL,'margin'=>NULL,'commission'=>NULL,'commission_rate'=>$options['commission_rate'],'break_even'=>NULL,'stock'=>\Drupal::moduleHandler()->moduleExists('tv_inventory')?\Drupal\tv_inventory\Stock::level($variant):0,'rating'=>'unknown','message'=>'','details'=>'{}'];
    $cost=count($costs)===1?$costs[0]:NULL;
    if(!$price||D::compare($price->getNumber(),'0')<=0){$row['message']='Brak poprawnej ceny sprzedaży.';return $row;}
    if($row['currency']!==$options['currency']){$row['message']='Inna waluta — wymaga oddzielnego porównania.';return $row;}
    if(!$cost||$cost->purchase_price===''||!is_numeric($cost->purchase_price)||D::compare($cost->purchase_price,'0')<=0){$row['message']='Brak potwierdzonej ceny zakupu.';return $row;}
    $row['purchase_price']=$cost->purchase_price;
    if($cost->purchase_currency!==$row['currency']||$cost->purchase_basis!=='gross'){$row['message']='Sprawdź walutę i podstawę ceny zakupu.';return $row;}
    $input=array_fill_keys(ProfitCalculator::MONEY,'0');$input+=['quantity'=>'1','commission_rate'=>$options['commission_rate'],'payment_rate'=>'0','commission_shipping'=>FALSE];$input['purchase_price']=$cost->purchase_price;$input['sale_price']=$price->getNumber();$result=ProfitCalculator::calculate($input);
    $row['profit']=$result['profit'];$row['margin']=$result['margin'];$row['commission']=$result['costs']['marketplace'];$row['break_even']=$result['break_even'];$row['details']=json_encode($result,JSON_THROW_ON_ERROR);
    $row['rating']=self::rating($result['profit'],$result['margin']);return $row;
  }
  public static function rating(string $profit,string $margin): string {return D::compare($profit,'0')<0?'loss':(D::compare($profit,'0')===0?'zero':(D::compare($margin,'20')>=0?'high':(D::compare($margin,'10')>=0?'good':'thin')));}
  public static function labels(bool $confirmed): array {return ['high'=>$confirmed?'Wysoki wynik':'Wysoki potencjał','good'=>$confirmed?'Dodatni wynik':'Dodatni potencjał','thin'=>'Niska marża','zero'=>'Próg rentowności','loss'=>$confirmed?'Strata':'Cena poniżej zakupu','unknown'=>'Brak danych'];}
  public static function batch(int $id,array &$context): void {self::process($id);$run=self::get($id);$context['message']=t('Przeliczono @done z @total wariantów.',['@done'=>$run['processed'],'@total'=>$run['total']]);$context['finished']=$run['status']==='completed'?1:max(.01,min(.99,$run['processed']/max(1,$run['total'])));$context['results']['run']=$id;}
  public static function finished(bool $success,array $results,array $operations): void {if(!$success)\Drupal::messenger()->addError(t('Analiza została przerwana. Możesz wznowić ją w panelu.'));}
}
