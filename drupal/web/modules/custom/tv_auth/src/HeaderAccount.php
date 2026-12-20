<?php
namespace Drupal\tv_auth;

use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\Url;

/** Lazy account navigation keeps personalized content outside public page caches. */
final class HeaderAccount implements TrustedCallbackInterface {
  public static function trustedCallbacks(): array { return ['build']; }
  public function build(): array {
    $account = \Drupal::currentUser();
    $definitions = $account->isAuthenticated() ? [
      'entity.user.canonical' => t('Panel mojego konta'), 'view.commerce_user_orders.order_page' => t('Moje zamówienia'),
      'commerce_order.address_book.overview' => t('Moje adresy'), 'entity.commerce_payment_method.collection' => t('Metody płatności'),
      'entity.user.edit_form' => t('Dane i ustawienia'), 'user.logout.confirm' => t('Wyloguj się'),
    ] : ['user.login' => t('Zaloguj się'), 'user.register' => t('Załóż konto'), 'user.pass' => t('Nie pamiętam hasła')];
    $links = [];
    foreach ($definitions as $route => $label) {
      $url = Url::fromRoute($route, str_starts_with($route, 'user.') ? [] : ['user' => $account->id()]);
      if (!$url->access()) { continue; }
      $links[] = ['#type' => 'link', '#title' => $label, '#url' => $url, '#attributes' => !$account->isAuthenticated() ? ['data-tv-auth-open' => '', 'aria-haspopup' => 'dialog'] : []];
    }
    return ['#theme' => 'tv_header_account', '#links' => $links, '#signed_in' => $account->isAuthenticated(), '#cache' => ['max-age' => 0, 'contexts' => ['user', 'user.permissions']]];
  }
}
