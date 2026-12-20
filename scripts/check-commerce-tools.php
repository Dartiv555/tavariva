<?php
use Drupal\tv_supplier_import\Entity\Source;
use Drupal\tv_inventory\Stock;
foreach(['tv_inventory','tv_content','tv_supplier_import','tv_service_forms','tv_profitability','tv_marketplace','tv_allegro','tv_erli','tv_amazon','webform','paragraphs','commerce_stock_local']as$id)if(!\Drupal::moduleHandler()->moduleExists($id))throw new RuntimeException('Missing extension: '.$id);
$hydro=Source::load('hydrostrefa');if(!$hydro||$hydro->options()['url']!=='https://hydrostrefa.com/wholesaler.csv'||$hydro->options()['auth']!=='bearer')throw new RuntimeException('Hydrostrefa profile mismatch.');
foreach(Source::loadMultiple()as$s)if(str_starts_with($s->id(),'test_supply_'))throw new RuntimeException('Test source remains.');
foreach(\Drupal\commerce_product\Entity\ProductVariation::loadMultiple()as$v)if($v->bundle()==='default'&&(int)$v->get('field_stock_quantity')->value!==Stock::level($v))throw new RuntimeException('Stock projection differs from native ledger.');
$pages=\Drupal::state()->get('tv_content.pages',[]);if(count($pages)!==6)throw new RuntimeException('Information pages missing.');foreach($pages as$id)if(!($node=\Drupal\node\Entity\Node::load($id))||$node->bundle()!=='tv_information'||!$node->isPublished())throw new RuntimeException('Information node not published.');
foreach(['tv_contact','tv_withdrawal','tv_return','tv_complaint']as$id)if(!\Drupal\webform\Entity\Webform::load($id))throw new RuntimeException('Missing Webform.');
if((\Drupal::service('extension.list.theme')->getExtensionInfo('tavariva_admin')['base theme']??'')!=='default_admin')throw new RuntimeException('Administrative theme does not use Default Admin.');
foreach(['tv_variant_filters','tv_faceted_products','tv_products']as$id){$i=\Drupal\search_api\Entity\Index::load($id);if($i&&$i->getTrackerInstance()->getRemainingItemsCount())throw new RuntimeException('Search index has pending records.');}
echo 'PASS commerce tools, Hydrostrefa profile, native stock projection, six information nodes, four Webforms, clean test sources and synchronized search indexes.',PHP_EOL;
