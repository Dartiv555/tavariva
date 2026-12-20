<?php
/** Isolated price list tests with real Commerce Price, not a Drupal kernel test. */
require ($argv[1] ?? __DIR__ . '/../../.verification/commerce') . '/modules/price/src/Calculator.php';
require ($argv[1] ?? __DIR__ . '/../../.verification/commerce') . '/modules/price/src/Price.php';
require __DIR__ . '/../../src/ImportTools.php';
require __DIR__ . '/../../src/PriceLists.php';
use Drupal\commerce_price\Price;
use Drupal\hs_stock_csv\PriceLists;

final class TestItem {
  public function __construct(public array $data) {}
  public function id() { return $this->data['id'] ?? NULL; }
  public function getPrice() { return $this->data['price'] ?? NULL; }
  public function setPrice($price) { $this->data['price'] = $price; }
  public function get($field) { return new class { public function validate() { return []; } }; }
  public function save() {
    $this->data['id'] ??= ++Drupal::$next;
    Drupal::$items[$this->id()] = clone $this;
  }
}
final class TestQuery {
  private array $conditions = [];
  public function accessCheck($check) { return $this; }
  public function condition($key, $value) { $this->conditions[$key] = $value; return $this; }
  public function execute() {
    $ids = [];
    foreach (Drupal::$items as $id => $item) {
      foreach ($this->conditions as $key => $value) {
        if ($item->data[$key] != $value) continue 2;
      }
      $ids[$id] = $id;
    }
    return $ids;
  }
}
final class Drupal {
  public static array $items = [];
  public static int $next = 0;
  public static bool $allowed = TRUE;
  public static function moduleHandler() { return new class { public function moduleExists($name) { return TRUE; } }; }
  public static function currentUser() { return new class { public function hasPermission($name) { return Drupal::$allowed; } }; }
  public static function entityTypeManager() {
    return new class {
      public function getStorage($type) {
        return new class($type) {
          public function __construct(private string $type) {}
          public function loadMultiple() { return [7 => new class { public function bundle() { return 'commerce_product_variation'; } }]; }
          public function resetCache() {}
          public function getQuery() { return new TestQuery(); }
          public function create($data) { return new TestItem($data); }
          public function load($id) {
            if ($this->type === 'commerce_currency') return new class { public function status() { return TRUE; } };
            return isset(Drupal::$items[$id]) ? clone Drupal::$items[$id] : NULL;
          }
        };
      }
    };
  }
}
$variation = new class {
  public function id() { return 5; }
  public function getSku() { return 'SKU-5'; }
  public function getPrice() { return new Price('10', 'PLN'); }
};
$checks = 0;
function verifyList($condition, $message) {
  global $checks;
  if (!$condition) throw new RuntimeException($message);
  $checks++;
}
function rejectsList(callable $operation, $message) {
  try { $operation(); } catch (RuntimeException $e) { verifyList(TRUE, $message); return; }
  throw new RuntimeException($message);
}
$plan = PriceLists::prepare($variation, [7 => ['number' => '12.345678', 'currency_code' => NULL]]);
verifyList($plan[7]['target']['currency_code'] === 'PLN' && $plan[7]['before'] === NULL, 'New price inherits variant currency');
verifyList(PriceLists::apply($variation, $plan) === 1, 'Creates missing tier');
verifyList(PriceLists::item($variation, 7)->getPrice()->getNumber() === '12.345678', 'Preserves decimal precision');
verifyList(PriceLists::apply($variation, $plan) === 0, 'Replay is idempotent');
$plan = PriceLists::prepare($variation, [7 => ['number' => '0', 'currency_code' => 'EUR']]);
verifyList(PriceLists::apply($variation, $plan) === 1 && PriceLists::item($variation, 7)->getPrice()->getCurrencyCode() === 'EUR', 'Sets zero and explicit currency');
$plan = PriceLists::prepare($variation, [7 => ['number' => '20', 'currency_code' => NULL]]);
$item = PriceLists::item($variation, 7);
$item->setPrice(new Price('21', 'EUR'));
$item->save();
rejectsList(fn() => PriceLists::apply($variation, $plan), 'Rejects stale price');
$other = new TestItem(['type' => 'commerce_product_variation', 'price_list_id' => 7, 'purchasable_entity' => 5, 'quantity' => 10, 'price' => new Price('5', 'EUR')]);
$other->save();
$plan = PriceLists::prepare($variation, [7 => ['number' => '22', 'currency_code' => NULL]]);
PriceLists::apply($variation, $plan);
verifyList(Drupal::$items[$other->id()]->getPrice()->getNumber() === '5', 'Leaves other quantity tiers untouched');
Drupal::$allowed = FALSE;
rejectsList(fn() => PriceLists::apply($variation, $plan), 'Rechecks write permissions');
Drupal::$allowed = TRUE;
rejectsList(fn() => PriceLists::prepare($variation, [99 => ['number' => '1']]), 'Rejects missing list');
$duplicate = clone PriceLists::item($variation, 7);
unset($duplicate->data['id']);
$duplicate->save();
rejectsList(fn() => PriceLists::item($variation, 7), 'Rejects ambiguous quantity tier');
echo "$checks price list checks passed\n";
