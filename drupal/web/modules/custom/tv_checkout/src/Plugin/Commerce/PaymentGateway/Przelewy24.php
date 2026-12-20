<?php

namespace Drupal\tv_checkout\Plugin\Commerce\PaymentGateway;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\commerce_payment\Attribute\CommercePaymentGateway;
use Drupal\commerce_payment\Exception\PaymentGatewayException;
use Drupal\commerce_payment\Plugin\Commerce\PaymentGateway\OffsitePaymentGatewayBase;
use Drupal\tv_checkout\P24Protocol;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

#[CommercePaymentGateway(id: 'tv_przelewy24', label: new TranslatableMarkup('Przelewy24 (Tavariva REST)'), display_label: new TranslatableMarkup('Przelewy24'), forms: ['offsite-payment' => 'Drupal\tv_checkout\PluginForm\P24OffsiteForm'], requires_billing_information: FALSE)]
final class Przelewy24 extends OffsitePaymentGatewayBase {
  public function defaultConfiguration() { return ['merchant_id' => '', 'pos_id' => ''] + parent::defaultConfiguration(); }
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    foreach (['merchant_id' => 'Merchant ID', 'pos_id' => 'POS ID'] as $key => $label) { $form[$key] = ['#type' => 'number', '#title' => $label, '#min' => 1, '#required' => TRUE, '#default_value' => $this->configuration[$key]]; }
    $form['keys'] = ['#markup' => '<p>Klucz API i CRC ustaw poza eksportem konfiguracji w settings.php (tv_przelewy24, identyfikator bramki). Przed uruchomieniem wykonaj test sandbox i zapewnij publiczny adres HTTPS dla powiadomień. Lokalnie bramka pozostaje wyłączona.</p>'];
    return $form;
  }
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $values = $form_state->getValue($form['#parents']);
    foreach (['merchant_id', 'pos_id'] as $key) { $this->configuration[$key] = (string) $values[$key]; }
  }
  public function credentials(): array {
    $keys = Settings::get('tv_przelewy24', [])[$this->parentEntity->id()] ?? [];
    if (empty($keys['api_key']) || empty($keys['crc']) || (int) $this->configuration['merchant_id'] < 1 || (int) $this->configuration['pos_id'] < 1) { throw new PaymentGatewayException('Przelewy24 API credentials are not configured.'); }
    return $keys;
  }
  public function baseUrl(): string { return $this->getMode() === 'test' ? 'https://sandbox.przelewy24.pl' : 'https://secure.przelewy24.pl'; }
  public function api(string $operation, array $data, string $method = 'POST'): array {
    $keys = $this->credentials();
    try {
      $response = \Drupal::httpClient()->request($method, $this->baseUrl() . '/api/v1/' . $operation, ['auth' => [$this->configuration['pos_id'], $keys['api_key']], 'json' => $data, 'timeout' => 20, 'connect_timeout' => 5]);
      return json_decode((string) $response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR);
    }
    catch (\Throwable $e) { throw new PaymentGatewayException('Przelewy24 request failed. Retry or contact customer service.'); }
  }
  public function register(\Drupal\commerce_payment\Entity\PaymentInterface $payment, string $returnUrl): string {
    $keys = $this->credentials();
    $order = $payment->getOrder();
    if ($payment->getAmount()->getCurrencyCode() !== 'PLN') { throw new PaymentGatewayException('Only PLN is configured.'); }
    if ($this->getMode() !== 'test' && (!str_starts_with($returnUrl, 'https://tavariva.pl/') || !\Drupal::config('tv_support.settings')->get('documents_approved'))) { throw new PaymentGatewayException('Live payments require the production HTTPS origin and approved store documents.'); }
    $session = \Drupal::service('uuid')->generate();
    $payment->setRemoteId($session)->setRemoteState('registered_pending')->save();
    $data = ['merchantId' => (int) $this->configuration['merchant_id'], 'posId' => (int) $this->configuration['pos_id'], 'sessionId' => $session, 'amount' => P24Protocol::minor($payment->getAmount()->getNumber()), 'currency' => 'PLN', 'description' => 'Tavariva — zamówienie ' . $order->id(), 'email' => $order->getEmail(), 'country' => 'PL', 'language' => 'pl', 'urlReturn' => $returnUrl, 'urlStatus' => $this->getNotifyUrl()->toString(), 'encoding' => 'UTF-8'];
    $data['sign'] = P24Protocol::sign(['sessionId' => $session, 'merchantId' => $data['merchantId'], 'amount' => $data['amount'], 'currency' => 'PLN', 'crc' => $keys['crc']]);
    $result = $this->api('transaction/register', $data);
    $token = $result['data']['token'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-zA-Z0-9_-]+$/D', $token)) { throw new PaymentGatewayException('Invalid transaction token from Przelewy24.'); }
    return $this->baseUrl() . '/trnRequest/' . rawurlencode($token);
  }
  public function onNotify(Request $request) {
    if ($request->getMethod() !== 'POST' || strlen($request->getContent()) > 16384) { throw new BadRequestHttpException(); }
    try {
      $data = json_decode($request->getContent(), TRUE, 32, JSON_THROW_ON_ERROR);
      if (!is_array($data)) { throw new \InvalidArgumentException(); }
      $sign = P24Protocol::notification($data, $this->credentials()['crc']);
    }
    catch (\InvalidArgumentException|\JsonException $e) { throw new BadRequestHttpException('Invalid notification.'); }
    if (!is_string($data['sign'] ?? NULL) || !hash_equals($sign, $data['sign']) || $data['merchantId'] !== (int) $this->configuration['merchant_id'] || $data['posId'] !== (int) $this->configuration['pos_id']) { throw new AccessDeniedHttpException('Invalid notification signature.'); }
    $lock = \Drupal::lock();
    $lockName = 'tv_przelewy24:' . hash('sha256', $data['sessionId']);
    if (!$lock->acquire($lockName, 60)) { return new JsonResponse(['retry' => TRUE], 503); }
    try {
      $storage = $this->entityTypeManager->getStorage('commerce_payment');
      $payments = $storage->loadByProperties(['remote_id' => $data['sessionId'], 'payment_gateway' => $this->parentEntity->id()]);
      $payment = reset($payments);
      if (!$payment || $payment->getAmount()->getCurrencyCode() !== $data['currency'] || P24Protocol::minor($payment->getAmount()->getNumber()) !== $data['amount'] || $data['originAmount'] !== $data['amount']) { throw new AccessDeniedHttpException('Payment mismatch.'); }
      if ($payment->isCompleted()) {
        if ($payment->getRemoteState() !== 'verified:' . $data['orderId']) { throw new AccessDeniedHttpException('Remote order mismatch.'); }
        return new JsonResponse(['ok' => TRUE]);
      }
      $verify = ['merchantId' => $data['merchantId'], 'posId' => $data['posId'], 'sessionId' => $data['sessionId'], 'amount' => $data['amount'], 'currency' => $data['currency'], 'orderId' => $data['orderId']];
      $verify['sign'] = P24Protocol::sign(['sessionId' => $data['sessionId'], 'orderId' => $data['orderId'], 'amount' => $data['amount'], 'currency' => $data['currency'], 'crc' => $this->credentials()['crc']]);
      $result = $this->api('transaction/verify', $verify, 'PUT');
      if (($result['data']['status'] ?? '') !== 'success') { throw new PaymentGatewayException('Przelewy24 verification failed.'); }
      $payment->setRemoteState('verified:' . $data['orderId'])->setState('completed')->save();
      return new JsonResponse(['ok' => TRUE]);
    }
    finally { $lock->release($lockName); }
  }
  // The return URL deliberately does not create or complete a payment.
}
