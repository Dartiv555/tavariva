<?php
namespace Drupal\tv_service_forms\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\tv_service_forms\Cases;
use Drupal\webform\Entity\WebformSubmission;
final class CaseStatusForm extends FormBase {
  public function getFormId(): string {return 'tv_customer_case_status';}
  public function buildForm(array $form,FormStateInterface $form_state,int $case=0): array {
    $data=Cases::get($case);if(!$data)throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();$form_state->set('case_id',$case);
    $submission=WebformSubmission::load($data['sid']);$values=$submission?->getData()??[];
    $form['summary']=['#theme'=>'item_list','#items'=>array_map(static fn($v)=>['#plain_text'=>$v],[$data['reference'],Cases::kinds()[$data['kind']]??$data['kind'],'Klient: '.($values['name']??'').' · '.($values['email']??''),'Zamówienie: '.($data['order_id']?:($values['order_number']??'—'))])];
    $form['message']=['#type'=>'item','#title'=>'Treść zgłoszenia','#plain_text'=>$values['message']??''];
    if($submission)$form['webform']=['#type'=>'link','#title'=>'Pełne dane i załączniki w Webform','#url'=>Url::fromRoute('entity.webform_submission.canonical',['webform'=>$submission->getWebform()->id(),'webform_submission'=>$submission->id()])];
    $form['status']=['#type'=>'select','#title'=>'Status zgłoszenia','#options'=>Cases::statuses(),'#default_value'=>$data['status'],'#required'=>TRUE];
    $form['message_public']=['#type'=>'textarea','#title'=>'Informacja dla klienta','#description'=>'Ta treść pojawi się w historii zgłoszenia i w powiadomieniu e-mail.','#maxlength'=>5000,'#required'=>TRUE];
    $form['help']=['#markup'=>'<p>Zmiana statusu nie wykonuje zwrotu płatności ani korekty magazynowej. Rozliczenie wykonaj osobno po weryfikacji zgłoszenia.</p>'];
    $form['actions']=['#type'=>'actions','submit'=>['#type'=>'submit','#value'=>'Zapisz status i powiadom klienta']];return $form;
  }
  public function submitForm(array &$form,FormStateInterface $form_state): void {
    $id=(int)$form_state->get('case_id');$now=\Drupal::time()->getCurrentTime();$transaction=\Drupal::database()->startTransaction();
    \Drupal::database()->update('tv_service_case')->fields(['status'=>$form_state->getValue('status'),'changed'=>$now])->condition('id',$id)->execute();
    $log=(int)\Drupal::database()->insert('tv_service_case_log')->fields(['case_id'=>$id,'uid'=>\Drupal::currentUser()->id(),'created'=>$now,'status'=>$form_state->getValue('status'),'message'=>$form_state->getValue('message_public')])->execute();
    \Drupal::queue('tv_service_mail')->createItem(['id'=>$id,'customer'=>TRUE,'log_id'=>$log]);unset($transaction);
    $this->messenger()->addStatus('Zapisano status. Powiadomienie czeka w kolejce.');$form_state->setRedirect('tv_service_forms.admin');
  }
}
