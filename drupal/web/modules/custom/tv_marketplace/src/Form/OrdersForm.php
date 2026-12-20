<?php
namespace Drupal\tv_marketplace\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\tv_marketplace\{Registry,Jobs};
final class OrdersForm extends FormBase {
  public function getFormId(){return 'tv_market_orders';}
  public function buildForm(array $form,FormStateInterface $form_state,string $channel='allegro'){Registry::get($channel);$form_state->set('channel',$channel);$form['intro']=['#markup'=>'<p>Pobieranie zapisuje zamówienia w prywatnej skrzynce. Utworzenie zamówienia Commerce wymaga sprawdzenia pozycji i cen. Pobranie nie pobiera pieniędzy ani nie zmienia stanu magazynowego.</p>'];$form['since']=['#type'=>'date','#title'=>'Pobierz od dnia (UTC)','#default_value'=>gmdate('Y-m-d',time()-7*86400),'#required'=>TRUE];$form['fetch']=['#type'=>'submit','#value'=>'Zleć pobranie zamówień'];$rows=[];foreach(\Drupal::database()->select('tv_market_order','o')->fields('o')->condition('channel',$channel)->orderBy('changed','DESC')->range(0,100)->execute()as$o){$data=json_decode($o->data,TRUE);$rows[]=[Link::createFromRoute($o->external_id,'tv_marketplace.order',['channel'=>$channel,'inbox'=>$o->id]),$o->environment,$data['status']??'',$o->status,$o->order_id?:'—'];}$form['inbox']=['#type'=>'table','#header'=>['Zamówienie','Środowisko','Status marketplace','Obsługa','Commerce'],'#rows'=>$rows,'#empty'=>'Brak pobranych zamówień.'];return $form;}
  public function validateForm(array &$form,FormStateInterface $form_state){$since=strtotime($form_state->getValue('since').' UTC');if(!$since||$since>time()-120)$form_state->setErrorByName('since','Wybierz wcześniejszą datę.');}
  public function submitForm(array &$form,FormStateInterface $form_state){try{$id=Jobs::enqueue($form_state->get('channel'),'orders',0,0,['since'=>gmdate('Y-m-d\TH:i:s\Z',strtotime($form_state->getValue('since').' UTC')),'until'=>gmdate('Y-m-d\TH:i:s\Z',time()-120),'page'=>0]);$form_state->setRedirect('tv_marketplace.job',['job'=>$id]);}catch(\Throwable $e){$this->messenger()->addError($e->getMessage());}}
}

