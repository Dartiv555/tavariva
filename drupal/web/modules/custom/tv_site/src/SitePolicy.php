<?php

namespace Drupal\tv_site;

use Drupal\Core\Site\Settings;
use Drupal\Core\Url;
use Drupal\taxonomy\Entity\Term;

final class SitePolicy {
  public static function origin(): string {
    return rtrim(\Drupal::config('tv_site.settings')->get('primary_origin') ?: 'https://tavariva.pl', '/');
  }

  public static function indexable(): bool {
    return Settings::get('tv_site.indexable', FALSE) && \Drupal::request()->getSchemeAndHttpHost() === self::origin();
  }

  public static function privateRoute(): bool {
    $name = \Drupal::routeMatch()->getRouteName() ?? '';
    return \Drupal::service('router.admin_context')->isAdminRoute()
      || str_starts_with($name, 'user.') || str_starts_with(\Drupal::routeMatch()->getRouteObject()?->getPath() ?? '', '/user/') || str_contains($name, 'checkout') || str_contains($name, 'cart')
      || in_array($name, ['tv_support.contact', 'tv_support.withdrawal', 'commerce_payment.notify'], TRUE);
  }

  public static function filtered(): bool {
    $query = \Drupal::request()->query->all();
    foreach ($query as $key => $value) {
      if ((str_starts_with($key, 'facet_') || str_starts_with($key, 'attr_') || str_starts_with($key, 'spec_')) && $value !== '' && $value !== []) { return TRUE; }
    }
    foreach (['search', 'category', 'sort_by', 'sort_order', 'v'] as $key) {
      if (isset($query[$key]) && $query[$key] !== '' && $query[$key] !== 'All') { return TRUE; }
    }
    return FALSE;
  }

  public static function absolute(string $path): string {
    $parts = parse_url($path);
    return self::origin() . '/' . ltrim($parts['path'] ?? $path, '/');
  }

  public static function canonical(): string {
    $match = \Drupal::routeMatch();
    $entity = $match->getParameter('commerce_product') ?? $match->getParameter('taxonomy_term');
    $route = $match->getRouteName();
    if ($entity instanceof \Drupal\Core\Entity\ContentEntityInterface && $entity->hasLinkTemplate('canonical')) {
      $url = $entity->toUrl()->toString();
    }
    elseif ($route === 'view.tavariva_catalog.category' && ($term = Term::load($match->getParameter('arg_0')))) {
      $url = $term->toUrl()->toString();
    }
    elseif ($route === 'view.tavariva_catalog.page_1' || \Drupal::service('path.matcher')->isFrontPage()) {
      $url = Url::fromRoute('<front>')->toString();
    }
    else {
      $url = \Drupal::request()->getPathInfo();
    }
    $canonical = self::absolute($url);
    $page = \Drupal::request()->query->all()['page'] ?? NULL;
    if (($route === 'entity.taxonomy_term.canonical' || str_starts_with($route ?? '', 'view.tavariva_catalog.')) && is_string($page) && preg_match('/^[0-9]+$/D', $page) && (int) $page > 0) {
      $canonical .= '?page=' . (int) $page;
    }
    return $canonical;
  }

  public static function summary(string $value): string {
    $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    return \Drupal\Component\Utility\Unicode::truncate($plain, 160, TRUE, TRUE);
  }
}
