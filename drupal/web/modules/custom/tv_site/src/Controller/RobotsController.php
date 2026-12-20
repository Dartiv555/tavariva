<?php

namespace Drupal\tv_site\Controller;

use Drupal\Core\Cache\CacheableResponse;
use Drupal\tv_site\SitePolicy;

final class RobotsController {
  public function view(): CacheableResponse {
    $text = SitePolicy::indexable()
      ? "User-agent: *\nDisallow: /admin/\nDisallow: /user/\nDisallow: /cart\nDisallow: /checkout/\nDisallow: /pl/admin/\nDisallow: /pl/user/\nDisallow: /pl/cart\nDisallow: /pl/checkout/\nSitemap: " . SitePolicy::origin() . "/sitemap.xml\n"
      : "User-agent: *\nDisallow: /\n";
    $response = new CacheableResponse($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    $cache = (new \Drupal\Core\Cache\CacheableMetadata())->setCacheContexts(['url.site'])->setCacheTags(['config:tv_site.settings'])->setCacheMaxAge(300);
    $response->addCacheableDependency($cache);
    return $response;
  }
}
