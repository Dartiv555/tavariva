<?php
namespace Drupal\tv_marketplace\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\tv_marketplace\{Registry,Secrets};
final class SettingsForm extends FormBase {
  public function getFormId(){return 'tv_market_settings';}
  public function buildForm(array $form,FormStateInterface $form_state,string $channel='allegro'){
    $a=Registry::get($channel);$s=Registry::settings($channel);$form_state->set('channel',$channel);
    $form['intro']=['#markup'=>'<p>Klucze są przechowywane prywatnie przez Key. Wysyłka ofert wymaga osobnego włączenia. Odpowiedź przyjęta przez API nie oznacza jeszcze publikacji oferty.</p>'];
    $form['enabled']=['#type'=>'checkbox','#title'=>'Włącz połączenie API','#default_value'=>$s['enabled']];
    $form['allow_publish']=['#type'=>'checkbox','#title'=>'Zezwól na ręczne zlecanie publikacji ofert','#default_value'=>$s['allow_publish']];
    $form['environment']=['#type'=>'select','#title'=>'Środowisko','#options'=>['sandbox'=>'Sandbox / testowe','production'=>'Produkcyjne'],'#default_value'=>$s['environment']];
    foreach($a->fields()as$key=>$title)$form[$key]=['#type'=>'textfield','#title'=>$title,'#default_value'=>$s[$key]??'','#maxlength'=>255];
    $stores=[];foreach(\Drupal\commerce_store\Entity\Store::loadMultiple()as$store)$stores[$store->id()]=$store->label();$form['store_id']=['#type'=>'select','#title'=>'Sklep Commerce dla pobranych zamówień','#options'=>$stores,'#default_value'=>$s['store_id'],'#required'=>TRUE];
    if($channel==='amazon')$form['region']=['#type'=>'select','#title'=>'Region Amazon','#options'=>['eu'=>'Europa','na'=>'Ameryka Północna','fe'=>'Daleki Wschód'],'#default_value'=>$s['region']];
    if($channel==='erli')$form['market']=['#type'=>'select','#title'=>'Rynek ERLI','#options'=>['pl'=>'Polska','de'=>'Niemcy'],'#default_value'=>$s['market']];
    $keys=[];foreach(\Drupal\key\Entity\Key::loadMultiple()as$key)$keys[$key->id()]=$key->label();
    $secretFields=match($channel){'allegro'=>['client_secret_key'=>'Client secret'], 'amazon'=>['client_secret_key'=>'LWA Client secret','refresh_token_key'=>'Refresh token'],default=>['api_key'=>'Klucz API ERLI']};
    foreach($secretFields as$key=>$label){$form[$key]=['#type'=>'select','#title'=>$label.' — istniejący Key','#options'=>[''=>'— wybierz —']+$keys,'#default_value'=>$s[$key]];$form[$key.'_new']=['#type'=>'password','#title'=>$label.' — zapisz nowy sekret','#description'=>'Puste pole zachowuje dotychczasowy klucz.'];}
    if($channel==='allegro'){$form['oauth']=['#type'=>'link','#title'=>'Połącz konto Allegro przez OAuth','#url'=>Url::fromRoute('tv_allegro.oauth_start')];$form['callback']=['#type'=>'item','#title'=>'Adres powrotu OAuth aplikacji','#plain_text'=>Url::fromRoute('tv_allegro.oauth_callback',[],['absolute'=>TRUE])->toString()];}
    $form['actions']=['#type'=>'actions'];$form['actions']['save']=['#type'=>'submit','#value'=>'Zapisz połączenie'];$form['actions']['test']=['#type'=>'submit','#value'=>'Sprawdź zapisane połączenie','#submit'=>['::testConnection'],'#limit_validation_errors'=>[]];return $form;
  }
  public function validateForm(array &$form,FormStateInterface $form_state){if(!\Drupal\commerce_store\Entity\Store::load((int)$form_state->getValue('store_id')))$form_state->setErrorByName('store_id','Wybierz istniejący sklep Commerce.');if($form_state->get('channel')==='amazon'&&!in_array($form_state->getValue('region'),['eu','na','fe'],TRUE))$form_state->setErrorByName('region','Dozwolone: eu, na, fe.');}
  public function submitForm(array &$form,FormStateInterface $form_state){$id=$form_state->get('channel');$old=Registry::settings($id);$config=\Drupal::configFactory()->getEditable('tv_marketplace.channel.'.$id);foreach(array_keys($old)as$key)if($form_state->hasValue($key))$config->set($key,in_array($key,['enabled','allow_publish'],TRUE)?(bool)$form_state->getValue($key):($key==='store_id'?(int)$form_state->getValue($key):$form_state->getValue($key)));foreach(['client_secret_key','refresh_token_key','api_key']as$key){$value=trim((string)$form_state->getValue($key.'_new'));if($value!=='')$config->set($key,Secrets::put('tv_market_'.$id.'_'.$key,$value,$id.' '.$key));$form_state->unsetValue($key.'_new');}if($id!=='erli'&&($old['environment']!==$form_state->getValue('environment')||$old['client_id']!==$form_state->getValue('client_id')))Secrets::saveToken($id,[]);$config->save();$this->messenger()->addStatus('Zapisano ustawienia.');}
  public function testConnection(array &$form,FormStateInterface $form_state){$id=$form_state->get('channel');try{$s=Registry::settings($id);if(!$s['enabled'])throw new \RuntimeException('Najpierw zapisz i włącz połączenie.');Registry::get($id)->test($s);$this->messenger()->addStatus('Połączenie API działa.');}catch(\Throwable $e){$this->messenger()->addError($e instanceof \Drupal\tv_marketplace\ApiException?$e->getMessage():'Nie można potwierdzić połączenia.');}}
}



