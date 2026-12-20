<?php
namespace Drupal\tv_service_forms;
use Drupal\webform\Entity\Webform;

final class FormsSetup {
  public static function install(): void {
    foreach(['contact'=>'Kontakt z obsługą klienta','withdrawal'=>'Odstąpienie od umowy','return'=>'Zgłoś zwrot towaru','complaint'=>'Zgłoś reklamację']as$kind=>$title){
      $id='tv_'.$kind;
      if($existing=Webform::load($id)){$existing->setAccessRules($existing->getAccessRules()+\Drupal::service('webform.access_rules_manager')->getDefaultAccessRules())->save();continue;}
      $elements=[
        'name'=>['#type'=>'textfield','#title'=>'Imię i nazwisko','#required'=>TRUE,'#maxlength'=>160],
        'email'=>['#type'=>'email','#title'=>'E-mail do odpowiedzi','#required'=>TRUE,'#maxlength'=>254],
      ];
      if($kind==='contact')$elements['subject']=['#type'=>'textfield','#title'=>'Temat','#required'=>TRUE,'#maxlength'=>200];
      if($kind==='withdrawal'){
        $elements['order_number']=['#type'=>'textfield','#title'=>'Numer zamówienia (jeśli znasz)','#maxlength'=>100];
        $elements['received']=['#type'=>'date','#title'=>'Data otrzymania towaru (opcjonalnie)'];
      }
      if(in_array($kind,['return','complaint'],TRUE)){
        $elements['selected_items']=['#type'=>'hidden','#title'=>'Pozycje zgłoszenia'];
        $elements['order_number']=['#type'=>'textfield','#title'=>'Numer zamówienia','#readonly'=>TRUE];
        $elements['reason']=['#type'=>'select','#title'=>'Powód zgłoszenia','#required'=>TRUE,'#options'=>$kind==='return'?['withdrawal'=>'Odstąpienie od umowy','wrong_item'=>'Otrzymano inny produkt','other'=>'Inny powód']:['defect'=>'Produkt ma wadę','damaged'=>'Produkt dotarł uszkodzony','incomplete'=>'Brakuje elementów','other'=>'Inny problem']];
        if($kind==='complaint')$elements['requested_resolution']=['#type'=>'select','#title'=>'Oczekiwany sposób rozwiązania','#required'=>TRUE,'#options'=>['repair'=>'Naprawa','replacement'=>'Wymiana','price_reduction'=>'Obniżenie ceny','refund'=>'Zwrot środków','contact'=>'Proszę o kontakt']];
        $elements['photos']=['#type'=>'webform_document_file','#title'=>'Zdjęcia lub dokumenty (opcjonalnie)','#multiple'=>TRUE,'#file_extensions'=>'pdf jpg jpeg png webp','#max_filesize'=>10,'#upload_location'=>'private://webform/customer-service'];
      }
      $elements['message']=['#type'=>'textarea','#title'=>$kind==='withdrawal'?'Towary objęte odstąpieniem i treść oświadczenia':($kind==='contact'?'Wiadomość':'Opisz szczegóły zgłoszenia'),'#required'=>TRUE,'#maxlength'=>10000,'#rows'=>6];
      if($kind==='withdrawal'){
        $elements['message']['#default_value']='Niniejszym odstępuję od umowy sprzedaży następujących towarów: ';
        $elements['declaration']=['#type'=>'checkbox','#title'=>'Oświadczam, że odstępuję od umowy w zakresie wskazanym powyżej.','#required'=>TRUE];
      }
      $elements['privacy']=['#type'=>'webform_markup','#markup'=>'<p>Dane wykorzystujemy do obsługi zgłoszenia. <a href="/informacje/polityka-prywatnosci">Polityka prywatności</a>.</p>'];
      $elements['website']=['#type'=>'textfield','#title'=>'Pozostaw to pole puste','#maxlength'=>80,'#attributes'=>['autocomplete'=>'off','tabindex'=>'-1'],'#wrapper_attributes'=>['class'=>['tv-form-trap']]];
      $elements['actions']=['#type'=>'webform_actions','#submit__label'=>$kind==='contact'?'Wyślij wiadomość':($kind==='withdrawal'?'Potwierdź odstąpienie od umowy':'Wyślij zgłoszenie')];
      $webform=Webform::create(['id'=>$id,'title'=>$title,'status'=>'open','uid'=>1,'langcode'=>'pl','categories'=>['Obsługa klienta']]);
      $webform->setElements($elements)->setSettings(['page'=>TRUE,'form_prepopulate'=>FALSE,'form_prepopulate_source_entity'=>FALSE,'form_disable_remote_addr'=>TRUE,'confirmation_type'=>'inline','confirmation_message'=>'<h2>Dziękujemy za zgłoszenie</h2><p>Zapisaliśmy je do obsługi. Zachowaj numer zgłoszenia z potwierdzenia.</p>','submission_log'=>TRUE,'purge'=>'none']);
      $webform->setAccessRules(['create'=>['roles'=>in_array($kind,['contact','withdrawal'],TRUE)?['anonymous','authenticated']:['authenticated'],'users'=>[],'permissions'=>[]], 'view_any'=>['roles'=>[],'users'=>[],'permissions'=>['administer tavariva customer service']], 'update_any'=>['roles'=>[],'users'=>[],'permissions'=>['administer tavariva customer service']]]+\Drupal::service('webform.access_rules_manager')->getDefaultAccessRules());
      $webform->set('handlers',['tv_service'=>['id'=>'tv_service','handler_id'=>'tv_service','label'=>'Tavariva — obsługa zgłoszeń','status'=>TRUE,'weight'=>0,'conditions'=>[],'settings'=>[]]])->save();
    }
    // This was installed as Webform's example alongside the module, not a shop form.
    if(($example=Webform::load('contact'))&&!\Drupal::entityTypeManager()->getStorage('webform_submission')->getQuery()->accessCheck(FALSE)->condition('webform_id','contact')->count()->execute())$example->set('status','closed')->save();
  }
}
