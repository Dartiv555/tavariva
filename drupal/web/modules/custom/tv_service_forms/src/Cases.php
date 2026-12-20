<?php
namespace Drupal\tv_service_forms;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\Core\Access\AccessResult;

final class Cases {
  public static function statuses(): array {return ['new'=>'Otrzymane','in_review'=>'W trakcie rozpatrywania','approved'=>'Zaakceptowane','rejected'=>'Odrzucone','completed'=>'Zakończone'];}
  public static function kinds(): array {return ['contact'=>'Wiadomość','withdrawal'=>'Odstąpienie','return'=>'Zwrot towaru','complaint'=>'Reklamacja'];}
  public static function get(int $id): ?array {return \Drupal::database()->select('tv_service_case','c')->fields('c')->condition('id',$id)->execute()->fetchAssoc()?:NULL;}
  public static function orderAccess(OrderInterface $order): bool {
    $account=\Drupal::currentUser();
    return $account->isAuthenticated()&&$order->getPlacedTime()&&!in_array($order->getState()->value,['draft','canceled','cancelled'],TRUE)&&($account->hasPermission('administer tavariva customer service')||(string)$order->getCustomerId()===(string)$account->id())&&$order->access('view');
  }
  public static function validateItems(OrderInterface $order,array $selected,string $kind,?int $excludeSid=NULL): array {
    if(!self::orderAccess($order))throw new \InvalidArgumentException('Możesz zgłosić tylko własne złożone zamówienie.');
    $available=[];foreach($order->getItems()as$item)$available[(string)$item->id()]=(int)floor((float)$item->getQuantity());
    $used=[];
    $query=\Drupal::database()->select('tv_service_case','c')->fields('c',['items'])->condition('order_id',$order->id())->condition('kind',$kind)->condition('status',$kind==='return'?['new','in_review','approved','completed']:['new','in_review'],'IN');
    if($excludeSid)$query->condition('sid',$excludeSid,'<>');
    foreach($query->execute()as$case)foreach(json_decode($case->items,TRUE)??[]as$id=>$qty)$used[$id]=($used[$id]??0)+(int)$qty;
    $result=[];
    foreach($selected as$id=>$quantity){
      if(!isset($available[(string)$id])||!preg_match('/^\d+$/D',(string)$quantity)||(int)$quantity<1||(int)$quantity>max(0,$available[$id]-($used[$id]??0)))throw new \InvalidArgumentException('Sprawdź pozycje i ilości. Część towarów może być już objęta innym zgłoszeniem.');
      $result[(string)$id]=(int)$quantity;
    }
    if(!$result)throw new \InvalidArgumentException('Wybierz przynajmniej jeden produkt.');
    return $result;
  }
  public static function create($submission,string $kind): int {
    $order=$submission->getSourceEntity();$key='tv_service_case:'.($order instanceof OrderInterface?$order->id():$submission->id()).':'.$kind;$lock=\Drupal::lock();
    if(!$lock->acquire($key,60))throw new \RuntimeException('To zgłoszenie jest właśnie przetwarzane.');
    try{return self::createLocked($submission,$kind);}finally{$lock->release($key);}
  }
  private static function createLocked($submission,string $kind): int {
    $db=\Drupal::database();
    $existing=$db->select('tv_service_case','c')->fields('c',['id'])->condition('sid',$submission->id())->execute()->fetchField();if($existing)return(int)$existing;
    $order=$submission->getSourceEntity();$items=[];
    if(in_array($kind,['return','complaint'],TRUE)){
      if(!$order instanceof OrderInterface)throw new \InvalidArgumentException('Otwórz formularz z poziomu zamówienia.');
      $items=self::validateItems($order,json_decode($submission->getData()['selected_items']??'{}',TRUE)?:[],$kind);
    }else$order=NULL;
    $now=\Drupal::time()->getCurrentTime();
    $id=(int)$db->insert('tv_service_case')->fields(['sid'=>$submission->id(),'uid'=>$order?->getCustomerId()??$submission->getOwnerId(),'order_id'=>$order?->id()??0,'kind'=>$kind,'status'=>'new','reference'=>\Drupal::service('uuid')->generate(),'items'=>json_encode($items,JSON_THROW_ON_ERROR),'created'=>$now,'changed'=>$now])->execute();
    $reference='TV-'.gmdate('Y',$now).'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT);
    $db->update('tv_service_case')->fields(['reference'=>$reference])->condition('id',$id)->execute();
    $db->insert('tv_service_case_log')->fields(['case_id'=>$id,'uid'=>$submission->getOwnerId(),'created'=>$now,'status'=>'new','message'=>'Zgłoszenie zostało przyjęte do obsługi.'])->execute();
    \Drupal::queue('tv_service_mail')->createItem(['id'=>$id,'customer'=>TRUE]);
    if(\Drupal::config('tv_support.settings')->get('email'))\Drupal::queue('tv_service_mail')->createItem(['id'=>$id,'customer'=>FALSE]);
    \Drupal::messenger()->addStatus(t('Przyjęliśmy zgłoszenie. Numer: @reference.',['@reference'=>$reference]));
    return $id;
  }
}
