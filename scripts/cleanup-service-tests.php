<?php
$root=dirname(__DIR__);$path=$root.'/.local/service-test-fixture.json';if(!is_file($path))return;
$fixture=json_decode(file_get_contents($path),TRUE,64,JSON_THROW_ON_ERROR);$uids=array_column($fixture['users'],'id');
$db=\Drupal::database();$caseIds=$uids?$db->select('tv_service_case','c')->fields('c',['id'])->condition('uid',$uids,'IN')->execute()->fetchCol():[];
foreach($fixture['market_offer_ids']??[]as$id){$offer=$db->select('tv_market_offer','o')->fields('o')->condition('id',$id)->execute()->fetchObject();if(!$offer)continue;$v=\Drupal\commerce_product\Entity\ProductVariation::load($offer->variation_id);if(!$v||!str_starts_with($v->getSku(),'test_supply_'))throw new RuntimeException('Fixture offer ownership check failed.');$db->delete('tv_profit_scenario')->condition('variation_id',$v->id())->execute();$db->delete('tv_market_offer')->condition('id',$id)->execute();}
$anonymous=$db->select('webform_submission_data','d')->fields('d',['sid'])->condition('name','message')->condition('value','%'.$db->escapeLike('TEST SERVICE UI '.$fixture['token']).'%','LIKE')->execute()->fetchCol();
foreach(\Drupal\webform\Entity\WebformSubmission::loadMultiple($anonymous)as$submission){if(!in_array($submission->getWebform()->id(),['tv_contact','tv_withdrawal'],TRUE)||!str_contains($submission->getData()['message']??'','TEST SERVICE UI '.$fixture['token']))continue;$id=$db->select('tv_service_case','c')->fields('c',['id'])->condition('sid',$submission->id())->execute()->fetchField();if($id)$caseIds[]=$id;$submission->delete();}
if($uids){
  $sids=\Drupal::entityTypeManager()->getStorage('webform_submission')->getQuery()->accessCheck(FALSE)->condition('uid',$uids,'IN')->execute();
  foreach(\Drupal\webform\Entity\WebformSubmission::loadMultiple($sids)as$submission){if(!str_contains($submission->getData()['message']??'','TEST SERVICE'))throw new RuntimeException('Fixture submission ownership check failed.');$submission->delete();}
}
foreach($fixture['orders']as$id)if($order=\Drupal\commerce_order\Entity\Order::load($id)){if($order->getData('tv_test_fixture')!==$fixture['token'])throw new RuntimeException('Fixture order ownership check failed.');$order->delete();}
foreach($uids as$id)if($user=\Drupal\user\Entity\User::load($id)){if(!str_starts_with($user->getAccountName(),'TEST SERVICE '))throw new RuntimeException('Fixture user ownership check failed.');$user->delete();}
if($caseIds)foreach($db->select('queue','q')->fields('q')->condition('name','tv_service_mail')->execute()as$row){$data=unserialize($row->data,['allowed_classes'=>FALSE]);if(in_array((string)($data['id']??''),array_map('strval',$caseIds),TRUE))\Drupal::queue('tv_service_mail')->deleteItem($row);}
unlink($path);echo "Service fixture accounts, cases and order removed.\n";
