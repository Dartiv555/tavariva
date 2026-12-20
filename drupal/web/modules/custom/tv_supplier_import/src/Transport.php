<?php
namespace Drupal\tv_supplier_import;
use Drupal\key\Entity\Key;

final class Transport {
  public static function validateUrl(string $url, bool $resolve = FALSE): array {
    $parts = parse_url($url);
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) || (isset($parts['port']) && $parts['port'] !== 443)) throw new ImportException('Wymagany jest adres HTTPS bez loginu, hasła i niestandardowego portu.');
    $host = strtolower($parts['host']);
    if (filter_var($host, FILTER_VALIDATE_IP) || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,63}$/D', $host) || preg_match('/\.(localhost|local|internal)$/D', $host)) throw new ImportException('Źródło musi mieć publiczną nazwę domenową.');
    parse_str($parts['query'] ?? '', $parameters);
    foreach (array_keys($parameters) as $name) if (preg_match('/(^|[_-])(key|token|password|secret|signature|authorization)($|[_-])|api.?key|access.?token|client.?secret/i', $name)) throw new ImportException('Przenieś klucz z adresu do sekcji autoryzacji.');
    if (!$resolve) return [$host, ''];
    $addresses = gethostbynamel($host) ?: [];
    foreach (dns_get_record($host, DNS_AAAA) ?: [] as $record) if (isset($record['ipv6'])) $addresses[] = $record['ipv6'];
    if (!$addresses) throw new ImportException('Nie można rozwiązać domeny źródła.');
    foreach ($addresses as $ip) {
      if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) throw new ImportException('Domena wskazuje adres prywatny lub zarezerwowany.');
      if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && (ip2long($ip) & 0xffc00000) === ip2long('100.64.0.0')) throw new ImportException('Adres sieci wewnętrznej nie jest dozwolony.');
    }
    return [$host, $addresses[0]];
  }
  public static function credentials(array $settings): array {
    if ($settings['auth'] === 'none') return [];
    $key = Key::load($settings['key_id']);
    $value = $key?->getKeyValue();
    if (!is_string($value) || $value === '' || strlen($value) > 8192 || preg_match('/[\r\n\x00]/', $value)) throw new ImportException('Uzupełnij prawidłowy klucz API w konfiguracji źródła.');
    return match ($settings['auth']) {
      'bearer' => ['headers' => ['Authorization' => 'Bearer ' . $value]],
      'header' => ['headers' => [$settings['auth_name'] => $value]],
      'query' => ['query' => [$settings['auth_name'] => $value]],
      default => throw new ImportException('Nieobsługiwany sposób autoryzacji.'),
    };
  }
  public static function download(string $url, string $path, array $settings, int $page = 1): void {
    [$host, $ip] = self::validateUrl($url, TRUE);
    if (!extension_loaded('curl')) throw new ImportException('Pobieranie wymaga rozszerzenia PHP cURL.');
    $credentials = self::credentials($settings);
    $parameters = [];
    parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $parameters);
    if (!empty($settings['pagination'])) { $parameters[$settings['page_parameter']] = $page; $parameters[$settings['size_parameter']] = $settings['page_size']; }
    $parameters = array_replace($parameters, $credentials['query'] ?? []);
    $base = explode('?', $url, 2)[0];
    $limit = (int) $settings['max_mb'] * 1024 * 1024;
    $resolve = $host . ':443:' . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip);
    $options = ['headers' => ($credentials['headers'] ?? []) + ['Accept' => 'text/csv, application/xml, application/json, application/octet-stream;q=0.8', 'Accept-Encoding' => 'identity', 'User-Agent' => 'Tavariva-Supplier-Import/1.0'], 'query' => $parameters, 'sink' => $path . '.part', 'connect_timeout' => 15, 'timeout' => 300, 'read_timeout' => 60, 'http_errors' => FALSE, 'allow_redirects' => FALSE, 'verify' => TRUE, 'decode_content' => FALSE, 'proxy' => '', 'curl' => [CURLOPT_RESOLVE => [$resolve]],
      'on_headers' => static function($response) use ($limit) { if ((int) $response->getHeaderLine('Content-Length') > $limit) throw new ImportException('Plik przekracza ustawiony limit rozmiaru.'); if ($response->hasHeader('Content-Encoding') && $response->getHeaderLine('Content-Encoding') !== 'identity') throw new ImportException('Źródło musi udostępniać plik bez kompresji HTTP.'); },
      'progress' => static function($total, $downloaded) use ($limit) { if ($downloaded > $limit) throw new ImportException('Plik przekracza ustawiony limit rozmiaru.'); },
    ];
    try {
      $response = \Drupal::httpClient()->request('GET', $base, $options);
      if ($response->getStatusCode() !== 200) throw new ImportException('Źródło zwróciło HTTP ' . $response->getStatusCode() . '. Sprawdź adres, uprawnienia i klucz; przekierowania nie są śledzone.');
      if (!is_file($path . '.part') || filesize($path . '.part') === 0) throw new ImportException('Źródło zwróciło pusty plik.');
      if (!rename($path . '.part', $path)) throw new ImportException('Nie można zapisać pobranego pliku.');
    } catch (\Throwable $e) {
      if (is_file($path . '.part')) unlink($path . '.part');
      if ($e instanceof ImportException) throw $e;
      // Guzzle messages can contain a URL with a query API key. Never persist it.
      throw new ImportException('Nie udało się pobrać pliku (połączenie, TLS lub limit czasu).');
    }
  }
}
