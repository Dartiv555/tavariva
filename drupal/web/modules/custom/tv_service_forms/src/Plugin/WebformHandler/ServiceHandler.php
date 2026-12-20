<?php
namespace Drupal\tv_service_forms\Plugin\WebformHandler;
use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Drupal\tv_service_forms\Cases;
use Drupal\commerce_order\Entity\OrderInterface;

/**
 * @WebformHandler(
 *   id = "tv_service",
 *   label = @Translation("Tavariva — obsługa klienta"),
 *   category = @Translation("Tavariva"),
 *   description = @Translation("Private service cases, order-item validation and queued confirmations."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_SINGLE,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 *   submission = \Drupal\webform\Plugin\WebformHandlerInterface::SUBMISSION_REQUIRED
 * )
 */
final class ServiceHandler extends WebformHandlerBase {
  private function kind(WebformSubmissionInterface $submission): string {return substr($submission->getWebform()->id(),3);}
  public function alterForm(array &$form,FormStateInterface $form_state,WebformSubmissionInterface $submission){
    $form['#attributes']['class'][]='tv-service-form';$form['#attached']['library'][]='tv_service_forms/forms';
    $kind=$this->kind($submission);$order=$submission->getSourceEntity();
    if(!in_array($kind,['return','complaint'],TRUE))return;
    if(!$order instanceof OrderInterface||!Cases::orderAccess($order))return;
    $form['elements']['tv_items']=['#type'=>'fieldset','#title'=>'Wybierz produkty i ilości','#weight'=>-10,'#attributes'=>['class'=>['tv-case-items']]];
    foreach($order->getItems()as$item){
      $id=(string)$item->id();$max=max(1,(int)floor((float)$item->getQuantity()));
      $form['elements']['tv_items'][$id]=['#type'=>'container','#attributes'=>['class'=>['tv-case-item']]];
      $form['elements']['tv_items'][$id]['selected']=['#type'=>'checkbox','#title'=>$item->getTitle(),'#parents'=>['tv_order_items',$id,'selected']];
      $form['elements']['tv_items'][$id]['quantity']=['#type'=>'number','#title'=>'Liczba sztuk / jednostek','#min'=>1,'#max'=>$max,'#step'=>1,'#default_value'=>1,'#parents'=>['tv_order_items',$id,'quantity'],'#description'=>'Kupiono: '.$max];
    }
    if(isset($form['elements']['order_number']))$form['elements']['order_number']['#value']=$order->getOrderNumber()?:$order->id();
    if(isset($form['elements']['email']))$form['elements']['email']['#default_value']=$order->getEmail();
    if(isset($form['elements']['name']))$form['elements']['name']['#default_value']=\Drupal::currentUser()->getDisplayName();
  }
  public function validateForm(array &$form,FormStateInterface $form_state,WebformSubmissionInterface $submission){
    $identifier=hash_hmac('sha256',\Drupal::request()->getClientIp()??'',\Drupal::service('private_key')->get());
    $form_state->set('tv_service_flood',$identifier);
    if(!\Drupal::service('flood')->isAllowed('tv_service.submit',10,3600,$identifier))$form_state->setErrorByName('email','Osiągnięto limit zgłoszeń. Spróbuj ponownie później.');
    if(trim((string)$form_state->getValue('website'))!=='')$form_state->setErrorByName('website','Nie udało się wysłać formularza.');
    $kind=$this->kind($submission);
    if(in_array($kind,['return','complaint'],TRUE)){
      $order=$submission->getSourceEntity();
      if(!$order instanceof OrderInterface){$form_state->setErrorByName('selected_items','Otwórz formularz z poziomu własnego zamówienia.');return;}
      $selected=[];foreach($form_state->getValue('tv_order_items')??[]as$id=>$value)if(!empty($value['selected']))$selected[(string)$id]=$value['quantity']??0;
      try{$selected=Cases::validateItems($order,$selected,$kind);$json=json_encode($selected,JSON_THROW_ON_ERROR);$form_state->setValue('selected_items',$json);$submission->setElementData('selected_items',$json);$submission->setElementData('order_number',$order->getOrderNumber()?:$order->id());}
      catch(\InvalidArgumentException $e){$form_state->setErrorByName('selected_items',$e->getMessage());}
    }
  }
  public function submitForm(array &$form,FormStateInterface $form_state,WebformSubmissionInterface $submission){
    if($identifier=$form_state->get('tv_service_flood'))\Drupal::service('flood')->register('tv_service.submit',3600,$identifier);
    if(in_array($this->kind($submission),['return','complaint'],TRUE))$submission->setElementData('selected_items',$form_state->getValue('selected_items'));
  }
  public function preSave(WebformSubmissionInterface $submission){
    if(!$submission->isNew()||$submission->isDraft())return;
    $kind=$this->kind($submission);
    if(in_array($kind,['return','complaint'],TRUE)){
      $order=$submission->getSourceEntity();
      if(!$order instanceof OrderInterface)throw new \InvalidArgumentException('Zgłoszenie wymaga zamówienia.');
      Cases::validateItems($order,json_decode($submission->getData()['selected_items']??'{}',TRUE)?:[],$kind);
      $submission->setOwnerId($order->getCustomerId());
    }
  }
  public function postSave(WebformSubmissionInterface $submission,$update=TRUE){
    if($submission->isDraft())return;
    Cases::create($submission,$this->kind($submission));
  }
  public function postDelete(WebformSubmissionInterface $submission){
    $db=\Drupal::database();$ids=$db->select('tv_service_case','c')->fields('c',['id'])->condition('sid',$submission->id())->execute()->fetchCol();
    if($ids)$db->delete('tv_service_case_log')->condition('case_id',$ids,'IN')->execute();
    $db->delete('tv_service_case')->condition('sid',$submission->id())->execute();
  }
}
