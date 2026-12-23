<?php

namespace Drupal\tv_support\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class InformationController extends ControllerBase {
  public function withdrawalTemplate(): \Drupal\Core\Cache\CacheableResponse {
    $seller = $this->config('tv_support.settings');
    $text = "WZÓR FORMULARZA ODSTĄPIENIA OD UMOWY\nWypełnij i odeślij tylko wtedy, gdy chcesz odstąpić od umowy.\n\nAdresat: " . $seller->get('seller_name') . "\nNIP: " . $seller->get('nip') . "\nAdres: " . ($seller->get('address') ?: '[do uzupełnienia]') . "\nE-mail: " . ($seller->get('email') ?: '[do uzupełnienia]') . "\n\nJa/My niniejszym informuję/informujemy o moim/naszym odstąpieniu od umowy sprzedaży następujących towarów:\n................................................................\n\nNumer zamówienia (jeśli znany): ................................\nData zawarcia umowy/otrzymania towaru: ........................\nImię i nazwisko konsumenta/konsumentów: .......................\nAdres konsumenta/konsumentów: ................................\nData: .......................................................\nPodpis (tylko jeśli formularz jest przesyłany na papierze):\n............................................................\n";
    $response = new \Drupal\Core\Cache\CacheableResponse($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="odstapienie-od-umowy-tavariva.txt"']);
    $response->addCacheableDependency($seller);
    return $response;
  }
  public function title(string $page): string {
    return $this->config('tv_support.pages')->get('pages.' . $page . '.title') ?? 'Informacje';
  }

  public function page(string $page) {
    if (\Drupal::moduleHandler()->moduleExists('tv_content')) {
      $node = \Drupal\tv_support\InformationPages::node($page);
      if (!$node || !$node->isPublished() || !$node->access('view')) throw new NotFoundHttpException();
      $response = new \Drupal\Core\Cache\CacheableRedirectResponse($node->toUrl()->toString(), 301);
      $response->addCacheableDependency($node);
      return $response;
    }
    $data = $this->config('tv_support.pages')->get('pages.' . $page);
    if (!$data) { throw new NotFoundHttpException(); }
    $seller = $this->config('tv_support.settings');
    $build = ['#attributes' => ['class' => ['tv-information']], '#type' => 'container', '#cache' => ['tags' => ['config:tv_support.pages', 'config:tv_support.settings']]];
    $build['seller_panel'] = \Drupal\tv_support\SellerDetails::build() + ['#weight' => -20];
    $build['body'] = ['#type' => 'processed_text', '#text' => $data['body'], '#format' => 'basic_html'];
    if (in_array($page, ['zwroty-i-reklamacje', 'regulamin'])) {
      $build['withdrawal'] = ['#type' => 'link', '#title' => 'Otwórz formularz odstąpienia od umowy', '#url' => Url::fromRoute('tv_support.withdrawal'), '#attributes' => ['class' => ['tv-service-link']]];
    }
    if ($page === 'cookies') {
      $build['preferences'] = ['#type' => 'html_tag', '#tag' => 'button', '#value' => 'Zmień ustawienia cookies', '#attributes' => ['type' => 'button', 'data-tv-consent-settings' => '', 'class' => ['tv-service-link']]];
    }
    $build['contact'] = ['#type' => 'link', '#title' => 'Kontakt z obsługą klienta', '#url' => Url::fromRoute('tv_support.contact'), '#attributes' => ['class' => ['tv-service-link']]];
    return $build;
  }
}
