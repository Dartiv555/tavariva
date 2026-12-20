<?php
namespace Drupal\tv_marketplace;

/** Durable, account-bound jobs. Remote writes are never retried blindly. */
final class Jobs {
  public static function enqueue(string $channel,string $operation,int $target=0,int $revision=0,array $arguments=[]): int {
    $s=Registry::settings($channel);Registry::get($channel);
    if(!$s['enabled'])throw new \InvalidArgumentException('Najpierw skonfiguruj i włącz połączenie API.');
    $arguments['_account_key']=Registry::accountKey($channel,$s);
    $id=\Drupal::database()->insert('tv_market_job')->fields(['channel'=>$channel,'environment'=>$s['environment'],'operation'=>$operation,'target_id'=>$target,'revision'=>$revision,'status'=>'queued','arguments'=>json_encode($arguments),'result'=>'{}','attempts'=>0,'created'=>time(),'changed'=>time(),'next_attempt'=>0])->execute();
    \Drupal::queue('tv_marketplace')->createItem(['id'=>(int)$id]);return (int)$id;
  }
  public static function load(int $id): ?object {return \Drupal::database()->select('tv_market_job','j')->fields('j')->condition('id',$id)->execute()->fetchObject()?:NULL;}
  public static function process(int $id): void {
    $lock=\Drupal::lock();if(!$lock->acquire('tv_market_job:'.$id,180))return;
    try{
      $j=self::load($id);if(!$j||!in_array($j->status,['queued','retry'],TRUE)||$j->next_attempt>time())return;
      $s=Registry::settings($j->channel);$a=json_decode($j->arguments,TRUE);$adapter=Registry::get($j->channel);
      if(!$s['enabled']||$s['environment']!==$j->environment||!hash_equals($a['_account_key'],Registry::accountKey($j->channel,$s)))throw new ApiException('Połączenie wyłączono lub zmieniono konto / środowisko. Utwórz nowe zadanie.');
      self::update($id,['status'=>'running','attempts'=>$j->attempts+1]);
      if(in_array($j->operation,['submit','publish','refresh'],TRUE)){
        $offer=\Drupal::database()->select('tv_market_offer','o')->fields('o')->condition('id',$j->target_id)->execute()->fetchObject();
        if(!$offer||$offer->channel!==$j->channel||(int)$offer->revision!==(int)$j->revision)throw new ApiException('Oferta została zmieniona. Utwórz nowe zadanie.');
        $meta=json_decode($offer->response,TRUE);if(($meta['_account_key']??'')!==$a['_account_key'])throw new ApiException('Oferta jest przypisana do innego konta.');
        $variation=\Drupal\commerce_product\Entity\ProductVariation::load($offer->variation_id);if(!$variation)throw new ApiException('Wariant nie istnieje.');
        if($j->operation==='refresh'){$r=$adapter->fetchOffer($offer->external_id,$s);}
        else{
          $publish=$j->operation==='publish';if($publish&&(!$s['allow_publish']||!$variation->isPublished()||!$variation->getProduct()->isPublished()))throw new ApiException('Publikowanie wymaga aktywnej zgody oraz opublikowanego produktu i wariantu.');
          $payload=json_decode($offer->payload,TRUE);$issues=$adapter->validate($payload,$s);if($issues)throw new ApiException(implode(' ',$issues));
          $r=$adapter->submit($variation,$payload,$s,$publish,$offer->external_id);
        }
        \Drupal::database()->update('tv_market_offer')->fields(['external_id'=>$r['remote_id']??$offer->external_id,'status'=>$r['status']??'submitted','response'=>json_encode($r+['_account_key'=>$a['_account_key']]),'changed'=>time()])->condition('id',$offer->id)->condition('revision',$j->revision)->execute();
        $result=['status'=>$r['status']??'submitted'];
      }
      elseif($j->operation==='orders'){
        $r=$adapter->fetchOrders($s,$a);$count=0;
        foreach($r['orders']as$raw){$order=$adapter->normalizeOrder($raw);if(empty($order['external_id']))throw new ApiException('Odpowiedź nie zawiera identyfikatora zamówienia.');
          $key=hash('sha256',$a['_account_key'].'|'.$order['external_id']);$order['_account_key']=$a['_account_key'];
          $old=\Drupal::database()->select('tv_market_order','o')->fields('o',['id'])->condition('channel',$j->channel)->condition('environment',$j->environment)->condition('external_key',$key)->execute()->fetchField();
          $fields=['data'=>json_encode($order),'changed'=>time()];
          if($old)\Drupal::database()->update('tv_market_order')->fields($fields)->condition('id',$old)->execute();
          else \Drupal::database()->insert('tv_market_order')->fields($fields+['channel'=>$j->channel,'environment'=>$j->environment,'external_key'=>$key,'external_id'=>$order['external_id'],'order_id'=>0,'status'=>'review','message'=>'','created'=>time()])->execute();$count++;
        }
        $result=['received'=>$count];
        if($r['cursor']!==NULL){if(($a['page']??0)>=9999)throw new ApiException('Osiągnięto limit stron. Zawęź zakres dat.');$a['cursor']=$r['cursor'];$a['page']=($a['page']??0)+1;$next=self::enqueue($j->channel,'orders',0,0,$a);self::update($next,['next_attempt'=>time()+max(1,(int)($r['delay']??1))]);}
      }else throw new ApiException('Nieznana operacja.');
      self::update($id,['status'=>'completed','result'=>json_encode($result)]);
    }catch(ApiException $e){$j=self::load($id);$retry=!$e->uncertain&&in_array($e->httpStatus,[429,502,503,504],TRUE)&&$j->attempts<8;self::update($id,['status'=>$e->uncertain?'uncertain':($retry?'retry':'failed'),'result'=>json_encode(['message'=>$e->getMessage()]),'next_attempt'=>$retry?time()+max(60,$e->retryAfter):0]);}
    catch(\Throwable $e){self::update($id,['status'=>'failed','result'=>json_encode(['message'=>'Błąd przetwarzania. Sprawdź konfigurację i wymagania kanału.'])]);\Drupal::logger('tv_marketplace')->error('Job @id failed: @class',['@id'=>$id,'@class'=>get_class($e)]);}
    finally{$lock->release('tv_market_job:'.$id);}
  }
  public static function update(int $id,array $fields): void {\Drupal::database()->update('tv_market_job')->fields($fields+['changed'=>time()])->condition('id',$id)->execute();}
}
