<?php
namespace Drupal\tv_allegro;
use Drupal\tv_marketplace\AdapterBase;
use Drupal\tv_marketplace\Http;
use Drupal\tv_marketplace\ApiException;
use Drupal\tv_inventory\Stock;

final class AllegroAdapter extends AdapterBase {
  public function id(): string{return 'allegro';}
  public function label(): string{return 'Allegro';}
  public function fields(): array{return ['client_id'=>'Client ID aplikacji Allegro','category_id'=>'ID kategorii domyślnej','shipping_rate_id'=>'ID cennika dostawy','return_policy_id'=>'ID warunków zwrotu','warranty_id'=>'ID warunków reklamacji (impliedWarranty)'];}
  private function base(array $s): string{return $s['environment']==='sandbox'?'https://api.allegro.pl.allegrosandbox.pl':'https://api.allegro.pl';}
  private function options(array $s): array{return ['headers'=>['Authorization'=>'Bearer '.Http::accessToken('allegro',$s),'Accept'=>'application/vnd.allegro.public.v1+json','Content-Type'=>'application/vnd.allegro.public.v1+json']];}
  public function test(array $settings): array {$r=Http::request('GET',$this->base($settings).'/me',$this->options($settings));return ['account_id'=>$r['data']['id']??'','login'=>$r['data']['login']??'','http'=>$r['status']];}
  public function template($variation,array $s): array {
    $product=$variation->getProduct();$images=$this->images($variation);$ean=$variation->get('field_ean')->value;
    $catalogue=$ean?['id'=>$ean,'idType'=>'GTIN']:['name'=>$product->label(),'category'=>['id'=>$s['category_id']],'parameters'=>[],'images'=>$images];
    $payload=['name'=>mb_substr($product->label(),0,75),'external'=>['id'=>$this->externalKey($variation)],'productSet'=>[['product'=>$catalogue]],'category'=>['id'=>$s['category_id']],'stock'=>['available'=>Stock::level($variation),'unit'=>'UNIT'],'sellingMode'=>['format'=>'BUY_NOW','price'=>['amount'=>$variation->getPrice()->getNumber(),'currency'=>$variation->getPrice()->getCurrencyCode()]],'publication'=>['status'=>'INACTIVE'],'images'=>$images,'language'=>'pl-PL'];
    if($body=$this->description($variation))$payload['description']=['sections'=>[['items'=>[['type'=>'TEXT','content'=>$body]]]]];
    if($s['shipping_rate_id'])$payload['delivery']=['shippingRates'=>['id'=>$s['shipping_rate_id']]];
    if($s['return_policy_id'])$payload['afterSalesServices']['returnPolicy']=['id'=>$s['return_policy_id']];
    if($s['warranty_id'])$payload['afterSalesServices']['impliedWarranty']=['id'=>$s['warranty_id']];
    return $payload;
  }
  public function validate(array $p,array $s): array {
    $issues=$this->basicIssues($p['images']??[],(string)($p['name']??''),$p['sellingMode']['price']['amount']??NULL);
    if(empty($p['category']['id']))$issues[]='Uzupełnij kategorię Allegro.';
    if(empty($p['productSet']))$issues[]='Powiąż ofertę z produktem katalogu Allegro lub uzupełnij dane nowego produktu.';
    if(empty($p['delivery']['shippingRates']['id']))$issues[]='Uzupełnij cennik dostawy.';
    if(mb_strlen($p['name']??'')<12||str_word_count($p['name']??'')<3)$issues[]='Tytuł Allegro wymaga co najmniej 12 znaków i 3 słów.';
    return $issues;
  }
  public function submit($variation,array $payload,array $s,bool $publish,string $remoteId=''): array {
    $options=$this->options($s);$external=$this->externalKey($variation);$payload['external']=['id'=>$external];$payload['publication']['status']=$publish?'ACTIVE':'INACTIVE';$payload['stock']['available']=min((int)($payload['stock']['available']??0),Stock::level($variation));
    if(!$remoteId){$found=Http::request('GET',$this->base($s).'/sale/offers',$options+['query'=>['external.id'=>$external,'limit'=>2]]);$offers=$found['data']['offers']??[];if(count($offers)>1)throw new ApiException('Kilka ofert ma ten sam identyfikator zewnętrzny. Przypisz właściwe ID ręcznie.');$remoteId=$offers[0]['id']??'';}
    $r=Http::request($remoteId?'PATCH':'POST',$this->base($s).'/sale/product-offers'.($remoteId?'/'.rawurlencode($remoteId):''),$options+['json'=>$payload],TRUE);
    $id=(string)($r['data']['id']??$remoteId);if(!$id&&preg_match('~/sale/product-offers/([^/]+)/operations/~',$r['location'],$m))$id=$m[1];
    return ['remote_id'=>$id,'status'=>'submitted','response'=>['http'=>$r['status'],'data'=>$r['data'],'location'=>$r['location']]];
  }
  public function fetchOffer(string $remoteId,array $s): array {$r=Http::request('GET',$this->base($s).'/sale/product-offers/'.rawurlencode($remoteId),$this->options($s));return ['remote_id'=>$remoteId,'status'=>strtolower($r['data']['publication']['status']??'submitted'),'response'=>$r['data']];}
  public function fetchOrders(array $s,array $a): array {
    $offset=(int)($a['cursor']??0);$query=['limit'=>100,'offset'=>$offset,'lineItems.boughtAt.gte'=>$a['since'],'lineItems.boughtAt.lte'=>$a['until']];
    $r=Http::request('GET',$this->base($s).'/order/checkout-forms',$this->options($s)+['query'=>$query]);$orders=$r['data']['checkoutForms']??[];
    return ['orders'=>$orders,'cursor'=>count($orders)===100?$offset+100:NULL,'delay'=>1];
  }
  public function normalizeOrder(array $o): array {
    $items=[];foreach($o['lineItems']??[]as$i)$items[]=['external_product_id'=>(string)($i['offer']['id']??''),'sku'=>(string)($i['offer']['external']['id']??''),'name'=>$i['offer']['name']??'','quantity'=>(string)($i['quantity']??0),'unit_price'=>(string)($i['price']['amount']??'')];
    $address=$o['delivery']['address']??[];
    return ['external_id'=>(string)($o['id']??''),'status'=>$o['status']??'','currency'=>$o['summary']['totalToPay']['currency']??'PLN','total_amount'=>$o['summary']['totalToPay']['amount']??NULL,'shipping_amount'=>$o['delivery']['cost']['amount']??'0','email'=>$o['buyer']['email']??'','items'=>$items,'address'=>['country_code'=>$address['countryCode']??'PL','given_name'=>$address['firstName']??'','family_name'=>$address['lastName']??'','organization'=>$address['companyName']??'','address_line1'=>$address['street']??'','locality'=>$address['city']??'','postal_code'=>$address['zipCode']??''],'remote_paid_amount'=>$o['payment']['paidAmount']['amount']??NULL,'fulfillment_by'=>'merchant'];
  }
}
