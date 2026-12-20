<?php

/**
 * Exercises the real form and real Commerce Price with in-memory Drupal doubles.
 * This is NOT a Drupal kernel test. Run in a separate CLI process:
 * php tests/standalone/import.php /path/to/commerce /path/to/commerce_stock
 */
namespace Drupal\Core\Form {
  interface FormStateInterface {}

  class FormBase {
    protected function getRequest() { return \HsCsvTestWorld::$request; }
    protected function currentUser() { return \HsCsvTestWorld::$user; }
    protected function messenger() { return \HsCsvTestWorld::$messenger; }
    protected function t($message, array $args = []) { return strtr($message, $args); }
  }
}

namespace Drupal\Core {
  final class Url {
    public static function fromRoute($route, $parameters = [], $options = []) { return new self(); }
    public function toString() { return '/admin/commerce/stock-csv'; }
  }
}

namespace Drupal\Core\Site {
  class Settings {
    public static function getHashSalt() { return 'test-salt'; }
  }
}

namespace Drupal\Component\Utility {
  class Crypt {
    public static function hmacBase64($data, $key) { return base64_encode(hash_hmac('sha256', $data, $key, TRUE)); }
  }
}

namespace Symfony\Component\HttpFoundation {
  class RedirectResponse {
    public function __construct(public string $url) {}
  }
}

namespace {
  $commerce = $argv[1] ?? __DIR__ . '/../../.verification/commerce';
  $stock = $argv[2] ?? __DIR__ . '/../../commerce_stock';
  require $commerce . '/modules/price/src/Calculator.php';
  require $commerce . '/modules/price/src/Price.php';
  require $stock . '/src/StockTransactionsInterface.php';
  require __DIR__ . '/../../src/CsvReader.php';
  require __DIR__ . '/../../src/ImportTools.php';
  require __DIR__ . '/../../src/ImportBatch.php';
  require __DIR__ . '/../../src/Form/StockCsvForm.php';
  require __DIR__ . '/../../src/Form/VariationsForm.php';
  require __DIR__ . '/../../src/PriceLists.php';

  use Drupal\commerce_price\Price;
  use Drupal\hs_stock_csv\Form\StockCsvForm;
  use Drupal\hs_stock_csv\ImportBatch;

  function batch_set(array $definition): void {
    HsCsvTestWorld::$batch = $definition;
  }

  set_error_handler(static function ($severity, $message, $file, $line) {
    throw new \ErrorException($message, 0, $severity, $file, $line);
  });

  final class HsCsvTestState implements \Drupal\Core\Form\FormStateInterface {
    public array $data = [];
    public array $values = ['delimiter' => ';', 'location' => 1, 'zero_missing' => FALSE];
    public array $errors = [];
    public ?string $redirect = NULL;
    public array $redirectOptions = [];
    public function get($key) { return $this->data[$key] ?? NULL; }
    public function set($key, $value) { $this->data[$key] = $value; return $this; }
    public function getValue($key, $default = NULL) { return $this->values[$key] ?? $default; }
    public function getUserInput() { return $this->values; }
    public function getTriggeringElement() { return []; }
    public function setCached($cache = TRUE) { throw new \LogicException('Form state caching on GET requests is not allowed.'); }
    public function setErrorByName($key, $error) { $this->errors[$key] = $error; }
    public function setRebuild() {}
    public function setRedirect($route, $parameters = [], $options = []) { $this->redirect = $route; $this->redirectOptions = $options; }
  }

  final class HsCsvTestVariation {
    public function __construct(public int $key, public string $sku, public ?Price $price, public string $service = 'local_stock') {}
    public function id() { return $this->key; }
    public function getSku() { return $this->sku; }
    public function getPrice() { return $this->price; }
    public function setPrice(Price $price) { $this->price = $price; }
    public function get($field) {
      return new class {
        public function validate() { return []; }
      };
    }
    public function save() {
      if (HsCsvTestWorld::$failSave === $this->key) {
        throw new \RuntimeException('Simulated entity save failure');
      }
      HsCsvTestWorld::$records[$this->key] = clone $this;
      HsCsvTestWorld::$stockAtSave[$this->key] = HsCsvTestWorld::$quantities[$this->key];
      HsCsvTestWorld::$saves++;
    }
  }

  final class HsCsvTestLocation {
    public function id() { return 1; }
    public function label() { return 'Test warehouse'; }
    public function isActive() { return TRUE; }
  }

  final class HsCsvTestQuery {
    public string|array|null $sku = NULL;
    private ?int $length = NULL;
    public function accessCheck($value) { return $this; }
    public function condition($field, $value, $operator = NULL) { $this->sku = $value; return $this; }
    public function sort($field) { return $this; }
    public function pager($limit) { return $this; }
    public function range($start, $length) { $this->length = $length; return $this; }
    public function execute() {
      $ids = [];
      foreach (HsCsvTestWorld::$records as $id => $record) {
        if ($this->sku === NULL || $this->sku === $record->sku || (is_array($this->sku) && in_array($record->sku, $this->sku, TRUE))) {
          $ids[$id] = $id;
        }
      }
      return $this->length === NULL ? $ids : array_slice($ids, 0, $this->length, TRUE);
    }
  }

  final class HsCsvTestStorage {
    public function __construct(private string $type) {}
    public function getQuery() { return new HsCsvTestQuery(); }
    public function load($id) {
      if ($this->type === 'commerce_currency') {
        return in_array($id, ['PLN', 'EUR'], TRUE) ? new class {
          public function status() { return TRUE; }
        } : NULL;
      }
      if ($this->type === 'commerce_stock_location') {
        return (string) $id === '1' ? new HsCsvTestLocation() : NULL;
      }
      return isset(HsCsvTestWorld::$records[$id]) ? clone HsCsvTestWorld::$records[$id] : NULL;
    }
    public function loadMultiple($ids = NULL) {
      if ($this->type === 'commerce_stock_location') { return [1 => new HsCsvTestLocation()]; }
      $records = [];
      foreach ($ids ?? array_keys(HsCsvTestWorld::$records) as $id) {
        if ($record = $this->load($id)) { $records[$id] = $record; }
      }
      return $records;
    }
    public function loadEnabled($variation) { return [1 => new HsCsvTestLocation()]; }
    public function resetCache($ids = NULL) {}
  }

  final class HsCsvTestTransaction {
    private array $records;
    private array $quantities;
    private array $transactions;
    public function __construct() {
      $this->records = HsCsvTestWorld::$records;
      $this->quantities = HsCsvTestWorld::$quantities;
      $this->transactions = HsCsvTestWorld::$transactions;
    }
    public function rollBack() {
      HsCsvTestWorld::$records = $this->records;
      HsCsvTestWorld::$quantities = $this->quantities;
      HsCsvTestWorld::$transactions = $this->transactions;
    }
  }

  final class Drupal {
    public static function entityTypeManager() {
      return new class {
        public function getStorage($type) { return new HsCsvTestStorage($type); }
      };
    }
    public static function service($name) {
      if ($name === 'tempstore.private') {
        return new class {
          public function get($collection) {
            return new class {
              public function set($key, $value) { HsCsvTestWorld::$temp[$key] = $value; }
              public function get($key) { return HsCsvTestWorld::$temp[$key] ?? NULL; }
              public function delete($key) { unset(HsCsvTestWorld::$temp[$key]); }
            };
          }
        };
      }
      if ($name === 'uuid') {
        return new class {
          public function generate() { return 'test-job-' . ++HsCsvTestWorld::$uuid; }
        };
      }
      if ($name === 'pager.manager') {
        return new class {
          public function createPager($total, $limit) {
            return new class {
              public function getCurrentPage() { return 0; }
            };
          }
        };
      }
      if ($name === 'commerce_stock.local_stock_checker') {
        return new class {
          public function getTotalStockLevel($variation, $locations) { return HsCsvTestWorld::$quantities[$variation->id()]; }
        };
      }
      return new class {
        public function getService($variation) {
          return new class($variation->service) {
            public function __construct(private string $id) {}
            public function getId() { return $this->id; }
          };
        }
        public function createTransaction($variation, $location, $zone, $delta, $cost, $currency, $type, $metadata) {
          if (HsCsvTestWorld::$failStock) { throw new \RuntimeException('Simulated stock write failure'); }
          HsCsvTestWorld::$quantities[$variation->id()] += $delta;
          HsCsvTestWorld::$transactions[] = [$variation->id(), $location, $delta, $type];
        }
      };
    }
    public static function lock() {
      return new class {
        public function acquire($name, $timeout) { return TRUE; }
        public function release($name) {}
      };
    }
    public static function database() {
      return new class {
        public function startTransaction() { return new HsCsvTestTransaction(); }
      };
    }
    public static function logger($channel) {
      return new class {
        public function error($message, $context) {}
      };
    }
    public static function currentUser() { return HsCsvTestWorld::$user; }
    public static function moduleHandler() {
      return new class {
        public function moduleExists($name) { return FALSE; }
      };
    }
    public static function messenger() { return HsCsvTestWorld::$messenger; }
  }

  final class HsCsvTestWorld {
    public static array $records;
    public static array $quantities;
    public static array $transactions;
    public static int $saves;
    public static array $stockAtSave = [];
    public static ?int $failSave;
    public static bool $failStock;
    public static object $user;
    public static object $request;
    public static object $messenger;
    public static array $batch = [];
    public static array $temp = [];
    public static array $lastResults = [];
    public static int $uuid = 0;
    public static function reset() {
      self::$records = [1 => new HsCsvTestVariation(1, '0001', new Price('10.000000', 'PLN')), 2 => new HsCsvTestVariation(2, 'ABC', new Price('20', 'EUR'))];
      self::$quantities = [1 => 10, 2 => 7];
      self::$transactions = [];
      self::$saves = 0;
      self::$stockAtSave = [];
      self::$failSave = NULL;
      self::$failStock = FALSE;
      self::$batch = [];
      self::$temp = [];
      self::$lastResults = [];
      self::$user = new class {
        public bool $allowed = TRUE;
        public function hasPermission($permission) { return $permission !== 'import variation prices csv' || $this->allowed; }
        public function id() { return 1; }
      };
      self::$messenger = new class {
        public array $errors = [];
        public array $warnings = [];
        public array $statuses = [];
        public function addError($message) { $this->errors[] = $message; }
        public function addWarning($message) { $this->warnings[] = $message; }
        public function addStatus($message) { $this->statuses[] = $message; }
      };
    }
    public static function upload(string $csv, array $values = []): array {
      self::$messenger->errors = [];
      self::$messenger->warnings = [];
      self::$lastResults = [];
      $path = tempnam(sys_get_temp_dir(), 'hs-import-');
      file_put_contents($path, $csv);
      $file = new class($path) {
        public function __construct(private string $path) {}
        public function isValid() { return TRUE; }
        public function getClientOriginalExtension() { return 'csv'; }
        public function getSize() { return filesize($this->path); }
        public function getPathname() { return $this->path; }
      };
      self::$request = (object) ['query' => new class {
        public function get($key) { return NULL; }
      }, 'files' => new class($file) {
        public function __construct(private object $file) {}
        public function get($key, $default) { return ['csv' => $this->file]; }
      }];
      $state = new HsCsvTestState();
      $state->values = $values + $state->values;
      $form = new StockCsvForm();
      $elements = [];
      try { $form->validateForm($elements, $state); }
      finally { unlink($path); }
      if (!$state->errors) {
        $form->submitForm($elements, $state);
        self::runBatch();
        if (!empty(self::$lastResults['error'])) {
          $state->errors['csv'] = self::$lastResults['error'];
        }
        elseif (isset(self::$lastResults['job']) && isset(self::$temp[self::$lastResults['job']])) {
          $state->set('job', self::$lastResults['job']);
        }
      }
      return [$form, $state];
    }
    public static function apply($form, $state): void {
      self::$messenger->errors = [];
      self::$messenger->warnings = [];
      $elements = [];
      $form->submitForm($elements, $state);
      self::runBatch();
    }
    public static function runBatch(): void {
      if (!self::$batch) { return; }
      $batch = self::$batch;
      self::$batch = [];
      $results = [];
      foreach ($batch['operations'] as [$callback, $arguments]) {
        $context = ['results' => &$results, 'sandbox' => [], 'finished' => 1];
        $iterations = 0;
        do {
          $context['finished'] = 1;
          $callback(...[...$arguments, &$context]);
          // Model the server-side checkpoint between progressive requests.
          $checkpoint = unserialize(serialize($context));
          $results = $checkpoint['results'];
          $context = $checkpoint;
          $context['results'] =& $results;
          if (++$iterations > 100) { throw new \RuntimeException('Batch operation did not finish'); }
        } while ($context['finished'] < 1);
      }
      self::$lastResults = $results;
      ($batch['finished'])(TRUE, $results, []);
    }
  }

  $passed = 0;
  function verify(bool $condition, string $message): void {
    global $passed;
    if (!$condition) { throw new \RuntimeException($message); }
    $passed++;
  }

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price;currency_code\n0001;14;129,99;PLN\nABC;0;0;EUR\n");
  verify(!$state->errors && HsCsvTestWorld::$saves === 0 && HsCsvTestWorld::$transactions === [], 'Preview must not write data');
  $preview = $form->buildForm([], $state);
  verify($preview['preview']['#rows'][0][5] === '129.99 PLN', 'Price must appear in preview');
  HsCsvTestWorld::apply($form, $state);
  verify(!HsCsvTestWorld::$messenger->errors && HsCsvTestWorld::$quantities === [1 => 14, 2 => 0], 'Absolute stock updates failed');
  verify(HsCsvTestWorld::$records[1]->price->equals(new Price('129.99', 'PLN')) && HsCsvTestWorld::$records[2]->price->isZero(), 'Price update including zero failed');
  verify(HsCsvTestWorld::$transactions === [[1, 1, 4, 1], [2, 1, -7, 2]], 'Stock API deltas are incorrect');
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price;currency_code\n0001;14;129.990000;PLN\nABC;0;0.00;EUR\n");
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$saves === 2 && count(HsCsvTestWorld::$transactions) === 2, 'Repeated import must not add writes');

  HsCsvTestWorld::reset();
  HsCsvTestWorld::$records[1]->service = 'always_in_stock';
  [$form, $state] = HsCsvTestWorld::upload("sku;price\n0001;12.345678\n", ['location' => '']);
  verify(!$state->errors && ImportBatch::store()->get($state->get('job'))['location'] === NULL, 'Price-only import must not require Local stock or a location');
  HsCsvTestWorld::apply($form, $state);
  verify(!HsCsvTestWorld::$messenger->errors && HsCsvTestWorld::$records[1]->price->getNumber() === '12.345678' && HsCsvTestWorld::$records[1]->price->getCurrencyCode() === 'PLN' && HsCsvTestWorld::$transactions === [], 'Price precision or inherited currency failed');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price\n0001;5;\n", ['zero_missing' => TRUE]);
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$quantities === [1 => 5, 2 => 0] && HsCsvTestWorld::$stockAtSave === [1 => 5, 2 => 0] && HsCsvTestWorld::$records[2]->price->getNumber() === '20', 'Stock-only changes must save variants after updating stock and preserve prices');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;price\n0001;15\n", ['zero_missing' => TRUE]);
  verify((bool) $state->errors, 'Price-only CSV must not permit zero missing stocks');
  HsCsvTestWorld::$user->allowed = FALSE;
  [$form, $state] = HsCsvTestWorld::upload("sku;price\n0001;15\n");
  verify((bool) $state->errors && HsCsvTestWorld::$saves === 0, 'Missing price permission must block preview');
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity\n0001;15\n");
  HsCsvTestWorld::apply($form, $state);
  verify(!HsCsvTestWorld::$messenger->errors && HsCsvTestWorld::$quantities[1] == 15, 'Old stock-only CSV must work without price permission');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price\n0001;14;11\nABC;0;21\n");
  HsCsvTestWorld::$records[2]->price = new Price('22', 'EUR');
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$lastResults['failed'] === 1 && HsCsvTestWorld::$quantities === [1 => 14, 2 => 7] && HsCsvTestWorld::$records[2]->price->getNumber() === '22', 'A changed price must skip its entire row, preserving other successful rows');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price\n0001;14;11\n");
  HsCsvTestWorld::$quantities[1] = 9;
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$lastResults['failed'] === 1 && HsCsvTestWorld::$saves === 0, 'Changed stock must block price write too');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;price\n0001;11\n");
  HsCsvTestWorld::$user->allowed = FALSE;
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$lastResults['failed'] === 1 && HsCsvTestWorld::$saves === 0, 'Revoked permission must block price write');

  foreach ([['failSave', 2], ['failStock', TRUE]] as [$failure, $value]) {
    HsCsvTestWorld::reset();
    [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price\n0001;14;11\nABC;0;21\n");
    HsCsvTestWorld::${$failure} = $value;
    HsCsvTestWorld::apply($form, $state);
    if ($failure === 'failSave') {
      verify(HsCsvTestWorld::$lastResults['failed'] === 1 && HsCsvTestWorld::$records[2]->price->getNumber() === '20' && HsCsvTestWorld::$quantities === [1 => 14, 2 => 7], 'Failed entity save must roll back that row and preserve prior rows');
    }
    else {
      verify(HsCsvTestWorld::$lastResults['failed'] === 2 && HsCsvTestWorld::$records[1]->price->getNumber() === '10.000000' && HsCsvTestWorld::$quantities === [1 => 10, 2 => 7] && HsCsvTestWorld::$transactions === [], 'Failed stock write must roll back the price in the same row');
    }
  }

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;price;currency_code\n0001;11;XYZ\n");
  verify((bool) $state->errors, 'Unconfigured currency must be rejected');
  HsCsvTestWorld::$records[1]->price = NULL;
  [$form, $state] = HsCsvTestWorld::upload("sku;price\n0001;11\n");
  verify((bool) $state->errors, 'Missing current Price requires explicit currency');
  [$form, $state] = HsCsvTestWorld::upload("sku;price;currency_code\n0001;11;EUR\n");
  HsCsvTestWorld::apply($form, $state);
  verify(!HsCsvTestWorld::$messenger->errors && HsCsvTestWorld::$records[1]->price->getCurrencyCode() === 'EUR', 'Explicit currency and new Price failed');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price;currency_code\nMISSING;bad;NaN;INVALID\n0001;14;11;PLN\nMISSING;-10;;\n");
  $plan = ImportBatch::store()->get($state->get('job'));
  verify(!$state->errors && $plan['count'] === 1 && $plan['skipped'] === 2, 'Unknown SKUs including duplicate and invalid values must be ignored');
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$lastResults['skipped'] === 2 && HsCsvTestWorld::$lastResults['failed'] === 0 && HsCsvTestWorld::$quantities === [1 => 14, 2 => 7], 'Unknown SKUs must not block matched rows or touch other records');

  HsCsvTestWorld::reset();
  HsCsvTestWorld::$user->allowed = FALSE;
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price;currency_code\nMISSING;broken;broken;INVALID\n", ['zero_missing' => TRUE]);
  verify(!$state->errors && !$state->get('job') && HsCsvTestWorld::$quantities === [1 => 10, 2 => 7] && HsCsvTestWorld::$saves === 0 && HsCsvTestWorld::$messenger->warnings, 'An all-unknown CSV must never zero the warehouse or require price permission');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price\n0001;14;11\nABC;0;21\n");
  unset(HsCsvTestWorld::$records[2]);
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$lastResults['skipped'] === 1 && HsCsvTestWorld::$lastResults['failed'] === 0 && HsCsvTestWorld::$quantities[1] == 14, 'A variant deleted after preview must also be skipped');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity\nabc;broken\n0001;14\n");
  verify(!$state->errors && ImportBatch::store()->get($state->get('job'))['skipped'] === 1, 'Exact SKU spelling must be used, not a loose or case-insensitive match');

  HsCsvTestWorld::reset();
  $duplicate = "sku;quantity\n0001;1\n";
  for ($i = 0; $i < 49; $i++) { $duplicate .= "MISSING-$i;bad\n"; }
  $duplicate .= "0001;2\n";
  [$form, $state] = HsCsvTestWorld::upload($duplicate);
  verify((bool) $state->errors && HsCsvTestWorld::$temp === [] && HsCsvTestWorld::$transactions === [], 'Duplicate known SKU across batches must reject preview and clean its stored parts');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity\n0001;14\n");
  $job = $state->get('job');
  ImportBatch::startApply($job);
  $rejected = FALSE;
  try { ImportBatch::startApply($job); }
  catch (\RuntimeException $e) { $rejected = TRUE; }
  verify($rejected && HsCsvTestWorld::$transactions === [], 'A preview may only schedule one import');
  HsCsvTestWorld::runBatch();
  verify(HsCsvTestWorld::$quantities[1] == 14 && HsCsvTestWorld::$temp === [], 'Import completion must clean all temporary preview data');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity;price\n0001;14;11\nABC;0;21\n");
  $job = $state->get('job');
  $plan = ImportBatch::store()->get($job);
  $key = array_key_first($plan['parts']);
  $first = ['results' => [], 'sandbox' => []];
  ImportBatch::applyPart($job, $key, 1, 1, 0, $first);
  $replay = ['results' => [], 'sandbox' => []];
  ImportBatch::applyPart($job, $key, 1, 1, 0, $replay);
  verify(count(HsCsvTestWorld::$transactions) === 2 && HsCsvTestWorld::$saves === 2 && $replay['results']['unchanged'] === 2, 'Replaying a batch after a lost checkpoint must not add stock twice or resave prices');

  HsCsvTestWorld::reset();
  HsCsvTestWorld::$records = [];
  HsCsvTestWorld::$quantities = [];
  $large = "sku;quantity;price;currency_code\n";
  for ($i = 1; $i <= 10000; $i++) {
    $sku = str_pad((string) $i, 8, '0', STR_PAD_LEFT);
    HsCsvTestWorld::$records[$i] = new HsCsvTestVariation($i, $sku, new Price('10', 'PLN'));
    HsCsvTestWorld::$quantities[$i] = 1;
    $large .= "$sku;2;11.123456;PLN\n";
  }
  [$form, $state] = HsCsvTestWorld::upload($large, ['zero_missing' => TRUE]);
  verify(!$state->errors, 'A full 10 000-row file must produce a preview');
  verify($state->get('records') === NULL && $state->get('zero_ids') === NULL && strlen(serialize($state)) < 1000, 'Raw CSV must not be kept in serialized form state during batch processing');
  $plan = ImportBatch::store()->get($state->get('job'));
  verify($plan['count'] === 10000 && count($plan['parts']) === 200 && strlen(serialize($plan)) < 200000, 'Preview metadata and parts must remain bounded, including full-catalog zeroing');
  $page = ImportBatch::previewPage($plan, 9900, 100);
  verify(count($page) === 100 && reset($page)['sku'] === '00009901' && end($page)['sku'] === '00010000', 'Last preview page must contain the correct 100 rows');
  $render = $form->buildForm([], $state);
  verify(count($render['preview']['#rows']) === 100, 'The form must not render 10 000 rows at once');
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$lastResults['processed'] === 10000 && HsCsvTestWorld::$lastResults['stock'] === 10000 && HsCsvTestWorld::$lastResults['price'] === 10000 && HsCsvTestWorld::$lastResults['failed'] === 0, 'Every one of 10 000 rows must update stock and Price through batch callbacks');
  verify(HsCsvTestWorld::$quantities[1] == 2 && HsCsvTestWorld::$quantities[10000] == 2 && HsCsvTestWorld::$records[10000]->price->getNumber() === '11.123456' && HsCsvTestWorld::$temp === [], 'Large import must preserve decimal price precision and clean temporary data');

  HsCsvTestWorld::reset();
  HsCsvTestWorld::$records = [];
  HsCsvTestWorld::upload("sku;quantity\nUNKNOWN;1\n");
  $worksheet = new \Drupal\hs_stock_csv\Form\VariationsForm();
  $state = new HsCsvTestState();
  $elements = $worksheet->buildForm([], $state);
  $state->values['worksheet_snapshot'] = $elements['worksheet_snapshot']['#default_value'];
  $state->values['worksheet_complete'] = '1';
  $worksheet->validateForm($elements, $state);
  verify(!$state->errors && $state->get('prepared') === [], 'Worksheet GET must not cache form state; valid snapshot must round trip');
  $state->values['worksheet_snapshot'] .= 'tampered';
  $worksheet->validateForm($elements, $state);
  verify(isset($state->errors['worksheet_snapshot']), 'Tampered worksheet snapshot must be rejected');
  verify($elements['filters']['#tree'] && $elements['filters']['apply']['#limit_validation_errors'] === [['filters']], 'Display button must retain the filter subtree after limited validation');
  $state->values = ['filters' => ['location' => '1', 'sku' => '0', 'list1' => '3', 'list2' => '4', 'list3' => '', 'per_page' => '500']];
  $worksheet->filter($elements, $state);
  verify($state->redirect === 'hs_stock_csv.variations' && $state->redirectOptions['query'] === ['location' => '1', 'sku' => '0', 'list1' => '3', 'list2' => '4', 'per_page' => '500'], 'Display button must retain filters and page size');
  $truncated = new HsCsvTestState();
  $worksheet->validateForm($elements, $truncated);
  verify(isset($truncated->errors['rows']), 'A truncated worksheet submission must be rejected');

  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity\n0001;-8,5\n");
  verify(!$state->errors && $form->buildForm([], $state)['preview']['#rows'][0][2] === 0, 'Negative imported quantity must preview as zero');
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$quantities[1] === 0, 'Negative imported quantity must set stock to zero');
  HsCsvTestWorld::reset();
  [$form, $state] = HsCsvTestWorld::upload("sku;quantity\n0001;27,9\n");
  verify(!$state->errors && $form->buildForm([], $state)['preview']['#rows'][0][2] === 27, 'Fractional imported stock must preview rounded down');
  HsCsvTestWorld::apply($form, $state);
  verify(HsCsvTestWorld::$quantities[1] === 27, 'Fractional imported stock must save rounded down');
  echo "$passed import checks passed (real Commerce Price, in-memory Drupal doubles)\n";
}
