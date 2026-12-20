<?php

/** Local integration test. External payment API is replaced with Guzzle MockHandler. */
use Drupal\commerce_payment\Entity\PaymentGateway;
use Drupal\commerce_payment\Entity\Payment;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\Core\Site\Settings;
use Drupal\tv_checkout\P24Protocol;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Symfony\Component\HttpFoundation\Request;

function tv_assert($value, string $message): void { if (!$value) { throw new RuntimeException($message); } echo "PASS $message\n"; }
tv_assert(P24Protocol::minor('499.00') === 49900, 'PLN converted exactly to grosz');
try { P24Protocol::minor('1.001'); throw new LogicException('Fractional grosz accepted'); } catch (InvalidArgumentException $e) { echo "PASS Fractional grosz rejected\n"; }
$configured = PaymentGateway::load('tavariva_przelewy24');
tv_assert($configured && !$configured->status(), 'Unconfigured P24 is disabled');
$container = \Drupal::getContainer();
$originalClient = \Drupal::httpClient();
$settings = Settings::getAll();
new Settings(array_replace($settings, ['tv_przelewy24' => ['tv_p24_automated_test' => ['api_key' => 'TEST-NOT-A-REAL-KEY', 'crc' => 'TEST-CRC']]]));
$gateway = $order = $item = $payment = NULL;
try {
  $gateway = PaymentGateway::create(['id' => 'tv_p24_automated_test', 'label' => 'Automated test', 'status' => FALSE, 'plugin' => 'tv_przelewy24', 'configuration' => ['mode' => 'test', 'merchant_id' => '12345', 'pos_id' => '12345']]);
  $gateway->save();
  $stores = \Drupal::entityTypeManager()->getStorage('commerce_store')->loadMultiple();
  $item = OrderItem::create(['type' => 'default', 'purchased_entity' => ProductVariation::load(2), 'quantity' => '1', 'unit_price' => ['number' => '10.00', 'currency_code' => 'PLN'], 'overridden_unit_price' => TRUE]);
  $item->save();
  $order = Order::create(['type' => 'default', 'store_id' => reset($stores)->id(), 'uid' => 0, 'mail' => 'test-p24@tavariva.local', 'order_items' => [$item], 'state' => 'draft']);
  $order->save();
  $payment = Payment::create(['payment_gateway' => $gateway->id(), 'order_id' => $order->id(), 'amount' => ['number' => '10.00', 'currency_code' => 'PLN'], 'state' => 'new']);
  $mock = new MockHandler([new Response(200, [], '{"data":{"token":"TEST-TOKEN"}}'), new Response(200, [], '{"data":{"status":"error"}}'), new Response(200, [], '{"data":{"status":"success"}}')]);
  $container->set('http_client', new Client(['handler' => HandlerStack::create($mock)]));
  $plugin = $gateway->getPlugin();
  $url = $plugin->register($payment, 'http://127.0.0.1:8080/checkout/test/return');
  tv_assert($url === 'https://sandbox.przelewy24.pl/trnRequest/TEST-TOKEN', 'Sandbox registration redirects to P24');
  $plugin->onReturn($order, Request::create('/return?payment_status=completed'));
  $payment = Payment::load($payment->id());
  tv_assert(!$payment->isCompleted(), 'Browser return cannot mark payment paid');
  $notification = ['merchantId' => 12345, 'posId' => 12345, 'sessionId' => $payment->getRemoteId(), 'amount' => 1000, 'originAmount' => 1000, 'currency' => 'PLN', 'orderId' => 987654, 'methodId' => 1, 'statement' => 'TEST'];
  $send = function(array $data) use ($plugin) { return $plugin->onNotify(Request::create('/notify', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($data))); };
  try { $send($notification + ['sign' => str_repeat('0', 96)]); throw new LogicException('Forged signature accepted'); } catch (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e) { echo "PASS Forged webhook rejected\n"; }
  $wrong = array_replace($notification, ['amount' => 1001, 'originAmount' => 1001]);
  $wrong['sign'] = P24Protocol::notification($wrong, 'TEST-CRC');
  try { $send($wrong); throw new LogicException('Wrong amount accepted'); } catch (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e) { echo "PASS Wrong amount rejected\n"; }
  $notification['sign'] = P24Protocol::notification($notification, 'TEST-CRC');
  try { $send($notification); throw new LogicException('Failed verification accepted'); } catch (\Drupal\commerce_payment\Exception\PaymentGatewayException $e) { echo "PASS Unsuccessful remote verification cannot complete payment\n"; }
  tv_assert(!Payment::load($payment->id())->isCompleted(), 'Failed verification leaves payment pending');
  tv_assert($send($notification)->getStatusCode() === 200, 'Signed webhook verified through mocked P24 API');
  \Drupal::entityTypeManager()->getStorage('commerce_payment')->resetCache([$payment->id()]);
  $payment = Payment::load($payment->id());
  tv_assert($payment->isCompleted(), 'Verified payment completed');
  tv_assert($send($notification)->getStatusCode() === 200 && count($mock) === 0, 'Webhook replay is idempotent and makes no extra API call');
}
finally {
  $container->set('http_client', $originalClient);
  new Settings($settings);
  if ($payment && !$payment->isNew()) { $payment->delete(); }
  if ($order && !$order->isNew()) { $order->delete(); }
  elseif ($item && !$item->isNew()) { $item->delete(); }
  if ($gateway && !$gateway->isNew()) { $gateway->delete(); }
}
