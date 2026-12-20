<?php

/** Isolated customer-feed tests; real Commerce Price/Context, Drupal doubles. */
namespace Drupal\Core\Session { interface AccountInterface {} }
namespace Drupal\commerce_store\Entity { interface StoreInterface {} }
namespace Drupal\Core\Controller { class ControllerBase {} }
namespace Drupal\Core\Form {
  interface FormStateInterface {}
  class FormBase {
    protected function messenger() { return new class {
      public function addError($message) { \Drupal::$formErrors[] = $message; }
      public function addStatus($message) {}
    }; }
  }
}
namespace Drupal\Core {
  class Url {
    public function __construct(public string $path) {}
    public static function fromRoute($route, ...$args) { return new self(match ($route) { 'hs_stock_csv.customer_csv' => '/wholesaler.csv', 'hs_stock_csv.customer_download' => '/wholesaler/pobierz-csv', 'hs_stock_csv.customer_api_key' => '/wholesaler/klucz-api', default => '/wholesaler' }); }
    public function toString() { return $this->path; }
  }
}
namespace Symfony\Component\HttpKernel\Exception {
  class AccessDeniedHttpException extends \RuntimeException {}
}
namespace Symfony\Component\HttpFoundation {
  class Bag {
    public function __construct(public array $values = []) {}
    public function get($name, $default = NULL) { return $this->values[$name] ?? $default; }
    public function has($name) { return array_key_exists($name, $this->values); }
  }
  class Request {
    public Bag $headers;
    public Bag $query;
    public function __construct(array $headers = [], public bool $secure = TRUE) {
      $this->headers = new Bag($headers);
      $this->query = new Bag();
    }
    public function isSecure() { return $this->secure; }
  }
  class Response {
    public function __construct(public string $body = '', public int $status = 200, public array $headers = []) {}
  }
  class StreamedResponse extends Response {
    public function __construct(private $callback, int $status = 200, array $headers = []) { parent::__construct('', $status, $headers); }
    public function sendContent() { ($this->callback)(); }
  }
}
namespace {
  $commerce = $argv[1] ?? __DIR__ . '/../../.verification/commerce';
  require $commerce . '/modules/price/src/Calculator.php';
  require $commerce . '/modules/price/src/Price.php';
  require $commerce . '/src/Context.php';
  require __DIR__ . '/../../src/CsvReader.php';
  require __DIR__ . '/../../src/CustomerApiKeys.php';
  require __DIR__ . '/../../src/CustomerPrices.php';
  require __DIR__ . '/../../src/CustomerUi.php';
  require __DIR__ . '/../../src/VariantImage.php';
  require __DIR__ . '/../../src/Form/CustomerApiKeyForm.php';
  require __DIR__ . '/../../src/Controller/CustomerPricesController.php';

  use Drupal\commerce_price\Price;
  use Drupal\hs_stock_csv\CustomerApiKeys;
  use Drupal\hs_stock_csv\CustomerPrices;
  use Drupal\hs_stock_csv\Controller\CustomerPricesController;
  use Symfony\Component\HttpFoundation\Request;

  set_error_handler(static function ($level, $message, $file, $line) { throw new \ErrorException($message, 0, $level, $file, $line); });

  final class FeedAccount implements \Drupal\Core\Session\AccountInterface {
    public bool $active = TRUE;
    public bool $allowed = TRUE;
    public function __construct(public int $uid, public array $roles) {}
    public function id() { return $this->uid; }
    public function getRoles() { return $this->roles; }
    public function isActive() { return $this->active; }
    public function hasPermission($permission) { return $this->allowed; }
  }
  final class FeedStore implements \Drupal\commerce_store\Entity\StoreInterface {
    public function id() { return 1; }
  }
  final class FeedList {
    public bool $active = TRUE;
    public function __construct(public int $key, public array $roles, public array $customers = [], public int $weight = 0) {}
    public function id() { return $this->key; }
    public function isEnabled() { return $this->active; }
    public function getCustomerRoles() { return $this->roles; }
    public function getCustomers() { return $this->customers; }
    public function getWeight() { return $this->weight; }
  }
  final class FeedItem {
    public bool $active = TRUE;
    public string $quantity = '1';
    public function __construct(public FeedList $list, public Price $price) {}
    public function getPriceList() { return $this->list; }
    public function id() { return spl_object_id($this); }
    public function getPrice() { return $this->price; }
    public function isEnabled() { return $this->active; }
    public function getQuantity() { return $this->quantity; }
  }
  final class FeedProduct {
    public bool $published = TRUE;
    public bool $visible = TRUE;
    public array $stores = [1];
    public function isPublished() { return $this->published; }
    public function access($operation, $account) { return $this->visible; }
    public function getStoreIds() { return $this->stores; }
    public array $definitions = [];
    public array $fields = [];
    public function getFieldDefinitions() { return $this->definitions; }
    public function get($name) { return $this->fields[$name]; }
  }
  final class FeedVariation {
    public FeedProduct $product;
    public bool $published = TRUE;
    public bool $visible = TRUE;
    public function __construct(public int $key, public string $sku) { $this->product = new FeedProduct(); }
    public function id() { return $this->key; }
    public function getSku() { return $this->sku; }
    public function getTitle() { return 'Produkt ' . $this->sku; }
    public function getProduct() { return $this->product; }
    public function getPrice() { return new Price('129.990000', 'PLN'); }
    public function isPublished() { return $this->published; }
    public function access($operation, $account) { return $this->visible; }
    public array $definitions = [];
    public array $fields = [];
    public function getFieldDefinitions() { return $this->definitions; }
    public function get($name) { return $this->fields[$name]; }
  }
  final class FeedImageDefinition {
    public function __construct(private string $type, private string $target = '') {}
    public function getType() { return $this->type; }
    public function getSetting($name) { return $this->target; }
  }
  final class FeedImageField implements \IteratorAggregate {
    public bool $visible = TRUE;
    public function __construct(public array $items) {}
    public function access($op, $account) { return $this->visible; }
    public function getIterator(): \Traversable { return new \ArrayIterator($this->items); }
    public function referencedEntities() { return $this->items; }
  }
  function imageItem(string $uri): object {
    return (object) ['entity' => new class($uri) {
      public function __construct(private string $uri) {}
      public function getFileUri() { return $this->uri; }
    }];
  }
  final class Drupal {
    public static array $kv = [];
    public static array $accounts = [];
    public static array $items = [];
    public static array $variations = [];
    public static int $uid = 0;
    public static array $rendered = [];
    public static array $formErrors = [];
    public static function request() { return new Request(); }
    public static function routeMatch() { return new \stdClass(); }
    public static array $config = ['enabled' => TRUE, 'gross_confirmed' => TRUE, 'store_id' => '1'];
    public static function config($name) { return new class { public function get($key) { return Drupal::$config[$key] ?? NULL; } }; }
    public static function moduleHandler() { return new class { public function moduleExists($name) { return TRUE; } }; }
    public static function currentUser() { return self::$accounts[self::$uid] ?? new FeedAccount(0, []); }
    public static function keyValue($collection) {
      return new class($collection) {
        public function __construct(private string $collection) {}
        public function get($key) { return Drupal::$kv[$this->collection][$key] ?? NULL; }
        public function set($key, $value) { Drupal::$kv[$this->collection][$key] = $value; }
        public function delete($key) { unset(Drupal::$kv[$this->collection][$key]); }
      };
    }
    public static function lock() { return new class {
      public function acquire(...$args) { return TRUE; }
      public function release(...$args) {}
    }; }
    public static function database() { return new class {
      public function startTransaction() { return new class {
        private array $snapshot;
        public function __construct() { $this->snapshot = Drupal::$kv; }
        public function rollBack() { Drupal::$kv = $this->snapshot; }
      }; }
    }; }
    public static function entityTypeManager() { return new class {
      public function getStorage($type) { return new class($type) {
        public function __construct(private string $type) {}
        public function load($id) {
          return match ($this->type) {
            'user' => Drupal::$accounts[$id] ?? NULL,
            'commerce_store' => (int) $id === 1 ? new FeedStore() : NULL,
            default => Drupal::$variations[$id] ?? NULL,
          };
        }
        public function loadMultiple($ids) { return array_intersect_key(Drupal::$variations, array_flip($ids)); }
        public function resetCache($ids) {}
        public function getQuery() { return new class {
          public function accessCheck(...$args) { return $this; }
          public function condition(...$args) { return $this; }
          public function sort(...$args) { return $this; }
          public function range(...$args) { return $this; }
          public function pager(...$args) { return $this; }
          public function execute() { return array_keys(Drupal::$variations); }
        }; }
      }; }
    }; }
    public static function service($name) {
      if ($name === 'main_content_renderer.html') {
        return new class {
          public function renderResponse($build, $request, $route) {
            Drupal::$rendered = $build;
            return (object) ['headers' => new class {
              public array $values = [];
              public function set($name, $value) { $this->values[$name] = $value; }
            }];
          }
        };
      }
      if ($name === 'commerce_price.currency_formatter') {
        return new class { public function format($number, $currency) { return number_format((float) $number, 2, ',', ' ') . ' ' . $currency; } };
      }
      if ($name === 'file_url_generator') {
        return new class { public function generateAbsoluteString($uri) { return 'https://shop.example/sites/default/files/' . substr($uri, 9); } };
      }
      if ($name === 'commerce_pricelist.repository') {
        return new class {
          public function loadItems($variation, $context) {
            if ($context->getStore()->id() !== 1) { throw new \RuntimeException('Wrong store'); }
            return Drupal::$items[$variation->id()] ?? [];
          }
        };
      }
      return new class {
        public function getService($variation) { return new class { public function getId() { return 'always_in_stock'; } }; }
      };
    }
    public static function logger($name) { return new class { public function error(...$args) {} }; }
  }

  $checks = 0;
  function verify(bool $condition, string $message): void {
    global $checks;
    if (!$condition) { throw new \RuntimeException($message); }
    $checks++;
  }
  function content($response): string {
    if ($response instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
      ob_start(); $response->sendContent(); return ob_get_clean();
    }
    return $response->body;
  }

  $a = new FeedAccount(7, ['installers']);
  $b = new FeedAccount(8, ['wholesale']);
  Drupal::$accounts = [7 => $a, 8 => $b];
  $key = CustomerApiKeys::rotate($a);
  verify(strlen($key) === 64 && CustomerApiKeys::authenticate($key) === $a, 'Generated key must resolve its owner');
  verify(!str_contains(serialize(Drupal::$kv), $key), 'Raw key must never be persisted');
  verify(CustomerApiKeys::authenticate('invalid') === NULL, 'Malformed key must fail');
  verify(CustomerApiKeys::authenticate(str_repeat('a', 64)) === NULL, 'Unknown key must fail');
  $new = CustomerApiKeys::rotate($a);
  verify(CustomerApiKeys::authenticate($key) === NULL && CustomerApiKeys::authenticate($new) === $a, 'Rotation must revoke old key');
  $a->active = FALSE;
  verify(CustomerApiKeys::authenticate($new) === NULL, 'Blocked account must lose API access');
  $a->active = TRUE; $a->allowed = FALSE;
  verify(CustomerApiKeys::authenticate($new) === NULL, 'Revoked permission must remove API access');
  $a->allowed = TRUE;
  CustomerApiKeys::revoke(7);
  verify(CustomerApiKeys::authenticate($new) === NULL, 'Revoked key must fail immediately');
  $keyA = CustomerApiKeys::rotate($a);
  $keyB = CustomerApiKeys::rotate($b);

  $variation = new FeedVariation(1, 'SKU-001');
  Drupal::$variations = [1 => $variation];
  $listA = new FeedList(3, ['installers']);
  $listB = new FeedList(4, ['wholesale']);
  $listPublic = new FeedList(5, [], [], -10);
  $itemA = new FeedItem($listA, new Price('80.12', 'PLN'));
  $itemB = new FeedItem($listB, new Price('60.34', 'PLN'));
  $public = new FeedItem($listPublic, new Price('1.00', 'PLN'));
  Drupal::$items = [1 => [$public, $itemA, $itemB]];
  $store = new FeedStore();
  verify(CustomerPrices::purchasePrice($variation, $a, $store)->getNumber() === '80.12', 'Customer A must receive only group A price');
  verify(CustomerPrices::purchasePrice($variation, $b, $store)->getNumber() === '60.34', 'Customer B must receive only group B price');
  $a->roles = ['unrelated'];
  verify(CustomerPrices::purchasePrice($variation, $a, $store) === NULL, 'Unmatched group must not fall back to public or other group');
  $a->roles = ['installers'];
  $listA->customers = [$b];
  verify(CustomerPrices::purchasePrice($variation, $a, $store) === NULL, 'Customer restriction must be honored together with role');
  $listA->customers = [];
  $listA->active = FALSE;
  verify(CustomerPrices::purchasePrice($variation, $a, $store) === NULL, 'Disabled price list must not be shared');
  $listA->active = TRUE; $itemA->active = FALSE;
  verify(CustomerPrices::purchasePrice($variation, $a, $store) === NULL, 'Disabled item must not be shared');
  $itemA->active = TRUE; $itemA->quantity = '10';
  verify(CustomerPrices::purchasePrice($variation, $a, $store) === NULL, 'Other quantity tiers must not be shared as tier one');
  $itemA->quantity = '1';
  Drupal::$items[1][] = new FeedItem($listA, new Price('88', 'EUR'));
  $rejected = FALSE;
  try { CustomerPrices::purchasePrice($variation, $a, $store); }
  catch (\RuntimeException $e) { $rejected = TRUE; }
  verify($rejected, 'Ambiguous tier prices must fail closed');
  array_pop(Drupal::$items[1]);
  $row = CustomerPrices::row($variation, $a, $store);
  verify($row === ['SKU-001', 'Produkt SKU-001', '80.12', 'PLN', '129.990000', 'PLN', '', ''], 'Purchase and sale prices must retain exact gross values and currencies');
  $variation->product->stores = [2];
  verify(CustomerPrices::row($variation, $a, $store) === NULL, 'Other store products must not be exported');
  $variation->product->stores = [1]; $variation->product->published = FALSE;
  verify(CustomerPrices::row($variation, $a, $store) === NULL, 'Unpublished product must not be shared');
  $variation->product->published = TRUE; $variation->visible = FALSE;
  verify(CustomerPrices::row($variation, $a, $store) === NULL, 'Entity view access must be checked for API owner');
  $variation->visible = TRUE;

  $controller = new CustomerPricesController();
  $request = new Request();
  verify($controller->csv($request)->status === 401, 'Anonymous request without key must be denied');
  verify($controller->download(new Request())->status === 401, 'Browser download must require a customer session');
  verify($controller->download(new Request(['Authorization' => 'Bearer ' . $keyB]))->status === 401, 'Bearer credentials must not authenticate the browser-only download');
  verify($controller->csv(new Request(['Authorization' => 'Basic ZmFrZTpmYWtl']))->status === 401, 'Server Basic header must never grant anonymous access');
  $request->query->values['api_key'] = $keyA;
  verify($controller->csv($request)->status === 401, 'Keys must not be accepted in a URL');
  Drupal::$uid = 7;
  $response = $controller->csv(new Request(['Authorization' => 'Bearer invalid']));
  verify($response->status === 401, 'Invalid key must not fall back to logged-in session');
  $response = $controller->csv(new Request());
  $csv = content($response);
  verify($response->status === 200 && str_contains($csv, '80.12') && !str_contains($csv, '60.34'), 'Browser download must contain only own group prices');
  foreach (['', '   ', 'Basic ZmFrZTpmYWtl'] as $authorization) {
    $result = $controller->csv(new Request(['Authorization' => $authorization]));
    $data = content($result);
    verify($result->status === 200 && str_contains($data, '80.12') && !str_contains($data, '60.34'), 'Empty or Basic headers must use the authorized cookie account, not fail as an API key');
  }
  foreach (['Bearer invalid', 'Bearer ' . $keyB] as $authorization) {
    $result = $controller->download(new Request(['Authorization' => $authorization]));
    $data = content($result);
    verify($result->status === 200 && str_contains($data, '80.12') && !str_contains($data, '60.34') && str_contains($result->headers['Cache-Control'], 'no-store'), 'Browser-only route must use the current session even when an unrelated Authorization header exists');
  }
  verify($controller->download(new Request([], FALSE))->status === 403, 'Browser CSV must require HTTPS');
  $a->allowed = FALSE;
  verify($controller->download(new Request())->status === 401, 'Browser route must reject a session without the customer feed permission');
  $a->allowed = TRUE;
  $spoof = new Request();
  $spoof->query->values = ['uid' => '8', 'price_list_id' => '4', 'group' => 'wholesale', 'store_id' => '2'];
  $spoofed = content($controller->csv($spoof));
  verify(str_contains($spoofed, '80.12') && !str_contains($spoofed, '60.34'), 'Query parameters must never select another account, group, list or store');
  $page = $controller->page(new Request());
  verify($page['catalog']['scroll']['table']['#rows'][0][2]['data'] === '80,12 PLN' && $page['#cache']['max-age'] === 0, 'Logged-in page must show own formatted price and disable render caching');
  verify($page['header']['actions']['download']['#title'] === 'Pobierz CSV' && in_array('hs_stock_csv/customer', $page['#attached']['library'], TRUE), 'Customer page must attach scoped UI styles and a real CSV button');
  verify($page['header']['actions']['download']['#url']->toString() === '/wholesaler/pobierz-csv', 'Download button must point to the session-only route, not the Bearer API route');
  $keyForm = new \Drupal\hs_stock_csv\Form\CustomerApiKeyForm();
  $keyFormState = new class implements \Drupal\Core\Form\FormStateInterface {};
  $keyBuild = $keyForm->buildForm([], $keyFormState);
  verify($keyBuild['key']['actions']['generate']['#theme'] === 'hs_stock_csv_customer_submit' && $keyBuild['key']['actions']['revoke']['#theme'] === 'hs_stock_csv_customer_submit', 'API submit buttons must bypass the theme search-only input template');
  verify($keyBuild['key']['connection']['copy']['#attributes']['type'] === 'button', 'Copy button must not submit or rotate keys');
  verify(!str_contains(serialize($keyBuild), $keyA), 'Key settings page must never redisplay the raw existing key');
  Drupal::$uid = 0;
  $response = $controller->csv(new Request(['Authorization' => 'Bearer ' . $keyB]));
  $csv = content($response);
  verify($response->status === 200 && str_contains($csv, '60.34') && !str_contains($csv, '80.12'), 'API must use token owner, not anonymous current user');
  verify(str_contains($csv, 'cena_zakupu_brutto') && str_contains($csv, 'cena_sprzedazy_brutto'), 'CSV must label both gross prices explicitly');
  verify(str_contains($response->headers['Cache-Control'], 'no-store') && $response->headers['Vary'] === 'Cookie, Authorization', 'Private CSV must prohibit storage and shared caching');
  verify($controller->csv(new Request(['Authorization' => 'Bearer ' . $keyA], FALSE))->status === 403, 'Unencrypted API requests must be refused');
  Drupal::$config['enabled'] = FALSE;
  verify($controller->csv(new Request(['Authorization' => 'Bearer ' . $keyA]))->status === 403, 'Disabled export must block previously issued keys');
  Drupal::$config['enabled'] = TRUE; Drupal::$config['gross_confirmed'] = FALSE;
  verify($controller->csv(new Request(['Authorization' => 'Bearer ' . $keyA]))->status === 403, 'Gross price setup must be explicitly confirmed');
  Drupal::$config['gross_confirmed'] = TRUE;
  $a->roles = ['other'];
  $response = $controller->csv(new Request(['Authorization' => 'Bearer ' . $keyA]));
  verify($response->status === 200 && !str_contains(content($response), 'SKU-001'), 'Removing customer group must immediately remove its prices from old keys');
  $a->roles = ['installers'];
  $variation->definitions = ['image' => new FeedImageDefinition('image')];
  $variation->fields['image'] = new FeedImageField([imageItem('public://variant.jpg')]);
  $imageRow = CustomerPrices::row($variation, $a, $store);
  verify($imageRow[7] === 'https://shop.example/sites/default/files/variant.jpg' && CustomerPrices::columns()[7] === 'image_url', 'CSV must append an absolute variant image URL');
  $variation->fields['image']->visible = FALSE;
  verify(\Drupal\hs_stock_csv\VariantImage::url($variation, $a) === '', 'Hidden image fields must not be exported');
  $variation->fields['image']->visible = TRUE;
  $variation->fields['image']->items = [imageItem('private://customer-only.jpg')];
  verify(\Drupal\hs_stock_csv\VariantImage::url($variation, $a) === '', 'Private file paths must not be exported');
  $media = new FeedProduct();
  $media->definitions = ['image' => new FeedImageDefinition('image')];
  $media->fields['image'] = new FeedImageField([imageItem('public://media-variant.jpg')]);
  $variation->definitions['media'] = new FeedImageDefinition('entity_reference', 'media');
  $variation->fields['media'] = new FeedImageField([$media]);
  verify(\Drupal\hs_stock_csv\VariantImage::url($variation, $a) === 'https://shop.example/sites/default/files/media-variant.jpg', 'Variant media images must be resolved');
  $media->visible = FALSE;
  $variation->product->definitions = ['image' => new FeedImageDefinition('image')];
  $variation->product->fields['image'] = new FeedImageField([imageItem('public://product.jpg')]);
  verify(\Drupal\hs_stock_csv\VariantImage::url($variation, $a) === 'https://shop.example/sites/default/files/product.jpg', 'Missing accessible variant image must fall back to the product');
  $csv = content($controller->csv(new Request(['Authorization' => 'Bearer ' . $keyA])));
  verify(str_contains($csv, 'image_url') && str_contains($csv, 'https://shop.example/sites/default/files/product.jpg') && !str_contains($csv, 'private://'), 'Downloaded CSV must contain only the chosen public image URL');

  Drupal::$uid = 7;
  $submission = new class implements \Drupal\Core\Form\FormStateInterface {
    public $response = NULL;
    public string $redirect = '';
    public function setResponse($response) { $this->response = $response; }
    public function setRebuild() {}
    public function setRedirect($route) { $this->redirect = $route; }
  };
  $keyForm->submitForm($keyBuild, $submission);
  verify($submission->response !== NULL && Drupal::$formErrors === [], 'Generating a key must return the themed response without form errors');
  $freshKey = Drupal::$rendered['secret']['value']['#value'];
  verify(CustomerApiKeys::authenticate($freshKey) === $a && CustomerApiKeys::authenticate($keyA) === NULL, 'Themed key display must rotate the real key');
  verify(Drupal::$rendered['#cache']['max-age'] === 0 && $submission->response->headers->values['Cache-Control'] === 'private, no-store, max-age=0' && !str_contains(serialize(Drupal::$kv), $freshKey), 'Themed one-time display must preserve no-store headers and hashed-only storage');
  $keyForm->revoke($keyBuild, $submission);
  verify(CustomerApiKeys::authenticate($freshKey) === NULL && $submission->redirect === 'hs_stock_csv.customer_api_key', 'Styled revoke button must still invalidate the key');

  if (($argv[2] ?? '') === '--preview') {
    file_put_contents(__DIR__ . '/../../.verification/customer-preview.json', json_encode(['catalog' => $page, 'api' => $keyBuild], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
  }
  echo "$checks customer feed checks passed (real Commerce Price/Context, Drupal doubles)\n";
}
