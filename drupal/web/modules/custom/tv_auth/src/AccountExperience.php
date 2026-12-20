<?php
namespace Drupal\tv_auth;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;
use Drupal\user\UserInterface;

/** Presentation of the signed-in customer's own account, using native access. */
final class AccountExperience {
  public static function account(): ?UserInterface {
    $current = \Drupal::currentUser();
    $match = \Drupal::routeMatch();
    if (!$current->isAuthenticated() || !str_starts_with($match->getRouteObject()?->getPath() ?? '', '/user/') || \Drupal::request()->attributes->has('exception')) { return NULL; }
    $account = $match->getParameter('user');
    if (!$account instanceof UserInterface && is_scalar($account) && (string) $account === (string) $current->id()) { $account = \Drupal\user\Entity\User::load($account); }
    return $account instanceof UserInterface && (string) $account->id() === (string) $current->id()
      && \Drupal::theme()->getActiveTheme()->getName() === 'tavariva_them' ? $account : NULL;
  }

  public static function section(): string {
    $route = \Drupal::routeMatch()->getRouteName() ?? '';
    if (str_starts_with($route, 'tv_service_forms.')) { return 'cases'; }
    if (str_starts_with($route, 'commerce_order.address_book.')) { return 'addresses'; }
    if (str_contains($route, 'payment_method')) { return 'payments'; }
    if ($route === 'view.commerce_user_orders.order_page' || $route === 'entity.commerce_order.user_view') { return 'orders'; }
    return $route === 'entity.user.canonical' ? 'overview' : 'settings';
  }

  public static function preprocess(array &$variables): void {
    if (!$account = self::account()) { return; }
    $route = \Drupal::routeMatch()->getRouteName();
    $section = self::section();
    $labels = ['overview' => t('Moje konto'), 'orders' => t('Moje zamówienia'), 'addresses' => t('Moje adresy'), 'payments' => t('Metody płatności'), 'settings' => t('Dane i ustawienia'), 'cases' => t('Zwroty i reklamacje')];
    $descriptions = ['overview' => t('Wszystko, czego potrzebujesz po zakupie, w jednym miejscu.'), 'orders' => t('Sprawdź historię zakupów, status i szczegóły swoich zamówień.'), 'addresses' => t('Zapisz adresy, aby wygodniej uzupełniać kolejne zamówienia.'), 'payments' => t('Zarządzaj zapisanymi metodami płatności. Sposób zapłaty za nowe zamówienie wybierzesz w koszyku.'), 'settings' => t('Zaktualizuj dane logowania, hasło i preferencje konta.'), 'cases' => t('Sprawdź status zwrotu lub reklamacji i historię obsługi zgłoszenia.')];
    $variables['tv_account'] = ['name' => $account->getDisplayName(), 'initial' => mb_strtoupper(mb_substr($account->getDisplayName(), 0, 1)), 'title' => $labels[$section], 'description' => $descriptions[$section], 'section' => $section];
    $variables['tv_account']['title'] = match ($route) {
      'commerce_order.address_book.add_form' => t('Dodaj nowy adres'), 'commerce_order.address_book.edit_form' => t('Edytuj adres'),
      'commerce_order.address_book.delete_form' => t('Usuń adres'), 'entity.commerce_payment_method.add_form' => t('Dodaj metodę płatności'),
      'entity.commerce_order.user_view' => t('Szczegóły zamówienia'), default => $labels[$section],
    };
    $cache = (new CacheableMetadata())->setCacheMaxAge(0)->addCacheContexts(['user', 'route', 'user.permissions'])->addCacheableDependency($account);
    // Keep every accessible native tab, including tabs provided by other modules.
    $tasks = \Drupal::service('plugin.manager.menu.local_task')->getLocalTasks('entity.user.canonical', 0);
    $cache = $cache->merge($tasks['cacheability']);
    $navigation = [];
    foreach ($tasks['tabs'] as $task) {
      $url = $task['#link']['url'];
      $access = $url->access(NULL, TRUE);
      $cache->addCacheableDependency($access);
      if (!$access->isAllowed()) { continue; }
      $target = $url->getRouteName();
      $key = match ($target) {
        'entity.user.canonical' => 'overview', 'view.commerce_user_orders.order_page' => 'orders',
        'commerce_order.address_book.overview' => 'addresses', 'entity.commerce_payment_method.collection' => 'payments',
        'entity.user.edit_form' => 'settings', default => $target,
      };
      $attributes = ['class' => ['tv-account-nav__link']];
      if ($key === $section || $target === $route) { $attributes['aria-current'] = 'page'; }
      $navigation[$key] = ['#type' => 'link', '#title' => $labels[$key] ?? $task['#link']['title'], '#url' => $url, '#attributes' => $attributes, '#weight' => array_search($key, array_keys($labels)) !== FALSE ? array_search($key, array_keys($labels)) : 10];
    }
    $cache->applyTo($navigation);
    $variables['tv_account_navigation'] = $navigation;
    $variables['tv_account_logout'] = ['#type' => 'link', '#title' => t('Wyloguj się'), '#url' => Url::fromRoute('user.logout.confirm'), '#attributes' => ['class' => ['tv-account-nav__logout']]];
    unset($variables['page']['breadcrumb'], $variables['page']['content']['tavariva_them_title'], $variables['page']['content']['tavariva_them_tabs']);
    if ($route === 'entity.user.canonical') {
      $storage = \Drupal::entityTypeManager()->getStorage('commerce_order');
      $query = $storage->getQuery()->accessCheck(TRUE)->condition('uid', $account->id())->condition('state', 'draft', '<>');
      $total = (clone $query)->count()->execute();
      $ids = $query->sort('placed', 'DESC')->sort('order_id', 'DESC')->range(0, 3)->execute();
      $orders = [];
      foreach ($storage->loadMultiple($ids) as $order) {
        $url = Url::fromRoute('entity.commerce_order.user_view', ['user' => $account->id(), 'commerce_order' => $order->id()]);
        if (!$order->access('view') || !$url->access()) { continue; }
        $orders[] = ['number' => $order->getOrderNumber() ?: $order->id(), 'date' => $order->getPlacedTime() ? \Drupal::service('date.formatter')->format($order->getPlacedTime(), 'custom', 'd.m.Y') : '', 'status' => self::state($order), 'total' => $order->getTotalPrice(), 'url' => $url];
      }
      $variables['page']['content'] = ['account_dashboard' => ['#theme' => 'tv_account_dashboard', '#summary' => ['name' => $account->getDisplayName(), 'email' => $account->getEmail(), 'since' => \Drupal::service('date.formatter')->format($account->getCreatedTime(), 'custom', 'd.m.Y'), 'orders_count' => $total, 'orders' => $orders, 'user_id' => $account->id(), 'links' => $navigation]]];
    }
    $assets = ['#attached' => ['library' => ['tv_auth/account']]];
    $cache->applyTo($assets);
    $variables['page']['content']['tv_account_assets'] = $assets;
  }

  public static function state($order): string {
    return match ($order->getState()->getId()) {
      'draft' => (string) t('W przygotowaniu'), 'completed' => (string) t('Zakończone'), 'canceled', 'cancelled' => (string) t('Anulowane'),
      'fulfillment' => (string) t('W realizacji'), 'validation' => (string) t('Weryfikacja'), default => (string) $order->getState()->getLabel(),
    };
  }
}
