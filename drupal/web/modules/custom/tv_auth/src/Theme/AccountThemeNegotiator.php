<?php
namespace Drupal\tv_auth\Theme;

use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Theme\ThemeNegotiatorInterface;
use Drupal\user\UserInterface;

/** Use the storefront for own-account pages, including administrators. */
final class AccountThemeNegotiator implements ThemeNegotiatorInterface {
  public function applies(RouteMatchInterface $route_match): bool {
    $account = $route_match->getParameter('user');
    $id = $account instanceof UserInterface ? $account->id() : $account;
    return \Drupal::currentUser()->isAuthenticated() && is_scalar($id)
      && (string) $id === (string) \Drupal::currentUser()->id()
      && str_starts_with($route_match->getRouteObject()?->getPath() ?? '', '/user/');
  }
  public function determineActiveTheme(RouteMatchInterface $route_match): string { return 'tavariva_them'; }
}
