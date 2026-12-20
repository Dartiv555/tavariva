<?php
namespace Drupal\tv_service_forms\Controller;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Url;
use Drupal\user\UserInterface;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\tv_service_forms\Cases;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ServiceController extends ControllerBase {
  public function contact(): array {return $this->publicForm('contact');}
  public function withdrawal(): array {return $this->publicForm('withdrawal');}
  private function publicForm(string $kind): array {
    $webform=Webform::load('tv_'.$kind);if(!$webform)throw new NotFoundHttpException();
    $build=['#type'=>'container','#attributes'=>['class'=>['tv-service-page']], '#cache'=>['max-age'=>0]];
    $build['intro']=['#type'=>'html_tag','#tag'=>'p','#value'=>$kind==='withdrawal'?'Możesz złożyć oświadczenie bez logowania. Nie musisz podawać przyczyny ani korzystać z tego formularza. Zgłoszenie zapisujemy i przekazujemy do obsługi.':'Opisz, w czym możemy pomóc. Twoja wiadomość trafi do obsługi klienta.'];
    if($kind==='withdrawal')$build['template']=['#type'=>'link','#title'=>'Pobierz wzór formularza odstąpienia','#url'=>Url::fromRoute('tv_support.withdrawal_template')];
    $build['form']=$webform->getSubmissionForm();return $build;
  }
  public function orderAccess(UserInterface $user,OrderInterface $commerce_order): AccessResult {
    return AccessResult::allowedIf((string)$user->id()===(string)$commerce_order->getCustomerId()&&Cases::orderAccess($commerce_order))->cachePerUser()->addCacheableDependency($commerce_order);
  }
  public function userAccess(UserInterface $user): AccessResult {
    return AccessResult::allowedIf($this->currentUser()->isAuthenticated()&&((string)$user->id()===(string)$this->currentUser()->id()||$this->currentUser()->hasPermission('administer tavariva customer service')))->cachePerUser();
  }
  public function caseAccess(UserInterface $user,int $case): AccessResult {
    $data=Cases::get($case);
    return $this->userAccess($user)->andIf(AccessResult::allowedIf($data&&(string)$data['uid']===(string)$user->id()))->setCacheMaxAge(0);
  }
  public function orderForm(UserInterface $user,OrderInterface $commerce_order,string $kind): array {
    $form=Webform::load('tv_'.$kind)->getSubmissionForm(['entity_type'=>'commerce_order','entity_id'=>$commerce_order->id(),'uid'=>$this->currentUser()->id(),'data'=>['order_number'=>$commerce_order->getOrderNumber()?:$commerce_order->id(),'email'=>$commerce_order->getEmail()]]);
    return ['#type'=>'container','#attributes'=>['class'=>['tv-service-page']],'#cache'=>['max-age'=>0], 'intro'=>['#type'=>'html_tag','#tag'=>'p','#value'=>'Wybierz produkty z zamówienia i opisz zgłoszenie. Status sprawdzisz w zakładce „Zwroty i reklamacje”.'],'form'=>$form];
  }
  public function own(UserInterface $user): array {
    return $this->listing((int)$user->id(),FALSE);
  }
  public function admin(): array {return $this->listing(NULL,TRUE);}
  private function listing(?int $uid,bool $admin): array {
    $query=\Drupal::database()->select('tv_service_case','c')->fields('c')->orderBy('created','DESC');
    if($uid!==NULL)$query->condition('uid',$uid)->condition('kind',['return','complaint'],'IN');
    $query=$query->extend('Drupal\Core\Database\Query\PagerSelectExtender')->limit(25);$rows=[];
    foreach($query->execute()as$case){
      $url=$admin?Url::fromRoute('tv_service_forms.manage',['case'=>$case->id]):Url::fromRoute('tv_service_forms.case',['user'=>$uid,'case'=>$case->id]);
      $rows[]=[['data'=>['#type'=>'link','#title'=>$case->reference,'#url'=>$url]],Cases::kinds()[$case->kind]??$case->kind,Cases::statuses()[$case->status]??$case->status,$case->order_id?:'—',date('d.m.Y H:i',$case->created)];
    }
    $build=['#cache'=>['max-age'=>0],'#attached'=>['library'=>['tv_service_forms/forms']], 'intro'=>['#type'=>'html_tag','#tag'=>'p','#value'=>$admin?'Zgłoszenia są zapisywane jako wyniki Webform. Tutaj zmienisz status i dodasz informację widoczną dla klienta.':'Tutaj znajdziesz swoje zwroty, reklamacje i historię ich obsługi. Nowe zgłoszenie rozpoczniesz przy wybranym zamówieniu.'], 'cases'=>['#type'=>'table','#header'=>['Numer zgłoszenia','Rodzaj','Status','Zamówienie','Data'],'#rows'=>$rows,'#empty'=>'Brak zgłoszeń.'],'pager'=>['#type'=>'pager']];
    if($admin){
      $build['webforms']=['#type'=>'link','#title'=>'Formularze i pełne wyniki Webform','#url'=>Url::fromRoute('entity.webform.collection')];
      $build['legacy']=['#type'=>'link','#title'=>'Archiwum wcześniejszych wiadomości','#url'=>Url::fromRoute('tv_support.submissions'),'#prefix'=>'<p>','#suffix'=>'</p>'];
    }
    return $build;
  }
  public function viewCase(UserInterface $user,int $case): array {
    $data=Cases::get($case);if(!$data)throw new NotFoundHttpException();
    $submission=WebformSubmission::load($data['sid']);if(!$submission)throw new NotFoundHttpException();
    $values=$submission->getData();$logs=[];
    foreach(\Drupal::database()->select('tv_service_case_log','l')->fields('l')->condition('case_id',$case)->orderBy('id')->execute()as$log)$logs[]=['#type'=>'container','#attributes'=>['class'=>['tv-case-timeline__event']],'date'=>['#type'=>'html_tag','#tag'=>'time','#value'=>date('d.m.Y H:i',$log->created)],'status'=>['#type'=>'html_tag','#tag'=>'strong','#value'=>Cases::statuses()[$log->status]??$log->status],'message'=>['#plain_text'=>$log->message]];
    $build=['#cache'=>['max-age'=>0],'#attached'=>['library'=>['tv_service_forms/forms']],'heading'=>['#type'=>'html_tag','#tag'=>'h2','#value'=>$data['reference']],'status'=>['#type'=>'html_tag','#tag'=>'p','#value'=>Cases::statuses()[$data['status']]??$data['status']],'message'=>['#type'=>'container','#attributes'=>['class'=>['tv-case-message']],'title'=>['#type'=>'html_tag','#tag'=>'h3','#value'=>'Treść Twojego zgłoszenia'],'text'=>['#plain_text'=>$values['message']??'']],'timeline'=>['#type'=>'container','#attributes'=>['class'=>['tv-case-timeline']]]];
    foreach($logs as$log)$build['timeline'][]=$log;
    return $build;
  }
}
