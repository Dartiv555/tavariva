<?php
// Temporary, isolated customers for account UI/access tests. No roles are changed.
$root = dirname(__DIR__);
$preview = \Drupal\Core\Site\Settings::get('tv_site.environment') === 'drupal12-preview';
$path = $root . '/.local/account-test-fixture' . ($preview ? '-12' : '') . '.json';
$manager = \Drupal::entityTypeManager();
if (getenv('TAVARIVA_ACCOUNT_TEST_CLEANUP') === '1') {
  if (!is_file($path)) { return; }
  $fixture = json_decode(file_get_contents($path), TRUE, 512, JSON_THROW_ON_ERROR);
  foreach ([$fixture['user_id'], $fixture['other_user_id']] as $uid) {
    $user = $manager->getStorage('user')->load($uid);
    if (!$user || !str_starts_with($user->getAccountName(), 'tv_account_test_')) { throw new \RuntimeException('Fixture ownership check failed.'); }
    foreach (['commerce_order', 'profile', 'commerce_payment_method'] as $type) {
      foreach ($manager->getStorage($type)->loadByProperties(['uid' => $uid]) as $entity) { $entity->delete(); }
    }
    $user->delete();
  }
  unlink($path);
  echo "Account test fixtures removed.\n";
  return;
}
if (is_file($path)) { throw new \RuntimeException('Remove previous account fixtures before creating new ones.'); }
$token = bin2hex(random_bytes(5));
$password = bin2hex(random_bytes(18));
$users = [];
foreach (['a', 'b'] as $suffix) {
  $user = \Drupal\user\Entity\User::create(['name' => 'tv_account_test_' . $token . '_' . $suffix, 'mail' => 'account-' . $token . '-' . $suffix . '@tavariva.local', 'pass' => $password, 'status' => 1, 'preferred_langcode' => 'pl', 'langcode' => 'pl', 'timezone' => 'Europe/Warsaw']);
  $user->save();
  $users[] = $user;
}
$fixture = ['user_id' => $users[0]->id(), 'other_user_id' => $users[1]->id(), 'username' => $users[0]->getAccountName(), 'password' => $password, 'email' => $users[0]->getEmail(), 'other_email' => $users[1]->getEmail()];
// Persist the cleanup record before creating dependent entities.
file_put_contents($path, json_encode($fixture, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
foreach ($users as $index => $user) {
  $item = \Drupal\commerce_order\Entity\OrderItem::create(['type' => 'default', 'purchased_entity' => 1, 'title' => 'Produkt testowy konta', 'quantity' => 1, 'unit_price' => ['number' => '499', 'currency_code' => 'PLN']]);
  $item->save();
  $order = \Drupal\commerce_order\Entity\Order::create(['type' => 'default', 'store_id' => 1, 'uid' => $user->id(), 'mail' => $user->getEmail(), 'order_items' => [$item], 'order_number' => 'ACCOUNT-' . $token . '-' . $index, 'state' => 'completed', 'placed' => time(), 'completed' => time(), 'cart' => FALSE]);
  $order->save();
  $fixture[$index ? 'other_order_id' : 'order_id'] = $order->id();
  $fixture[$index ? 'other_order_number' : 'order_number'] = $order->getOrderNumber();
  file_put_contents($path, json_encode($fixture, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
}
echo "Temporary account fixtures prepared (credentials stored locally, not printed).\n";
