<?php

/** Repair media display and enable Webform's native Honeypot integration. */
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\MediaType;

if (!\Drupal::moduleHandler()->moduleExists('honeypot')) {
  throw new RuntimeException('Enable the Honeypot module before running this script.');
}
require __DIR__ . '/configure-image-styles.php';
// Commerce Product's optional configuration can be absent on a minimal install.
if (!\Drupal\commerce_order\Entity\OrderItemType::load('default')) {
  if (!\Drupal\commerce_order\Entity\OrderType::load('default')) {
    throw new RuntimeException('Default Commerce order type is missing. Configure it before the order item type.');
  }
  $productModule = \Drupal::service('extension.list.module')->getPath('commerce_product');
  $orderItemDefinition = \Drupal\Component\Serialization\Yaml::decode(file_get_contents($productModule . '/config/optional/commerce_order.commerce_order_item_type.default.yml'));
  \Drupal\commerce_order\Entity\OrderItemType::create($orderItemDefinition)->save();
  echo "Default Commerce order item type restored.\n";
}
if (\Drupal::moduleHandler()->moduleExists('tv_service_forms')) {
  foreach (['tv_contact', 'tv_withdrawal', 'tv_return', 'tv_complaint'] as $formId) {
    if (!\Drupal\webform\Entity\Webform::load($formId)) {
      \Drupal\tv_service_forms\FormsSetup::install();
      break;
    }
  }
}
$mediaType = MediaType::load('tv_image');
if (!$mediaType) {
  throw new RuntimeException('Product image media type is missing.');
}
$sourceField = $mediaType->getSource()->getConfiguration()['source_field'];
$display = \Drupal::service('entity_display.repository')->getViewDisplay('media', 'tv_image', 'default');
$component = $display->getComponent($sourceField) ?? ['type' => 'image', 'label' => 'hidden', 'weight' => 5];
$style = $component['settings']['image_style'] ?? '';
if (!$style || !ImageStyle::load($style)) {
  $component['settings']['image_style'] = 'tv_product_card';
  $component['settings']['image_loading']['attribute'] = 'lazy';
  $display->setComponent($sourceField, $component)->save();
}
\Drupal::configFactory()->getEditable('webform.settings')
  ->set('third_party_settings.honeypot.honeypot', TRUE)
  ->set('third_party_settings.honeypot.time_restriction', TRUE)
  ->save();
$honeypot = \Drupal::configFactory()->getEditable('honeypot.settings');
if ((int) $honeypot->get('time_limit') < 1) {
  $honeypot->set('time_limit', 5)->save();
}
echo 'Media image style: ' . $display->getComponent($sourceField)['settings']['image_style'] . PHP_EOL;
echo "Webform Honeypot protection enabled (hidden field and time restriction).\n";
