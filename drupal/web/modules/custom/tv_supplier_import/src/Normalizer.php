<?php
namespace Drupal\tv_supplier_import;
use JsonMachine\Items;
use JsonMachine\JsonDecoder\ExtJsonDecoder;

/** One streaming pass into a seekable spool; never loads the entire feed. */
final class Normalizer {
  public const MAX_ROW = 4194304;
  public static function rows(string $path, array $settings): \Generator {
    switch ($settings['format']) {
      case 'csv':
        $file = fopen($path, 'rb');
        try {
          $header = fgetcsv($file, self::MAX_ROW, $settings['delimiter'], '"', '');
          if (!$header) throw new ImportException('Brak nagłówka CSV.');
          $decode = static function($value) use ($settings) {
            if ($settings['encoding'] !== 'UTF-8') $value = mb_convert_encoding($value, 'UTF-8', $settings['encoding']);
            if (!mb_check_encoding($value, 'UTF-8')) throw new ImportException('CSV nie odpowiada ustawionemu kodowaniu.');
            return $value;
          };
          $header = array_map(static fn($v) => trim($decode(preg_replace('/^\xEF\xBB\xBF/', '', (string) $v))), $header);
          if (count(array_unique($header)) !== count($header) || in_array('', $header, TRUE)) throw new ImportException('Nagłówki CSV są puste lub powtórzone.');
          if (!in_array($settings['mapping']['sku'], $header, TRUE)) throw new ImportException('W CSV nie znaleziono kolumny SKU wskazanej w mapowaniu.');
          while (($values = fgetcsv($file, self::MAX_ROW, $settings['delimiter'], '"', '')) !== FALSE) {
            if ($values === [NULL]) continue;
            if (count($values) !== count($header)) throw new ImportException('Wiersz CSV ma inną liczbę kolumn niż nagłówek.');
            yield array_combine($header, array_map(static fn($v) => $decode((string) $v), $values));
          }
        } finally { fclose($file); }
        break;
      case 'json':
        $items = Items::fromFile($path, ['pointer' => $settings['json_pointer'], 'decoder' => new ExtJsonDecoder(TRUE)]);
        foreach ($items as $row) { if (!is_array($row)) throw new ImportException('Element JSON nie jest obiektem produktu.'); yield $row; }
        break;
      case 'jsonl':
        $file = fopen($path, 'rb');
        try {
          while (($line = fgets($file, self::MAX_ROW + 1)) !== FALSE) {
            if (strlen($line) >= self::MAX_ROW && !str_ends_with($line, "\n")) throw new ImportException('Wiersz JSONL jest zbyt duży.');
            if (!trim($line)) continue;
            $row = json_decode($line, TRUE, 64, JSON_THROW_ON_ERROR);
            if (!is_array($row)) throw new ImportException('Element JSONL nie jest obiektem produktu.');
            yield $row;
          }
        } finally { fclose($file); }
        break;
      case 'xml':
        $previous = libxml_use_internal_errors(TRUE);
        $xml = new \XMLReader();
        try {
          if (!$xml->open($path, NULL, LIBXML_NONET | LIBXML_COMPACT)) throw new ImportException('Nie można otworzyć XML.');
          $xml->setParserProperty(\XMLReader::LOADDTD, FALSE); $xml->setParserProperty(\XMLReader::SUBST_ENTITIES, FALSE);
          while ($xml->read()) {
            if ($xml->nodeType === \XMLReader::DOC_TYPE) throw new ImportException('Deklaracje DTD nie są dozwolone w imporcie XML.');
            if ($xml->nodeType !== \XMLReader::ELEMENT || $xml->localName !== $settings['xml_item']) continue;
            $outer = $xml->readOuterXml();
            if (strlen($outer) > self::MAX_ROW) throw new ImportException('Pojedynczy produkt XML jest zbyt duży.');
            $element = simplexml_load_string($outer, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if (!$element) throw new ImportException('Nieprawidłowy element produktu XML.');
            yield self::xmlArray($element);
            libxml_clear_errors();
          }
          if (libxml_get_errors()) throw new ImportException('Plik XML jest nieprawidłowy lub niekompletny.');
        } finally { $xml->close(); libxml_clear_errors(); libxml_use_internal_errors($previous); }
        break;
      default: throw new ImportException('Nieobsługiwany format pliku.');
    }
  }
  private static function xmlArray(\SimpleXMLElement $xml): array {
    $result = [];
    foreach ($xml->attributes() as $key => $value) $result['@' . $key] = (string) $value;
    foreach ($xml->xpath('./*') ?: [] as $child) {
      $name = $child->getName();
      $value = ($child->xpath('./*') || count($child->attributes())) ? self::xmlArray($child) : (string) $child;
      if (array_key_exists($name, $result)) {
        if (!is_array($result[$name]) || !array_is_list($result[$name])) $result[$name] = [$result[$name]];
        $result[$name][] = $value;
      } else $result[$name] = $value;
    }
    if (!$xml->xpath('./*')) $result['_value'] = (string) $xml;
    return $result;
  }
  public static function spool(string $raw, string $destination, array $settings): int {
    $file = fopen($destination . '.part', 'wb'); $count = 0;
    if (!$file) throw new ImportException('Nie można utworzyć pliku roboczego.');
    try {
      foreach (self::rows($raw, $settings) as $row) {
        $line = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (strlen($line) > self::MAX_ROW) throw new ImportException('Pojedynczy produkt przekracza limit 4 MB.');
        if (fwrite($file, $line . "\n") !== strlen($line) + 1) throw new ImportException('Brak miejsca na dysku dla importu.');
        if (++$count > 10000000) throw new ImportException('Plik przekracza 10 milionów wierszy. Podziel źródło na strony.');
      }
    } finally { fclose($file); }
    if (!rename($destination . '.part', $destination)) throw new ImportException('Nie można zatwierdzić pliku roboczego.');
    return $count;
  }
  public static function value(array $row, string $path): mixed {
    if ($path === '') return NULL;
    if (array_key_exists($path, $row)) return $row[$path];
    $value = $row;
    foreach (explode('.', $path) as $key) { if (!is_array($value) || !array_key_exists($key, $value)) return NULL; $value = $value[$key]; }
    return $value;
  }
}
