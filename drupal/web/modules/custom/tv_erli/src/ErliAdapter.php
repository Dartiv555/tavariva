<?php
namespace Drupal\tv_erli;
use Drupal\tv_marketplace\AdapterBase;
use Drupal\tv_marketplace\Http;
use Drupal\tv_marketplace\ApiException;
use Drupal\tv_inventory\Stock;
use Drupal\commerce_price\Calculator as D;

final class ErliAdapter extends AdapterBase {
  public function id(): string{return 'erli';}
  public function label(): string{return 'ERLI';}
  public function fields(): array{return ['shipping_rate_id'=>'Nazwa cennika dostawy ERLI (nie ID)','return_policy_id'=>'Nazwa warunków zwrotu (opcjonalna)','warranty_id'=>'Nazwa warunków gwarancji (opcjonalna)'];}
  private function base(array $s): string{return $s['environment']==='sandbox'?'https://sandbox.erli.dev/svc/shop-api':'https://erli.pl/svc/shop-api';}
  private function options(array $s): array{return ['headers'=>['Authorization'=>'Bearer '.Http::accessToken('erli',$s),'X-ERLI-MARKET'=>$s['market'],'Accept'=>'application/json']];}
  public function test(array $s): array {$r=Http::request('POST',$this->base($s).'/products/_search',$this->options($s)+['json'=>['pagination'=>['limit'=>1]]]);return ['http'=>$r['status'],'connection'=>'Klucz ERLI przyjęty przez API.'];}
  public function template($variation,array $s): array {
    $payload=['name'=>$variation->getProduct()->label(),'sku'=>$variation->getSku(),'description'=>$this->description($variation),'images'=>array_map(static fn($url)=>['url'=>$url],$this->images($variation)),'price'=>(int)D::round(D::multiply($variation->getPrice()->getNumber(),'100')),'stock'=>Stock::level($variation),'status'=>'inactive','dispatchTime'=>['period'=>(int)($variation->get('field_delivery_days')->value??2)],'baseMarket'=>$s['market']];
    if($ean=$variation->get('field_ean')->value)$payload['ean']=$ean;
    if($s['shipping_rate_id'])$payload['deliveryPriceList']=$s['shipping_rate_id'];
    if($s['return_policy_id'])$payload['returnIdentifier']=$s['return_policy_id'];
    if($s['warranty_id'])$payload['voluntaryIdentifier']=$s['warranty_id'];
    return $payload;
  }
  public function validate(array $p,array $s): array {
    $issues=$this->basicIssues(array_column($p['images']??[],'url'),(string)($p['name']??''),$p['price']??NULL);
    if(!isset($p['price'])||!is_int($p['price'])||$p['price']<1)$issues[]='Cena ERLI musi być całkowitą liczbą groszy.';
    if(!isset($p['stock'])||!is_int($p['stock'])||$p['stock']<0)$issues[]='Stan ERLI musi być nieujemną liczbą całkowitą.';
    if(!isset($p['dispatchTime']['period'])||!is_numeric($p['dispatchTime']['period']))$issues[]='Uzupełnij czas wysyłki ERLI.';
    if(isset($p['overrideFrozen'])||isset($p['frozen']))$issues[]='Nie wysyłaj overrideFrozen ani frozen — zachowujemy ręczne blokady po stronie ERLI.';
    return $issues;
  }
  public function submit($variation,array $payload,array $s,bool $publish,string $remoteId=''): array {
    $id=$remoteId?:$this->externalKey($variation);$url=$this->base($s).'/products/'.rawurlencode($id);$options=$this->options($s);$payload['status']=$publish?'active':'inactive';$payload['stock']=min((int)($payload['stock']??0),Stock::level($variation));
    $old=NULL;try{$old=Http::request('GET',$url,$options)['data'];}catch(ApiException $e){if($e->httpStatus!==404)throw $e;}
    $data=$payload;
    if($old!==NULL){$data=[];foreach($payload as$key=>$value)if(!array_key_exists($key,$old)||$old[$key]!==$value)$data[$key]=$value;if(!$data)return ['remote_id'=>$id,'status'=>$old['status']??'submitted','response'=>['message'=>'Brak zmian do wysłania.']];}
    $r=Http::request($old===NULL?'POST':'PATCH',$url,$options+['json'=>$data],TRUE);
    return ['remote_id'=>$id,'status'=>'submitted','response'=>['http'=>$r['status'],'data'=>$r['data']]];
  }
  public function fetchOffer(string $remoteId,array $s): array {$r=Http::request('GET',$this->base($s).'/products/'.rawurlencode($remoteId),$this->options($s));return ['remote_id'=>$remoteId,'status'=>$r['data']['status']??'submitted','response'=>$r['data']];}
  public function fetchOrders(array $s,array $a): array {
    $body=['pagination'=>['sortField'=>'updated','order'=>'ASC','limit'=>50,'after'=>$a['cursor']??$a['since']],'filter'=>['field'=>'updated','operator'=>'<=','value'=>$a['until']]];
    $r=Http::request('POST',$this->base($s).'/orders/_search',$this->options($s)+['json'=>$body]);$orders=$r['data'];
    if(!array_is_list($orders))throw new ApiException('ERLI zwróciło nieprawidłową listę zamówień.');
    $last=$orders?end($orders):[];$next=count($orders)===50?($last['cursor']??NULL):NULL;
    if(count($orders)===50&&!$next)throw new ApiException('Brak kursora ERLI. Nie można bezpiecznie kontynuować pobierania.');
    return ['orders'=>$orders,'cursor'=>$next,'delay'=>1];
  }
  public function normalizeOrder(array $o): array {
    $items=[];foreach($o['items']??[]as$i)$items[]=['external_product_id'=>(string)($i['externalId']??''),'sku'=>(string)($i['sku']??''),'name'=>$i['name']??'','quantity'=>(string)($i['quantity']??0),'unit_price'=>isset($i['unitPrice'])?D::divide((string)$i['unitPrice'],'100',2):''];
    $a=$o['user']['deliveryAddress']??[];$street=$a['address']??trim(($a['street']??'').' '.($a['buildingNumber']??'').(!empty($a['flatNumber'])?'/'.$a['flatNumber']:''));
    return ['external_id'=>(string)($o['id']??''),'status'=>$o['status']??'','currency'=>$o['currency']??$o['delivery']['currency']??'PLN','total_amount'=>isset($o['totalPrice'])?D::divide((string)$o['totalPrice'],'100',2):NULL,'shipping_amount'=>isset($o['delivery']['price'])?D::divide((string)$o['delivery']['price'],'100',2):'0','email'=>$o['user']['email']??'','items'=>$items,'address'=>['country_code'=>strtoupper($a['country']??'PL'),'given_name'=>$a['firstName']??'','family_name'=>$a['lastName']??'','organization'=>$a['companyName']??'','address_line1'=>$street,'address_line2'=>$a['addressLine2']??'','locality'=>$a['city']??'','postal_code'=>$a['zip']??''],'remote_paid_amount'=>$o['paymentStatus']??NULL,'fulfillment_by'=>'merchant'];
  }
}
