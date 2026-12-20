<?php
namespace Drupal\tv_service_forms\Plugin\QueueWorker;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\Queue\DelayedRequeueException;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\tv_service_forms\Cases;
use Drupal\webform\Entity\WebformSubmission;
#[QueueWorker(id:'tv_service_mail',title:new TranslatableMarkup('Tavariva — potwierdzenia Webform i zgłoszeń'),cron:['time'=>15])]
final class ServiceMail extends QueueWorkerBase {
  public function processItem($payload): void {
    $id=(int)$payload['id'];$customer=!empty($payload['customer']);$logId=(int)($payload['log_id']??0);
    $key='tv_service_mail:'.$id.':'.(int)$customer.':'.$logId;$lock=\Drupal::lock();
    if(!$lock->acquire($key,60))throw new DelayedRequeueException(60);
    try{
      $case=Cases::get($id);if(!$case)return;
      $log=$logId?\Drupal::database()->select('tv_service_case_log','l')->fields('l')->condition('id',$logId)->condition('case_id',$id)->execute()->fetchAssoc():NULL;
      if(($logId&&(!$log||$log['mailed']))||(!$logId&&$case[$customer?'confirmed':'admin_notified']))return;
      $submission=WebformSubmission::load($case['sid']);if(!$submission)return;$data=$submission->getData();
      $recipient=$customer?($data['email']??''):\Drupal::config('tv_support.settings')->get('email');
      if(!$recipient)throw new DelayedRequeueException(3600,'Adres obsługi klienta nie jest skonfigurowany.');
      $body='Numer zgłoszenia: '.$case['reference']."\nRodzaj: ".(Cases::kinds()[$case['kind']]??$case['kind'])."\nStatus: ".(Cases::statuses()[$case['status']]??$case['status'])."\nData otrzymania: ".gmdate('Y-m-d H:i:s',(int)$case['created'])." UTC\n\n";
      $body.=$log?($log['message']."\n\n"):(($data['message']??'')."\n\n");
      $body.='Sprzedawca: '.\Drupal::config('tv_support.settings')->get('seller_name');
      $result=\Drupal::service('plugin.manager.mail')->mail('tv_support','submission',$recipient,'pl',['subject'=>'Tavariva — '.($log?'aktualizacja zgłoszenia ':'potwierdzenie zgłoszenia ').$case['reference'],'body'=>$body]);
      if(empty($result['result']))throw new DelayedRequeueException(300,'Powiadomienie czeka na ponowienie.');
      if($log)\Drupal::database()->update('tv_service_case_log')->fields(['mailed'=>time()])->condition('id',$logId)->execute();
      else \Drupal::database()->update('tv_service_case')->fields([$customer?'confirmed':'admin_notified'=>time()])->condition('id',$id)->execute();
    }finally{$lock->release($key);}
  }
}
