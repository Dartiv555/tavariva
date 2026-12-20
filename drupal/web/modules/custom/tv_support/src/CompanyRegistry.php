<?php

namespace Drupal\tv_support;

/** Official MF lookup without an API key; no claims of a GUS data source. */
final class CompanyRegistry {
  public static function validNip(string $nip): bool {
    if (!preg_match('/^[0-9]{10}$/D', $nip)) { return FALSE; }
    $sum = 0;
    foreach ([6, 5, 7, 2, 3, 4, 5, 6, 7] as $i => $weight) { $sum += (int) $nip[$i] * $weight; }
    return $sum % 11 === (int) $nip[9];
  }
  public function find(string $nip): array {
    if (!self::validNip($nip)) { throw new \InvalidArgumentException('Niepoprawny NIP.'); }
    $date = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Warsaw')))->format('Y-m-d');
    $response = \Drupal::httpClient()->get('https://wl-api.mf.gov.pl/api/search/nip/' . $nip, ['query' => ['date' => $date], 'timeout' => 12, 'connect_timeout' => 5]);
    $data = json_decode((string) $response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR)['result']['subject'] ?? NULL;
    if (!$data || ($data['nip'] ?? '') !== $nip) { throw new \RuntimeException('Brak firmy w wykazie MF. Uzupełnij dane ręcznie albo sprawdź rejestr GUS/CEIDG.'); }
    return ['seller_name' => $data['name'] ?? '', 'regon' => $data['regon'] ?? '', 'address' => ($data['workingAddress'] ?? '') ?: ($data['residenceAddress'] ?? '')];
  }
  public function findGus(string $nip): array {
    if (!self::validNip($nip)) { throw new \InvalidArgumentException('Niepoprawny NIP.'); }
    $key = \Drupal\Core\Site\Settings::get('tv_gus_api_key', '');
    if (!$key || !extension_loaded('soap')) { throw new \RuntimeException('Skonfiguruj klucz GUS i rozszerzenie SOAP.'); }
    $api = new \GusApi\GusApi($key);
    $api->login();
    try {
      $reports = $api->getByNip($nip);
      foreach ($reports as $report) {
        if ($report->getNip() !== $nip) { continue; }
        $number = $report->getPropertyNumber() . ($report->getApartmentNumber() ? '/' . $report->getApartmentNumber() : '');
        return ['seller_name' => $report->getName(), 'regon' => $report->getRegon(), 'address' => trim($report->getStreet() . ' ' . $number) . ', ' . $report->getZipCode() . ' ' . $report->getCity()];
      }
      throw new \RuntimeException('Nie znaleziono firmy w GUS.');
    }
    finally { $api->logout(); }
  }
}
