<?php
namespace Drupal\tv_profitability\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\tv_profitability\ProfitCalculator;

final class CalculatorForm extends FormBase {
  public function getFormId(): string {return 'tv_profit_calculator';}
  public function buildForm(array $form,FormStateInterface $form_state): array {
    $id=(int)($form_state->getValue('variation_id')?:\Drupal::request()->query->get('variant_id',0));
    $variant=$id?ProductVariation::load($id):NULL;
    $channel=$form_state->getValue('channel')?:\Drupal::request()->query->get('channel','shop');
    if(!in_array($channel,['shop','allegro','erli','amazon'],TRUE))$channel='shop';
    $defaults=$form_state->get('profit_defaults')??[];
    if(!$defaults&&$variant){
      $saved=\Drupal::database()->select('tv_profit_scenario','s')->fields('s')->condition('variation_id',$id)->condition('channel',$channel)->execute()->fetchAssoc();
      if($saved)$defaults=json_decode($saved['data'],TRUE)??[];
      $defaults+=['sale_price'=>$variant->getPrice()?->getNumber(),'currency'=>$variant->getPrice()?->getCurrencyCode()?:'PLN'];
    }
    $form['#cache']['max-age']=0;$form['#attached']['library'][]='tv_profitability/calculator';
    $form['intro']=['#markup'=>'<p>Porównaj przychód z kosztami jednego zamówienia. Wpisz aktualną prowizję właściwą dla kategorii i swojej umowy. Wszystkie kwoty muszą mieć tę samą walutę oraz tę samą podstawę netto lub brutto.</p>'];
    $form['context']=['#type'=>'details','#title'=>'Produkt i kanał sprzedaży','#open'=>TRUE];
    $form['context']['variation_id']=['#type'=>'entity_autocomplete','#title'=>'Wariant produktu (opcjonalnie)','#target_type'=>'commerce_product_variation','#default_value'=>$variant];
    $form['context']['channel']=['#type'=>'select','#title'=>'Kanał','#options'=>['shop'=>'Sklep Tavariva','allegro'=>'Allegro','erli'=>'ERLI','amazon'=>'Amazon'],'#default_value'=>$channel];
    $form['context']['load']=['#type'=>'submit','#name'=>'load','#value'=>'Wczytaj zapisane koszty i cenę','#submit'=>['::load'],'#limit_validation_errors'=>[['variation_id'],['channel']]];
    $form['context']['currency']=['#type'=>'textfield','#title'=>'Waluta','#default_value'=>$defaults['currency']??'PLN','#maxlength'=>3,'#required'=>TRUE];
    $form['context']['basis']=['#type'=>'select','#title'=>'Podstawa kwot','#options'=>['gross'=>'Brutto — również wszystkie koszty i opłaty','net'=>'Netto — również wszystkie koszty i opłaty'],'#default_value'=>$defaults['basis']??'gross'];
    $form['amounts']=['#type'=>'details','#title'=>'Przychód i koszt towaru','#open'=>TRUE];
    $labels=['purchase_price'=>'Cena zakupu jednej jednostki','sale_price'=>'Cena sprzedaży jednej jednostki','shipping_charged'=>'Dostawa zapłacona przez klienta (za zamówienie)','shipping_cost'=>'Rzeczywisty koszt wysyłki (za zamówienie)','packaging'=>'Koszt opakowania (za zamówienie)','commission_fixed'=>'Stała opłata marketplace (za zamówienie)','payment_fixed'=>'Stała opłata płatnicza (za zamówienie)','advertising'=>'Reklama przypisana do zamówienia','other_costs'=>'Pozostałe koszty zamówienia','return_reserve'=>'Rezerwa na zwroty / ryzyko na jednostkę'];
    foreach($labels as$key=>$label){$group=in_array($key,['purchase_price','sale_price','shipping_charged'],TRUE)?'amounts':'costs';if(!isset($form[$group]))$form[$group]=['#type'=>'details','#title'=>'Koszty realizacji i opłaty stałe','#open'=>TRUE];$form[$group][$key]=['#type'=>'number','#title'=>$label,'#step'=>'0.000001','#min'=>0,'#default_value'=>$form_state->getValue($key)??$defaults[$key]??(in_array($key,['purchase_price','sale_price'],TRUE)?NULL:'0'),'#required'=>TRUE];}
    $form['amounts']['quantity']=['#type'=>'number','#title'=>'Liczba sprzedawanych jednostek','#min'=>1,'#max'=>999999,'#step'=>1,'#default_value'=>$form_state->getValue('quantity')??$defaults['quantity']??1,'#required'=>TRUE];
    $form['fees']=['#type'=>'details','#title'=>'Prowizje procentowe','#open'=>TRUE];
    foreach(['commission_rate'=>'Prowizja marketplace (%)','payment_rate'=>'Dodatkowa prowizja płatnicza (%)']as$key=>$label)$form['fees'][$key]=['#type'=>'number','#title'=>$label,'#min'=>0,'#max'=>99.999999,'#step'=>'0.000001','#default_value'=>$form_state->getValue($key)??$defaults[$key]??($key==='payment_rate'?'0':NULL),'#required'=>TRUE];
    $form['fees']['commission_shipping']=['#type'=>'checkbox','#title'=>'Marketplace pobiera prowizję również od dostawy zapłaconej przez klienta','#default_value'=>$form_state->getValue('commission_shipping')??$defaults['commission_shipping']??TRUE];
    $form['note']=['#markup'=>'<p>Wynik jest szacunkiem według podanych kosztów, przed PIT/CIT i rozliczeniem VAT. Kalkulator nie pobiera automatycznie cenników prowizji ani kursów walut. Procentowe opłaty są liczone od całego zamówienia, z zaokrągleniem do groszy.</p>'];
    $form['actions']=['#type'=>'actions','calculate'=>['#type'=>'submit','#name'=>'calculate','#value'=>'Oblicz opłacalność'],'save'=>['#type'=>'submit','#name'=>'save','#value'=>'Oblicz i zapisz scenariusz dla wariantu']];
    if($result=$form_state->get('profit_result')){
      $currency=strtoupper($form_state->getValue('currency')?:$defaults['currency']??'PLN');$format=static fn($value)=>\Drupal::service('commerce_price.currency_formatter')->format($value,$currency);
      $form['result']=['#type'=>'container','#attributes'=>['class'=>['tv-profit-result',(float)$result['profit']>=0?'tv-profit-result--positive':'tv-profit-result--negative']],'heading'=>['#type'=>'html_tag','#tag'=>'h2','#value'=>'Szacowany wynik: '.$format($result['profit'])],'margin'=>['#type'=>'html_tag','#tag'=>'p','#value'=>'Marża wyniku: '.$result['margin'].'% · na jednostkę: '.$format($result['profit_per_unit'])],'break_even'=>['#type'=>'html_tag','#tag'=>'p','#value'=>'Cena jednej jednostki na próg rentowności: '.$format($result['break_even'])]];
      $rows=[['Przychód łącznie',$format($result['revenue'])]];$names=['purchase'=>'Zakup towaru','marketplace'=>'Prowizja marketplace','payment'=>'Obsługa płatności','shipping'=>'Wysyłka','packaging'=>'Opakowanie','advertising'=>'Reklama','other'=>'Pozostałe','returns'=>'Rezerwa na zwroty'];foreach($result['costs']as$key=>$value)$rows[]=[$names[$key],$format($value)];$rows[]=['Koszty razem',$format($result['total_cost'])];
      $form['result']['table']=['#type'=>'table','#header'=>['Składnik','Kwota'],'#rows'=>$rows];
    }
    return $form;
  }
  public function load(array &$form,FormStateInterface $form_state): void {
    $id=(int)$form_state->getValue('variation_id');$channel=$form_state->getValue('channel');$defaults=[];
    if($id&&($variant=ProductVariation::load($id))){$row=\Drupal::database()->select('tv_profit_scenario','s')->fields('s')->condition('variation_id',$id)->condition('channel',$channel)->execute()->fetchAssoc();if($row)$defaults=json_decode($row['data'],TRUE)??[];$defaults+=['sale_price'=>$variant->getPrice()?->getNumber(),'currency'=>$variant->getPrice()?->getCurrencyCode()?:'PLN'];}
    $form_state->set('profit_defaults',$defaults)->set('profit_result',NULL);$input=$form_state->getUserInput();foreach(array_merge(ProfitCalculator::MONEY,['quantity','currency','basis','commission_rate','payment_rate','commission_shipping'])as$key){unset($input[$key]);$form_state->unsetValue($key);}$form_state->setUserInput($input)->setRebuild();
  }
  public function validateForm(array &$form,FormStateInterface $form_state): void {
    if(($form_state->getTriggeringElement()['#name']??'')==='load')return;
    $currency=\Drupal\commerce_price\Entity\Currency::load(strtoupper($form_state->getValue('currency')));if(!$currency||!$currency->status())$form_state->setErrorByName('currency','Waluta nie jest aktywna.');
    try{$result=ProfitCalculator::calculate($form_state->getValues());$form_state->set('profit_result',$result);}catch(\InvalidArgumentException $e){$form_state->setErrorByName('sale_price',$e->getMessage());}
    if(($form_state->getTriggeringElement()['#name']??'')==='save'&&!$form_state->getValue('variation_id'))$form_state->setErrorByName('variation_id','Wybierz wariant, aby zapisać jego scenariusz.');
  }
  public function submitForm(array &$form,FormStateInterface $form_state): void {
    if(($form_state->getTriggeringElement()['#name']??'')==='save'){
      $data=$form_state->get('profit_result')['normalized']+['currency'=>strtoupper($form_state->getValue('currency')),'basis'=>$form_state->getValue('basis')];
      \Drupal::database()->merge('tv_profit_scenario')->keys(['variation_id'=>(int)$form_state->getValue('variation_id'),'channel'=>$form_state->getValue('channel')])->fields(['currency'=>$data['currency'],'basis'=>$data['basis'],'data'=>json_encode($data,JSON_THROW_ON_ERROR),'changed'=>time(),'uid'=>\Drupal::currentUser()->id()])->execute();$this->messenger()->addStatus('Zapisano prywatny scenariusz. Cena produktu nie została zmieniona.');
    }
    $form_state->setRebuild();
  }
}
