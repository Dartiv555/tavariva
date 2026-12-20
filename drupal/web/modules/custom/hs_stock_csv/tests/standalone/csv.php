<?php

/**
 * Run with php tests/standalone/csv.php; no Drupal bootstrap is needed.
 */
require __DIR__ . '/../../src/CsvReader.php';

use Drupal\hs_stock_csv\CsvReader;

$passed = 0;
function checkCsv(string $csv, string $separator, ?array $expected): void {
  global $passed;
  $path = tempnam(sys_get_temp_dir(), 'hs-csv-');
  file_put_contents($path, $csv);
  try {
    $actual = CsvReader::read($path, $separator);
    if ($expected === NULL || $actual !== $expected) {
      throw new RuntimeException('Unexpected CSV result: ' . json_encode($actual));
    }
  }
  catch (InvalidArgumentException $e) {
    if ($expected !== NULL) {
      throw $e;
    }
  }
  finally {
    unlink($path);
  }
  $passed++;
}

checkCsv("\xEF\xBB\xBFsku;quantity\n0001;5,50\nABC;0\n", ';', ['sku:0001' => ['sku' => '0001', 'quantity' => 550], 'sku:ABC' => ['sku' => 'ABC', 'quantity' => 0]]);
checkCsv("sku,quantity\n\"A,B\",\"2,25\"\n", ',', ['sku:A,B' => ['sku' => 'A,B', 'quantity' => 225]]);
checkCsv("sku;quantity\nA;-2\n", ';', NULL);
checkCsv("sku;quantity\nA;1\nA;2\n", ';', NULL);
checkCsv("sku;quantity\nA;\n", ';', NULL);
checkCsv("sku;quantity\nA;1.234\n", ';', NULL);
checkCsv("sku;quantity\nA;1;2\n", ';', NULL);
checkCsv("sku;stock\nA;1\n", ';', NULL);
checkCsv("sku;quantity;sku\nA;1;B\n", ';', NULL);
checkCsv("sku;quantity\n", ';', NULL);
checkCsv("sku;quantity\nA;1e3\n", ';', NULL);
checkCsv("sku;quantity\nA;999999999.99\n", ';', ['sku:A' => ['sku' => 'A', 'quantity' => 99999999999]]);
checkCsv("sku;quantity;price;currency_code\nA;14;00129,990000;pln\n", ';', ['sku:A' => ['sku' => 'A', 'quantity' => 1400, 'price' => '129.99', 'currency_code' => 'PLN']]);
checkCsv("sku;price\nA;0\n", ';', ['sku:A' => ['sku' => 'A', 'quantity' => NULL, 'price' => '0', 'currency_code' => NULL]]);
checkCsv("sku;quantity;price\nA;0;\n", ';', ['sku:A' => ['sku' => 'A', 'quantity' => 0, 'price' => NULL, 'currency_code' => NULL]]);
checkCsv("sku;quantity;price;currency_code\nA;;1.234567;EUR\n", ';', ['sku:A' => ['sku' => 'A', 'quantity' => NULL, 'price' => '1.234567', 'currency_code' => 'EUR']]);
checkCsv("sku;price;currency_code\nA;9999999999999.999999;PLN\n", ';', ['sku:A' => ['sku' => 'A', 'quantity' => NULL, 'price' => '9999999999999.999999', 'currency_code' => 'PLN']]);
foreach (['-1', '1e3', 'NaN', '1.2345678', '10000000000000', '1 234,56', '1,234.56'] as $bad_price) {
  checkCsv("sku;price\nA;$bad_price\n", ';', NULL);
}
checkCsv("sku;price;currency_code\nA;5;PLNN\n", ';', NULL);
checkCsv("sku;quantity;price;currency_code\nA;1;;PLN\n", ';', NULL);
checkCsv("sku;price\nA;\n", ';', NULL);
checkCsv("sku;quantity\nA;1\n", '|', NULL);
checkCsv("sku,price,currency_code\n\"A,B\",\"129,99\",PLN\n", ',', ['sku:A,B' => ['sku' => 'A,B', 'quantity' => NULL, 'price' => '129.99', 'currency_code' => 'PLN']]);
$mappedPath = tempnam(sys_get_temp_dir(), 'hs-map-');
file_put_contents($mappedPath, "Indeks;Stan;Detal;Hurt A;Hurt B;Waluta B\n0001;5;19,99;10;12;EUR\n");
try {
  $mapping = ['sku' => 'Indeks', 'quantity' => 'Stan', 'price' => 'Detal', 'price_list_7' => 'Hurt A', 'price_list_12' => 'Hurt B', 'price_list_12_currency' => 'Waluta B'];
  $row = CsvReader::validateRecord(CsvReader::readRaw($mappedPath, ';', $mapping)[0]);
  if ($row['sku'] !== '0001' || $row['quantity'] !== 500 || $row['price'] !== '19.99' || $row['list_prices'][7]['number'] !== '10' || $row['list_prices'][12] !== ['number' => '12', 'currency_code' => 'EUR']) {
    throw new RuntimeException('Custom headers were not mapped correctly.');
  }
  $passed++;
  foreach ([['price' => 'Missing'], ['price' => 'Stan']] as $override) {
    try {
      CsvReader::readRaw($mappedPath, ';', $override + $mapping);
    }
    catch (InvalidArgumentException $e) {
      $passed++;
      continue;
    }
    throw new RuntimeException('Missing or reused mapped header must be rejected.');
  }
}
finally {
  unlink($mappedPath);
}
$large = "sku;quantity\n";
for ($i = 0; $i < 10000; $i++) {
  $large .= "SKU-$i;1\n";
}
$path = tempnam(sys_get_temp_dir(), 'hs-limit-');
file_put_contents($path, $large);
try {
  $rows = CsvReader::read($path, ';');
  if (count($rows) !== 10000 || $rows['sku:SKU-9999']['quantity'] !== 100) {
    throw new RuntimeException('Exactly 10 000 CSV positions must be accepted');
  }
  $passed++;
}
finally {
  unlink($path);
}
checkCsv($large . "SKU-10000;1\n", ';', NULL);
checkCsv("sku;price_list_7;price_list_7_currency\nA;12,345678;pln\n", ';', ['sku:A' => ['sku' => 'A', 'quantity' => NULL, 'list_prices' => [7 => ['number' => '12.345678', 'currency_code' => 'PLN']]]]);
checkCsv("sku;price_list_7\nA;0\n", ';', ['sku:A' => ['sku' => 'A', 'quantity' => NULL, 'list_prices' => [7 => ['number' => '0', 'currency_code' => NULL]]]]);
checkCsv("sku;price_list_7;price_list_7_currency\nA;;PLN\n", ';', NULL);
checkCsv("sku;price_list_7\nA;-1\n", ';', NULL);
checkCsv("sku;price_list_7\nA;1.1234567\n", ';', NULL);
checkCsv("sku;price_list_7\nA;\n", ';', NULL);
checkCsv("sku;price;currency_code;quantity;price_list_7;price_list_7_currency\n0001;10;PLN;5;9;EUR\n", ';', ['sku:0001' => ['sku' => '0001', 'quantity' => 500, 'list_prices' => [7 => ['number' => '9', 'currency_code' => 'EUR']], 'price' => '10', 'currency_code' => 'PLN']]);
echo "$passed CSV checks passed\n";
