<?php
namespace Drupal\tv_marketplace\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\tv_marketplace\Jobs;
final class JobForm extends FormBase {
  public function getFormId(){return 'tv_market_job';}
  public function buildForm(array $form,FormStateInterface $form_state,int $job=0){$j=Jobs::load($job);if(!$j)throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();$form_state->set('job',$job);$form['summary']=['#type'=>'item','#title'=>'Zadanie #'.$job,'#plain_text'=>$j->channel.' · '.$j->environment.' · '.$j->operation.' · '.$j->status];$form['result']=['#type'=>'item','#title'=>'Wynik','#plain_text'=>json_encode(json_decode($j->result,TRUE),JSON_UNESCAPED_UNICODE)];if(in_array($j->status,['queued','retry'],TRUE)){$form['run']=['#type'=>'submit','#value'=>'Wykonaj teraz','#name'=>'run'];$form['cancel']=['#type'=>'submit','#value'=>'Anuluj','#name'=>'cancel'];}if($j->status==='uncertain')$form['help']=['#markup'=>'<p>Nie potwierdzono odpowiedzi na zapis. Sprawdź ofertę na marketplace i przypisz jej ID przed ponownym wysłaniem.</p>'];return $form;}
  public function submitForm(array &$form,FormStateInterface $form_state){$id=$form_state->get('job');if($form_state->getTriggeringElement()['#name']==='cancel')Jobs::update($id,['status'=>'canceled']);else Jobs::process($id);$form_state->setRebuild();}
}

