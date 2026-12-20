<?php
namespace Drupal\tv_marketplace;
final class Registry {
  public static function initialize(): void {foreach(['allegro','erli','amazon']as$id){$config=\Drupal::configFactory()->getEditable('tv_marketplace.channel.'.$id);if($config->isNew())$config->setData(self::settings($id))->save();}}
  public static function all(): array {
    $result=[];foreach(\Drupal::moduleHandler()->invokeAll('tv_marketplace_adapters')as$id=>$class)if(is_subclass_of($class,AdapterInterface::class))$result[$id]=new $class();return $result;
  }
  public static function get(string $id): AdapterInterface {return self::all()[$id]??throw new \InvalidArgumentException('Nieznany lub wyłączony kanał sprzedaży.');}
  public static function settings(string $id): array {
    return (\Drupal::config('tv_marketplace.channel.'.$id)->getRawData()?:[])+['enabled'=>FALSE,'allow_publish'=>FALSE,'environment'=>'sandbox','store_id'=>1,'seller_id'=>'','marketplace_id'=>'','currency'=>'PLN','client_id'=>'','client_secret_key'=>'','refresh_token_key'=>'','api_key'=>'','category_id'=>'','shipping_rate_id'=>'','return_policy_id'=>'','warranty_id'=>'','product_type'=>'','locale'=>'pl_PL','region'=>'eu','market'=>'pl','order_interval'=>0];
  }
  public static function accountKey(string $id,array $settings): string {
    $identity=$settings['seller_id']?:$settings['client_id'];
    if($id==='allegro')$identity=Secrets::token('allegro')['account_id']??$identity;
    if($id==='erli'){try{$identity=explode(':',Secrets::get($settings['api_key']),2)[0];}catch(ApiException){$identity='unconfigured';}}
    return hash('sha256',$id.'|'.$settings['environment'].'|'.$identity);
  }
}
