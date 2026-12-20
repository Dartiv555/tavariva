<?php
namespace Drupal\tv_amazon;
use Drupal\tv_marketplace\AdapterBase;
use Drupal\tv_marketplace\Http;
use Drupal\tv_marketplace\ApiException;
use Drupal\tv_inventory\Stock;
use Drupal\commerce_price\Calculator as D;

final class AmazonAdapter extends AdapterBase {
  public function id(): string{return 'amazon';}
  public function label(): string{return 'Amazon';}
  public function fields(): array{return ['client_id'=>'LWA Client ID','seller_id'=>'Seller ID','marketplace_id'=>'Marketplace ID','product_type'=>'Domyślny productType z Product Type Definitions','locale'=>'Język opisu, np. pl_PL'];}
  private function base(array $s): string {$region=in_array($s['region'],['eu','na','fe'],TRUE)?$s['region']:'eu';return 'https://'.($s['environment']==='sandbox'?'sandbox.':'').'sellingpartnerapi-'.$region.'.amazon.com';}
  private function options(array $s): array{return ['headers'=>['x-amz-access-token'=>Http::accessToken('amazon',$s),'Accept'=>'application/json']];}
  public function test(array $s): array {$r=Http::request('GET',$this->base($s).'/sellers/v1/marketplaceParticipations',$this->options($s));return ['http'=>$r['status'],'marketplaces'=>array_map(static fn($p)=>$p['marketplace']['id']??'', $r['data']['payload']??[])];}
  public function template($variation,array $s): array {
    $market=$s['marketplace_id'];$language=$s['locale'];$images=$this->images($variation);
    $a=['item_name'=>[['value'=>$variation->getProduct()->label(),'language_tag'=>$language,'marketplace_id'=>$market]],'product_description'=>[['value'=>strip_tags($this->description($variation)),'language_tag'=>$language,'marketplace_id'=>$market]],'condition_type'=>[['value'=>'new_new','marketplace_id'=>$market]],'fulfillment_availability'=>[['fulfillment_channel_code'=>'DEFAULT','quantity'=>Stock::level($variation)]],'purchasable_offer'=>[['marketplace_id'=>$market,'currency'=>$variation->getPrice()->getCurrencyCode(),'our_price'=>[['schedule'=>[['value_with_tax'=>(float)D::round($variation->getPrice()->getNumber(),2)]]]]]]];
    if($images)$a['main_product_image_locator']=[['media_location'=>$images[0],'marketplace_id'=>$market]];
    if($ean=$variation->get('field_ean')->value)$a['externally_assigned_product_identifier']=[['type'=>'ean','value'=>$ean,'marketplace_id'=>$market]];
    return ['productType'=>$s['product_type'],'requirements'=>'LISTING','attributes'=>$a];
  }
  public function validate(array $p,array $s): array {
    $a=$p['attributes']??[];$price=$a['purchasable_offer'][0]['our_price'][0]['schedule'][0]['value_with_tax']??NULL;
    $issues=$this->basicIssues(array_column($a['main_product_image_locator']??[],'media_location'),(string)($a['item_name'][0]['value']??''),$price);
    if(empty($p['productType']))$issues[]='Wybierz productType Amazon i uzupełnij wymagane atrybuty jego schematu.';
    if(!$s['seller_id']||!$s['marketplace_id'])$issues[]='Uzupełnij Seller ID i Marketplace ID.';
    return $issues;
  }
  public function submit($variation,array $payload,array $s,bool $publish,string $remoteId=''): array {
    $sku=$remoteId?:$this->externalKey($variation);$query=['marketplaceIds'=>$s['marketplace_id'],'issueLocale'=>$s['locale']];if(!$publish)$query['mode']='VALIDATION_PREVIEW';
    if(isset($payload['attributes']['fulfillment_availability'][0]))$payload['attributes']['fulfillment_availability'][0]['quantity']=min((int)($payload['attributes']['fulfillment_availability'][0]['quantity']??0),Stock::level($variation));
    $r=Http::request('PUT',$this->base($s).'/listings/2021-08-01/items/'.rawurlencode($s['seller_id']).'/'.rawurlencode($sku),$this->options($s)+['query'=>$query,'json'=>$payload],$publish);
    $status=$r['data']['status']??'';$errors=array_filter($r['data']['issues']??[],static fn($i)=>($i['severity']??'')==='ERROR');
    return ['remote_id'=>$sku,'status'=>$errors||$status==='INVALID'?'rejected':($publish?'submitted':'validated'),'response'=>$r['data']];
  }
  public function fetchOffer(string $remoteId,array $s): array {$r=Http::request('GET',$this->base($s).'/listings/2021-08-01/items/'.rawurlencode($s['seller_id']).'/'.rawurlencode($remoteId),$this->options($s)+['query'=>['marketplaceIds'=>$s['marketplace_id'],'includedData'=>'summaries,issues,offers,fulfillmentAvailability']]);return ['remote_id'=>$remoteId,'status'=>'checked','response'=>$r['data']];}
  public function fetchOrders(array $s,array $a): array {
    $query=['lastUpdatedAfter'=>$a['since'],'lastUpdatedBefore'=>$a['until'],'marketplaceIds'=>$s['marketplace_id'],'maxResultsPerPage'=>50,'includedData'=>'BUYER,RECIPIENT,PROCEEDS,FULFILLMENT'];
    if(!empty($a['cursor']))$query['paginationToken']=$a['cursor'];
    $r=Http::request('GET',$this->base($s).'/orders/2026-01-01/orders',$this->options($s)+['query'=>$query]);
    $rate=is_numeric($r['rate_limit'])&&(float)$r['rate_limit']>0?(float)$r['rate_limit']:0.0056;
    return ['orders'=>$r['data']['orders']??[],'cursor'=>$r['data']['pagination']['nextToken']??NULL,'delay'=>max(1,min(600,(int)ceil(1/$rate)))];
  }
  public function normalizeOrder(array $o): array {
    $items=[];$shipping='0';
    foreach($o['orderItems']??[]as$i){
      $qty=(string)($i['quantityOrdered']??0);$price=$i['product']['price']['unitPrice']['amount']??NULL;
      foreach($i['proceeds']['breakdowns']??[]as$b){if(($b['type']??'')==='ITEM'&&isset($b['subtotal']['amount'])&&is_numeric($qty)&&(float)$qty>0)$price=D::divide((string)$b['subtotal']['amount'],$qty,6);if(($b['type']??'')==='SHIPPING')$shipping=D::add($shipping,(string)($b['subtotal']['amount']??'0'));}
      $items[]=['external_product_id'=>(string)($i['product']['sellerSku']??''),'sku'=>(string)($i['product']['sellerSku']??''),'name'=>$i['product']['title']??'','quantity'=>$qty,'unit_price'=>$price===NULL?'':(string)$price];
    }
    $a=$o['recipient']['deliveryAddress']??[];$name=trim($a['name']??'');$parts=explode(' ',$name,2);
    return ['external_id'=>(string)($o['orderId']??''),'status'=>$o['fulfillment']['fulfillmentStatus']??'','currency'=>$o['proceeds']['grandTotal']['currencyCode']??($o['orderItems'][0]['product']['price']['unitPrice']['currencyCode']??''),'total_amount'=>$o['proceeds']['grandTotal']['amount']??NULL,'shipping_amount'=>$shipping,'email'=>$o['buyer']['buyerEmail']??'','items'=>$items,'address'=>['country_code'=>$a['countryCode']??'','given_name'=>$parts[0]??'','family_name'=>$parts[1]??'','organization'=>$a['companyName']??'','address_line1'=>$a['addressLine1']??'','address_line2'=>$a['addressLine2']??'','locality'=>$a['city']??'','administrative_area'=>$a['stateOrRegion']??'','postal_code'=>$a['postalCode']??''],'remote_paid_amount'=>NULL,'fulfillment_by'=>strtolower($o['fulfillment']['fulfilledBy']??'merchant')];
  }
}

