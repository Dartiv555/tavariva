<?php
use Drupal\user\Entity\User;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\tv_service_forms\Cases;
use Drupal\tv_inventory\Stock;
use Drupal\tv_profitability\ProfitCalculator;
function serviceAssert(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
$root=dirname(__DIR__);$path=$root.'/.local/service-test-fixture.json';
if(is_file($path))throw new RuntimeException('Clean previous service fixtures first.');
serviceAssert(\Drupal::config('system.mail')->get('interface.default')==='test_mail_collector','Tests require the local mail collector.');
$supplier=json_decode(file_get_contents($root.'/.local/supplier-test-fixture.json'),TRUE);$variant=ProductVariation::load($supplier['variant_id']);
$token=bin2hex(random_bytes(4));$fixture=['token'=>$token,'users'=>[],'orders'=>[],'submissions'=>[]];
foreach(['a','b']as$letter){$password=bin2hex(random_bytes(12));$user=User::create(['name'=>'TEST SERVICE '.$letter.' '.$token,'mail'=>'service-'.$letter.'-'.$token.'@example.invalid','status'=>TRUE,'pass'=>$password,'langcode'=>'pl','preferred_langcode'=>'pl']);$user->save();$fixture['users'][$letter]=['id'=>(int)$user->id(),'username'=>$user->getAccountName(),'password'=>$password];}
file_put_contents($path,json_encode($fixture,JSON_PRETTY_PRINT));
\Drupal::configFactory()->getEditable('commerce_stock.core_stock_events')->set('core_stock_events_order_complete_event_type','placed')->set('core_stock_events_order_cancel',TRUE)->set('core_stock_events_order_updates',TRUE)->save();
$originalStock=Stock::level($variant);
$item=OrderItem::create(['type'=>'default','purchased_entity'=>$variant->id(),'quantity'=>'2']);$item->setUnitPrice($variant->getPrice(),TRUE);$item->save();
$order=Order::create(['type'=>'default','store_id'=>1,'uid'=>$fixture['users']['a']['id'],'mail'=>'service-a-'.$token.'@example.invalid','order_items'=>[$item],'cart'=>FALSE,'state'=>'draft']);$order->setData('tv_test_fixture',$token);$order->save();
$fixture['orders'][]=(int)$order->id();file_put_contents($path,json_encode($fixture,JSON_PRETTY_PRINT));
$order->getState()->applyTransitionById('place');$order->save();
serviceAssert(Stock::level($variant)===$originalStock-2,'Placing an order did not deduct exactly two units.');
$variant=ProductVariation::load($variant->id());serviceAssert((int)$variant->get('field_stock_quantity')->value===Stock::level($variant),'Stock projection stale after placing order.');
$switcher=\Drupal::service('account_switcher');$switcher->switchTo(User::load($fixture['users']['a']['id']));
try{
  serviceAssert(Cases::orderAccess($order),'Order owner cannot create a case.');
  foreach(['return','complaint']as$kind){
    $submission=WebformSubmission::create(['webform_id'=>'tv_'.$kind,'uid'=>$fixture['users']['a']['id'],'entity_type'=>'commerce_order','entity_id'=>$order->id(),'data'=>['name'=>'TEST SERVICE A','email'=>'service-a-'.$token.'@example.invalid','message'=>'TEST SERVICE '.$token.' '.$kind,'selected_items'=>json_encode([$item->id()=>1]),'order_number'=>$order->getOrderNumber(),'reason'=>$kind==='return'?'withdrawal':'defect','requested_resolution'=>'repair']]);$submission->save();$fixture['submissions'][]=(int)$submission->id();
  }
  $rejected=FALSE;try{Cases::validateItems($order,[$item->id()=>2],'return');}catch(\InvalidArgumentException){$rejected=TRUE;}serviceAssert($rejected,'Cumulative return quantity exceeded purchased quantity.');
  $rejected=FALSE;try{Cases::validateItems($order,['999999'=>1],'return');}catch(\InvalidArgumentException){$rejected=TRUE;}serviceAssert($rejected,'Foreign order item accepted.');
}finally{$switcher->switchBack();}
$switcher->switchTo(User::load($fixture['users']['b']['id']));try{serviceAssert(!Cases::orderAccess($order),'Another customer can access private order cases.');}finally{$switcher->switchBack();}
$caseIds=\Drupal::database()->select('tv_service_case','c')->fields('c',['id'])->condition('order_id',$order->id())->execute()->fetchCol();serviceAssert(count($caseIds)===2,'Webform submissions did not create exactly two cases.');$fixture['cases']=array_map('intval',$caseIds);$fixture['order_id']=(int)$order->id();$fixture['item_id']=(int)$item->id();file_put_contents($path,json_encode($fixture,JSON_PRETTY_PRINT));
$input=['purchase_price'=>'100','sale_price'=>'200','shipping_charged'=>'10','shipping_cost'=>'15','packaging'=>'2','commission_fixed'=>'1','payment_fixed'=>'0','advertising'=>'3','other_costs'=>'4','return_reserve'=>'5','commission_rate'=>'10','payment_rate'=>'2','quantity'=>'1','commission_shipping'=>TRUE];
$result=ProfitCalculator::calculate($input);serviceAssert($result['profit']==='54.80','Profit arithmetic failed: '.$result['profit']);
$check=ProfitCalculator::calculate(array_replace($input,['sale_price'=>$result['break_even']]),FALSE);serviceAssert(\Drupal\commerce_price\Calculator::compare($check['profit'],'0')>=0,'Break-even price still loses money.');
$loss=ProfitCalculator::calculate(array_replace($input,['sale_price'=>'50']));serviceAssert(\Drupal\commerce_price\Calculator::compare($loss['profit'],'0')<0,'Loss not detected.');
$invalid=FALSE;try{ProfitCalculator::calculate(array_replace($input,['commission_rate'=>'99','payment_rate'=>'2']));}catch(\InvalidArgumentException){$invalid=TRUE;}serviceAssert($invalid,'Invalid total commission accepted.');
echo "PASS native order stock deduction, Webform case creation, owner isolation, item and cumulative quantity validation, decimal profit, loss detection and break-even calculation.\n";
