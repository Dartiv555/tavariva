<?php

namespace Drupal\hs_stock_csv\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\hs_stock_csv\CustomerApiKeys;
use Drupal\hs_stock_csv\CustomerPrices;
use Drupal\hs_stock_csv\CsvReader;
use Drupal\hs_stock_csv\CustomerUi;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Logged-in browser view and narrowly scoped Bearer-token CSV endpoint.
 */
final class CustomerPricesController extends ControllerBase {

  public function page(Request $request): array {
    if (!$request->isSecure()) {
      throw new AccessDeniedHttpException('Cennik wymaga HTTPS.');
    }
    $account = CustomerPrices::account();
    $store = CustomerPrices::store();
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
    $ids = CustomerPrices::query($store)->pager(50)->execute();
    $rows = [];
    foreach ($storage->loadMultiple($ids) as $variation) {
      if ($row = CustomerPrices::row($variation, $account, $store)) {
        $rows[] = [
          ['data' => $row[0], 'class' => ['hs-customer__sku']],
          ['data' => $row[1], 'class' => ['hs-customer__product']],
          ['data' => CustomerUi::money($row[2], $row[3]), 'class' => ['hs-customer__price', 'hs-customer__price--purchase']],
          ['data' => CustomerUi::money($row[4], $row[5]), 'class' => ['hs-customer__price']],
          ['data' => ['#type' => 'html_tag', '#tag' => 'span', '#value' => $row[6] === '' ? 'Brak danych' : $row[6] . ' szt.', '#attributes' => ['class' => ['hs-customer__stock', $row[6] === '' ? 'hs-customer__stock--unknown' : ((int) $row[6] > 1 ? 'hs-customer__stock--available' : 'hs-customer__stock--low')]]]],
        ];
      }
    }
    return [
      '#type' => 'container', '#attributes' => CustomerUi::attributes(),
      '#cache' => ['max-age' => 0],
      '#attached' => ['library' => ['hs_stock_csv/customer'], 'http_header' => CustomerUi::httpHeaders()],
      'header' => ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__header']],
        'heading' => CustomerUi::heading('Wholesaler', 'Twoje ceny zakupu i ceny sprzedaży. Wszystkie kwoty są brutto.'),
        'actions' => ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__actions']],
          'download' => CustomerUi::link('Pobierz CSV', 'hs_stock_csv.customer_download', TRUE),
          'api' => CustomerUi::link('Klucz API', 'hs_stock_csv.customer_api_key'),
        ],
      ],
      'catalog' => ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__card']],
        'intro' => ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__card-header']],
          'title' => ['#type' => 'html_tag', '#tag' => 'h3', '#value' => 'Cennik Twojej grupy'],
          'badge' => ['#type' => 'html_tag', '#tag' => 'span', '#value' => 'Ceny brutto', '#attributes' => ['class' => ['hs-customer__badge']]],
        ],
        'scroll' => ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__table-scroll'], 'tabindex' => '0', 'role' => 'region', 'aria-label' => 'Tabela cen brutto'],
          'table' => ['#type' => 'table', '#attributes' => ['class' => ['hs-customer__table']], '#sticky' => FALSE, '#header' => ['SKU', 'Produkt', 'Twoja cena zakupu brutto', 'Cena sprzedaży brutto', 'Stan'], '#rows' => $rows, '#empty' => 'Na tej stronie brak produktów z ceną w Twoim cenniku. Sprawdź kolejną stronę lub skontaktuj się ze sprzedawcą.'],
        ],
        'footer' => ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__card-footer']],
          'note' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => 'Plik CSV zawiera pełny cennik Twojej grupy, niezależnie od wybranej strony.'],
          'pager' => ['#type' => 'pager'],
        ],
      ],
    ];
  }

  public function csv(Request $request): Response {
    $headers = CustomerPrices::headers();
    if (!$request->isSecure()) {
      return new Response('Wymagane HTTPS.', 403, $headers);
    }
    $authorization = trim((string) $request->headers->get('Authorization', ''));
    // Empty and server-level Basic headers are not customer API credentials.
    // A supplied invalid Bearer key must never fall back to the session here.
    if ($authorization !== '' && !preg_match('/^(?i:Basic)(?:\s|$)/D', $authorization)) {
      $account = preg_match('/^(?i:Bearer) ([a-f0-9]{64})$/D', $authorization, $match) ? CustomerApiKeys::authenticate($match[1]) : NULL;
      if (!$account) {
        return new Response('Nieprawidłowy lub unieważniony klucz API.', 401, $headers + ['WWW-Authenticate' => 'Bearer realm="Customer prices"']);
      }
    }
    else {
      try {
        $account = CustomerPrices::account();
      }
      catch (AccessDeniedHttpException $e) {
        return new Response('Zaloguj się lub użyj klucza API w nagłówku Authorization: Bearer.', 401, $headers + ['WWW-Authenticate' => 'Bearer realm="Customer prices"']);
      }
    }
    return $this->exportFile($request, $account);
  }

  /**
   * Browser download uses the authenticated customer session, never API keys.
   */
  public function download(Request $request): Response {
    $headers = CustomerPrices::headers();
    if (!$request->isSecure()) {
      return new Response('Wymagane HTTPS.', 403, $headers);
    }
    try {
      $account = CustomerPrices::account();
    }
    catch (AccessDeniedHttpException $e) {
      return new Response('Zaloguj się do sklepu i otwórz Wholesaler, aby pobrać swój cennik.', 401, $headers);
    }
    return $this->exportFile($request, $account);
  }

  private function exportFile(Request $request, $account): Response {
    $headers = CustomerPrices::headers();
    $handle = NULL;
    try {
      $store = CustomerPrices::store();
      $sku = trim($request->query->get('sku', ''));
      if (strlen($sku) > 255) {
        return new Response('Zbyt długi filtr SKU.', 400, $headers);
      }
      $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
      $ids = CustomerPrices::query($store, $sku)->range(0, CsvReader::MAX_ROWS + 1)->execute();
      if (count($ids) > CsvReader::MAX_ROWS) {
        return new Response('Limit 10 000 wariantów. Zawęź eksport parametrem sku.', 400, $headers);
      }
      $handle = fopen('php://temp/maxmemory:5242880', 'w+');
      if (!$handle) {
        throw new \RuntimeException('Nie można utworzyć CSV.');
      }
      fwrite($handle, "\xEF\xBB\xBF");
      fputcsv($handle, CustomerPrices::columns(), ';', '"', '');
      // Build before sending, so a failed row cannot produce a partial file.
      foreach (array_chunk($ids, 50) as $chunk) {
        // Native repository retains loaded items; scope that cache to a chunk.
        $repository = clone \Drupal::service('commerce_pricelist.repository');
        $loaded_ids = [];
        foreach ($storage->loadMultiple($chunk) as $variation) {
          if ($row = CustomerPrices::row($variation, $account, $store, $repository, $loaded_ids)) {
            fputcsv($handle, $row, ';', '"', '');
          }
        }
        $storage->resetCache($chunk);
        if ($loaded_ids) {
          \Drupal::entityTypeManager()->getStorage('commerce_pricelist_item')->resetCache(array_keys($loaded_ids));
        }
        unset($repository);
      }
      rewind($handle);
      return new StreamedResponse(static function () use ($handle) {
        fpassthru($handle);
        fclose($handle);
      }, 200, $headers + ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="wholesaler-brutto.csv"']);
    }
    catch (AccessDeniedHttpException $e) {
      if (is_resource($handle)) { fclose($handle); }
      return new Response($e->getMessage(), 403, $headers);
    }
    catch (\Throwable $e) {
      if (is_resource($handle)) { fclose($handle); }
      \Drupal::logger('hs_stock_csv')->error('Customer feed failed: @message', ['@message' => $e->getMessage()]);
      return new Response('Nie można przygotować cennika. Skontaktuj się ze sprzedawcą.', 409, $headers);
    }
  }

}
