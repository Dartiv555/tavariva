<?php

namespace Drupal\hs_stock_csv;

/**
 * Reads CSV structure separately from values, so absent SKUs can be ignored.
 */
final class CsvReader {

  public const MAX_ROWS = 10000;
  public const MAX_BYTES = 20 * 1024 * 1024;

  /**
   * Reads structural data only; value validation follows SKU lookup in a batch.
   */
  public static function readRaw(string $path, string $delimiter, array $mapping = [], bool $ibiznes = FALSE): array {
    if (!in_array($delimiter, [';', ','], TRUE)) {
      throw new \InvalidArgumentException('Nieobsługiwany separator CSV.');
    }
    $handle = fopen($path, 'rb');
    if (!$handle) {
      throw new \RuntimeException('Nie można otworzyć CSV.');
    }
    try {
      $header = fgetcsv($handle, 0, $delimiter, '"', '');
      if (!$header) {
        throw new \InvalidArgumentException('CSV jest pusty.');
      }
      $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0] ?? '');
      $header = array_map(static fn($value) => strtolower(trim($value ?? '')), $header);
      if (count(array_unique($header)) !== count($header)) {
        throw new \InvalidArgumentException('Nagłówki CSV muszą być unikalne.');
      }
      $columns = self::mapColumns($header, $mapping);
      $records = [];
      $line = 1;
      while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== FALSE) {
        $line++;
        if ($values === [NULL]) {
          continue;
        }
        if (count($values) !== count($header)) {
          throw new \InvalidArgumentException("Wiersz $line: nieprawidłowa liczba kolumn.");
        }
        $data = [];
        foreach ($columns as $field => $position) {
          $data[$field] = $values[$position];
        }
        $data['sku'] = trim($data['sku']);
        if ($data['sku'] === '' || preg_match('//u', $data['sku']) !== 1 || str_contains($data['sku'], "\0")) {
          throw new \InvalidArgumentException("Wiersz $line: nieprawidłowe SKU.");
        }
        $records[] = ['line' => $line, 'data' => $data, 'ibiznes' => $ibiznes];
        if (count($records) > self::MAX_ROWS) {
          throw new \InvalidArgumentException('Limit jednego importu: 10 000 pozycji CSV.');
        }
      }
      if (!$records) {
        throw new \InvalidArgumentException('CSV nie zawiera danych.');
      }
      return $records;
    }
    finally {
      fclose($handle);
    }
  }

  private static function mapColumns(array $header, array $mapping): array {
    $fields = ['sku', 'quantity', 'price', 'currency_code'];
    foreach (array_merge($header, array_keys($mapping)) as $field) {
      if (preg_match('/^(price_list_[1-9][0-9]*)(?:_currency)?$/D', $field, $match)) {
        $fields[] = $match[1];
        $fields[] = $match[1] . '_currency';
      }
    }
    $columns = [];
    foreach (array_unique($fields) as $field) {
      $name = strtolower(trim($mapping[$field] ?? ''));
      $position = array_search($name === '' ? $field : $name, $header, TRUE);
      if ($position !== FALSE) {
        if (in_array($position, $columns, TRUE)) {
          throw new \InvalidArgumentException('Nagłówek „' . $header[$position] . '” przypisano do więcej niż jednego pola.');
        }
        $columns[$field] = $position;
      }
      elseif ($name !== '') {
        throw new \InvalidArgumentException('Nie znaleziono wskazanego nagłówka „' . $name . '”.');
      }
    }
    if (!isset($columns['sku']) || (!isset($columns['quantity']) && !isset($columns['price']) && !preg_grep('/^price_list_[1-9][0-9]*$/D', array_keys($columns)))) {
      throw new \InvalidArgumentException('Przypisz kolumnę SKU oraz przynajmniej jedną kolumnę stanu, ceny wariantu lub cennika.');
    }
    return $columns;
  }

  /**
   * Strict convenience reader, also used by standalone parser tests.
   */
  public static function read(string $path, string $delimiter): array {
    $rows = [];
    foreach (self::readRaw($path, $delimiter) as $record) {
      $row = self::validateRecord($record);
      $key = 'sku:' . $row['sku'];
      if (isset($rows[$key])) {
        throw new \InvalidArgumentException('Powtórzone SKU: ' . $row['sku']);
      }
      $rows[$key] = $row;
    }
    return $rows;
  }

  public static function validateRecord(array $record, bool $clampNegativeStock = FALSE): array {
    $data = $record['data'];
    $line = $record['line'];
    $quantity = trim($data['quantity'] ?? '');
    $price = trim($data['price'] ?? '');
    if (!empty($record['ibiznes'])) {
      $quantity = self::ibiznesNumber($quantity);
      $price = self::ibiznesNumber($price);
    }
    $currency = strtoupper(trim($data['currency_code'] ?? ''));
    $quantityPattern = $clampNegativeStock ? '/^[+-]?\d{1,9}(?:[.,]\d{1,2})?$/D' : '/^[+]?\d{1,9}(?:[.,]\d{1,2})?$/D';
    if ($quantity !== '' && !preg_match($quantityPattern, $quantity)) {
      throw new \InvalidArgumentException("Wiersz $line: stan musi być nieujemny, maks. 9 cyfr i 2 miejsca po przecinku.");
    }
    if ($clampNegativeStock && str_starts_with($quantity, '-')) {
      $quantity = '0';
    }
    // Commerce Price stores decimal(19,6). Never cast money to float.
    if ($price !== '' && !preg_match('/^\d{1,13}(?:[.,]\d{1,6})?$/D', $price)) {
      throw new \InvalidArgumentException("Wiersz $line: cena musi być nieujemna, maks. 13 cyfr i 6 miejsc po przecinku.");
    }
    if ($currency !== '' && (!preg_match('/^[A-Z]{3}$/D', $currency) || $price === '')) {
      throw new \InvalidArgumentException("Wiersz $line: currency_code wymaga ceny i trzyliterowego kodu waluty, np. PLN.");
    }
    $list_prices = [];
    foreach ($data as $key => $value) {
      if (preg_match('/^price_list_([1-9][0-9]*)$/D', $key, $match)) {
        $number = trim($value);
        if (!empty($record['ibiznes'])) {
          $number = self::ibiznesNumber($number);
        }
        $code = strtoupper(trim($data[$key . '_currency'] ?? ''));
        if ($number === '') {
          if ($code !== '') {
            throw new \InvalidArgumentException("Wiersz $line: waluta cennika wymaga ceny.");
          }
          continue;
        }
        if (!preg_match('/^\d{1,13}(?:[.,]\d{1,6})?$/D', $number) || ($code !== '' && !preg_match('/^[A-Z]{3}$/D', $code))) {
          throw new \InvalidArgumentException("Wiersz $line: nieprawidłowa cena lub waluta cennika.");
        }
        $list_prices[$match[1]] = ['number' => self::normalizePrice($number), 'currency_code' => $code ?: NULL];
      }
    }
    if ($quantity === '' && $price === '' && !$list_prices) {
      throw new \InvalidArgumentException("Wiersz $line: podaj quantity lub price; puste wartości nie zmieniają danych.");
    }
    // CSV import stores whole units; manual worksheet edits retain precision.
    $units = $quantity === '' ? NULL : ($clampNegativeStock
      ? (int) preg_split('/[.,]/', $quantity, 2)[0] * 100
      : (int) round((float) str_replace(',', '.', $quantity) * 100));
    $row = ['sku' => $data['sku'], 'quantity' => $units];
    if ($list_prices) {
      $row['list_prices'] = $list_prices;
    }
    if (array_key_exists('price', $data)) {
      $row['price'] = $price === '' ? NULL : self::normalizePrice($price);
      $row['currency_code'] = $currency === '' ? NULL : $currency;
    }
    return $row;
  }

  private static function ibiznesNumber(string $value): string {
    $months = ['sty' => '01', 'lut' => '02', 'mar' => '03', 'kwi' => '04', 'maj' => '05', 'cze' => '06', 'lip' => '07', 'sie' => '08', 'wrz' => '09', 'paź' => '10', 'lis' => '11', 'gru' => '12'];
    $key = strtolower(str_replace('Ź', 'ź', $value));
    if (preg_match('/^([a-zź]{3})\.([0-9]{2})$/uD', $key, $match) && isset($months[$match[1]])) {
      return $months[$match[1]] . '.' . $match[2];
    }
    if (preg_match('/^([0-9]{2})\.([a-zź]{3})$/uD', $key, $match) && isset($months[$match[2]])) {
      return $match[1] . '.' . $months[$match[2]];
    }
    return $value;
  }

  private static function normalizePrice(string $number): string {
    $parts = explode('.', str_replace(',', '.', $number), 2);
    $integer = ltrim($parts[0], '0');
    $fraction = rtrim($parts[1] ?? '', '0');
    return ($integer === '' ? '0' : $integer) . ($fraction === '' ? '' : '.' . $fraction);
  }

}
