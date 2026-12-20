<?php

/** Versioned initial service setup. Does not overwrite seller data/documents. */
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_shipping\Entity\ShippingMethod;

$factory = \Drupal::configFactory();
$settings = $factory->getEditable('klaro.settings');
$settings->set('dialog_mode', 'notice')->set('show_toggle_button', FALSE)->set('show_close_button', FALSE)
  ->set('library.accept_all', TRUE)->set('library.hide_decline_all', FALSE)->clear('library.default')
  ->set('library.cookie_expires_after_days', 180)->set('library.auto_focus', FALSE)->set('block_unknown', TRUE)
  ->set('auto_decorate_final_html', FALSE)->save();
$texts = $factory->getEditable('klaro.texts');
foreach ([
  'consentModal.title' => 'Twoja prywatność',
  'consentModal.description' => 'Wybierz usługi, na które pozwalasz. Niezbędne cookies obsługują koszyk, logowanie i zapis wyboru. Opcjonalne usługi są domyślnie wyłączone. Obecnie sklep nie używa narzędzi analitycznych ani reklamowych.',
  'consentModal.privacyPolicy.name' => 'politykę prywatności',
  'consentModal.privacyPolicy.text' => 'Sprawdź naszą {privacyPolicy}.',
  'consentModal.privacyPolicy.url' => 'internal:/informacje/polityka-prywatnosci',
  'consentNotice.title' => 'Twoja prywatność',
  'consentNotice.description' => 'Używamy niezbędnych cookies do działania sklepu i zapisania Twojego wyboru. Opcjonalne usługi wymagają zgody.',
  'consentNotice.learnMore' => 'Ustawienia', 'ok' => 'Zapisz wybór', 'save' => 'Zapisz wybór',
  'decline' => 'Odrzuć opcjonalne', 'close' => 'Zamknij', 'acceptAll' => 'Akceptuj wszystkie',
  'acceptSelected' => 'Zapisz wybrane', 'service.required.title' => '(niezbędne)',
  'service.required.description' => 'Wymagane do działania zamówionej usługi.',
  'service.disableAll.title' => 'Wszystkie opcjonalne usługi',
  'service.disableAll.description' => 'Możesz odrzucić wszystkie opcjonalne usługi.',
  'consentNotice.changeDescription' => 'Ustawienia usług zmieniły się. Sprawdź swój wybór.',
] as $key => $value) { $texts->set($key, $value); }
$texts->save();
foreach (['anonymous', 'authenticated'] as $id) { $role = \Drupal\user\Entity\Role::load($id); $role->grantPermission('use klaro')->save(); }
$apps = \Drupal::entityTypeManager()->getStorage('klaro_app')->loadMultiple();
foreach ($apps as $app) {
  if ($app->id() === 'cms') {
    $app->set('label', 'Niezbędne funkcje sklepu')->set('description', 'Sesja, koszyk, logowanie i zapamiętanie wyboru cookies.')->set('info_url', '')->set('privacy_policy_url', '')->set('cookies', [['regex' => '^(SESS|SSESS)', 'path' => '', 'domain' => ''], ['regex' => '^klaro$', 'path' => '/', 'domain' => '']])->save();
  }
}
if (!PaymentGateway::load('tavariva_przelewy24')) {
  PaymentGateway::create(['id' => 'tavariva_przelewy24', 'label' => 'Przelewy24 — do konfiguracji', 'weight' => 0, 'status' => FALSE, 'plugin' => 'tv_przelewy24', 'configuration' => ['display_label' => 'Przelewy24', 'mode' => 'test', 'merchant_id' => '', 'pos_id' => ''], 'conditions' => [], 'conditionOperator' => 'AND'])->save();
}
$gateway = PaymentGateway::load('tavariva_przelewy24');
if ($gateway->get('weight') === NULL) { $gateway->set('weight', 0)->save(); }
$stores = \Drupal::entityTypeManager()->getStorage('commerce_store')->loadMultiple();
foreach ([['InPost — Paczkomat (do konfiguracji)', 'InPost Paczkomat'], ['InPost — kurier (do konfiguracji)', 'InPost kurier'], ['DPD — kurier (do konfiguracji)', 'DPD kurier']] as [$name, $label]) {
  $existing = \Drupal::entityTypeManager()->getStorage('commerce_shipping_method')->loadByProperties(['name' => $name]);
  if (!$existing) {
    ShippingMethod::create(['name' => $name, 'status' => FALSE, 'stores' => array_keys($stores), 'plugin' => ['target_plugin_id' => 'flat_rate', 'target_plugin_configuration' => ['rate_label' => $label, 'rate_description' => 'Uzupełnij stawkę i aktywuj po konfiguracji usługi. Nadanie i etykiety nie są jeszcze podłączone do API.', 'rate_amount' => ['number' => '0.00', 'currency_code' => 'PLN'], 'services' => ['default']]], 'conditions' => [], 'condition_operator' => 'AND'])->save();
  }
}
$flow = \Drupal\commerce_checkout\Entity\CheckoutFlow::load('default');
if ($flow) {
  $configuration = $flow->getPlugin()->getConfiguration();
  $configuration['panes']['tv_terms'] = ['step' => 'review', 'weight' => 100];
  $flow->set('configuration', $configuration)->save();
}
echo "Klaro, customer service, disabled P24 gateway and carrier methods prepared.\n";
