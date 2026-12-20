<?php
namespace Drupal\tv_marketplace;
use Drupal\commerce_price\Price;
use Drupal\commerce_price\Calculator as D;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_order\Adjustment;
use Drupal\commerce_product\Entity\ProductVariation;
/** Explicit conversion to an unplaced Commerce draft; no automatic payment. */
final class OrderImporter {
  public static function create(int $id,array $mapping): int {
    $lock=\Drupal::lock();if(!$lock->acquire('tv_market_order:'.$id,120))throw new \RuntimeException('Zamówienie jest przetwarzane.');
    try{$db=\Drupal::database();$row=$db->select('tv_market_order','o')->fields('o')->condition('id',$id)->execute()->fetchObject();if(!$row)throw new \InvalidArgumentException('Zamówienie nie istnieje.');if($row->order_id)return (int)$row->order_id;
      $data=json_decode($row->data,TRUE);$s=Registry::settings($row->channel);if($s['environment']!==$row->environment||($data['_account_key']??'')!==Registry::accountKey($row->channel,$s))throw new \InvalidArgumentException('Zamówienie pochodzi z innego konta lub środowiska.');
      if(strtolower($data['fulfillment_by']??'')==='amazon')throw new \InvalidArgumentException('Zamówienie FBA wymaga odrębnego obiegu bez ponownego rozchodu magazynu sklepu.');
      $currency=$data['currency'];if(!\Drupal::entityTypeManager()->getStorage('commerce_currency')->load($currency))throw new \InvalidArgumentException('Nieobsługiwana waluta.');$items=[];$sum='0';$transaction=$db->startTransaction();
      try{foreach($data['items']as$n=>$line){$v=ProductVariation::load((int)($mapping[$n]??0));if(!$v||!is_numeric($line['quantity'])||D::compare($line['quantity'],'0')<=0||!is_numeric($line['unit_price'])||D::compare($line['unit_price'],'0')<0)throw new \InvalidArgumentException('Uzupełnij mapowanie, ilość i cenę każdej pozycji.');$item=OrderItem::create(['type'=>'default','purchased_entity'=>$v->id(),'quantity'=>$line['quantity'],'title'=>$line['name']?:$v->label()]);$item->setUnitPrice(new Price($line['unit_price'],$currency),TRUE);$item->save();$items[]=$item;$sum=D::add($sum,D::multiply($line['quantity'],$line['unit_price']));}
        if(!$items)throw new \InvalidArgumentException('Zamówienie nie zawiera pozycji.');$shipping=(string)($data['shipping_amount']??'0');if(!is_numeric($shipping)||D::compare($shipping,'0')<0)throw new \InvalidArgumentException('Brak prawidłowej ceny dostawy.');$sum=D::add($sum,$shipping);
        if(!is_numeric($data['total_amount'])||D::compare(D::round($sum,2),D::round($data['total_amount'],2))!==0)throw new \InvalidArgumentException('Suma pozycji i wysyłki różni się od kwoty marketplace. Wyjaśnij rabaty, podatki i opłaty przed importem.');
        $order=Order::create(['type'=>'default','store_id'=>(int)$s['store_id'],'uid'=>0,'mail'=>filter_var($data['email'],FILTER_VALIDATE_EMAIL)?$data['email']:'','order_items'=>$items,'cart'=>FALSE,'state'=>'draft','refresh_state'=>Order::REFRESH_SKIP]);$order->setData('tv_marketplace',['channel'=>$row->channel,'environment'=>$row->environment,'external_id'=>$row->external_id,'inbox_id'=>$id,'remote_status'=>$data['status'],'address'=>$data['address'],'remote_paid_amount'=>$data['remote_paid_amount']??NULL]);if(D::compare($shipping,'0')>0)$order->addAdjustment(new Adjustment(['type'=>'custom','label'=>'Dostawa marketplace','amount'=>new Price($shipping,$currency),'source_id'=>'tv_marketplace:'.$id,'locked'=>TRUE]));$order->save();$db->update('tv_market_order')->fields(['order_id'=>(int)$order->id(),'status'=>'draft_created','changed'=>time()])->condition('id',$id)->execute();return (int)$order->id();
      }catch(\Throwable $e){$transaction->rollBack();throw $e;}
    }finally{$lock->release('tv_market_order:'.$id);}
  }
}
