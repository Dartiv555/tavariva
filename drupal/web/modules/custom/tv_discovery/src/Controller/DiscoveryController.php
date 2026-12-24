<?php

namespace Drupal\tv_discovery\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;
use Drupal\tv_merchandising\Products;

final class DiscoveryController extends ControllerBase {
  public function title(string $section): string {
    return ['porownania' => 'Porównania produktów', 'poradniki' => 'Poradniki zakupowe', 'nowosci' => 'Nowości w katalogu', 'promocje' => 'Promocje', 'polecane' => 'Polecane produkty'][$section];
  }

  private function page(string $section, string $intro, array $cards, CacheableMetadata $cache, string $empty): array {
    $build = ['#theme' => 'tv_discovery_page', '#heading' => $this->title($section), '#intro' => $intro, '#cards' => $cards, '#empty' => $empty, '#pager' => ['#type' => 'pager']];
    $cache->addCacheContexts(['user.permissions', 'languages:language_interface', 'url.site', 'url.query_args:page'])->setCacheMaxAge(900)->applyTo($build);
    return $build;
  }

  public function articles(string $section): array {
    $kind = $section === 'porownania' ? 'comparison' : 'guide';
    $cache = (new CacheableMetadata())->addCacheTags(['node_list:tv_article', 'media_list', 'commerce_product_list', 'commerce_product_variation_list'])->addCacheContexts(['user.node_grants:view']);
    $storage = $this->entityTypeManager()->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(TRUE)->condition('type', 'tv_article')->condition('status', 1)->condition('field_article_kind', $kind)->sort('created', 'DESC')->sort('nid', 'DESC')->pager(9)->execute();
    $cards = [];
    foreach ($storage->loadMultiple($ids) as $node) {
      $cache->addCacheableDependency($node);
      $image = NULL;
      if ($node->get('field_article_image')->access('view') && ($mid = $node->get('field_article_image')->target_id)) $image = Products::media((int) $mid, $cache);
      if (!$image && $node->get('field_article_products')->access('view')) foreach ($node->get('field_article_products')->referencedEntities() as $product) if ($data = Products::data($product, $cache)) { $image = ['url' => $data['image']]; break; }
      $cards[] = ['type' => 'article', 'data' => ['title' => $node->label(), 'url' => $node->toUrl(), 'description' => $node->get('field_article_intro')->access('view') ? $node->get('field_article_intro')->value : '', 'image' => $image['url'] ?? '', 'kind' => $kind === 'comparison' ? t('Porównanie') : t('Poradnik')]];
    }
    $build = $this->page($section, $kind === 'comparison' ? 'Zestaw ceny i zapisane parametry. Sprawdź różnice przed zakupem.' : 'Wybieraj świadomie: praktyczne wskazówki, dobór wkładów i przygotowanie do zakupu.', $cards, $cache, 'Przygotowujemy kolejne materiały. Zajrzyj do katalogu i sprawdź dostępne produkty.');
    $url = Url::fromRoute('node.add', ['node_type' => 'tv_article']);
    if ($url->access()) $build['#admin_link'] = ['#type' => 'link', '#title' => t('Dodaj poradnik lub porównanie'), '#url' => $url, '#attributes' => ['class' => ['tv-button']]];
    return $build;
  }

  public function collection(string $section): array {
    $cache = (new CacheableMetadata())->addCacheTags(['commerce_product_list', 'commerce_product_variation_list', 'media_list']);
    $storage = $this->entityTypeManager()->getStorage('commerce_product');
    $query = $storage->getQuery()->accessCheck(TRUE)->condition('type', 'default')->condition('status', 1)->condition('variations.entity.status', 1)->condition('variations.entity.field_stock_quantity', 0, '>');
    if ($section === 'nowosci') $query->condition($query->orConditionGroup()->condition('created', time() - 30 * 86400, '>=')->condition('field_is_new', 1));
    else $query->condition($section === 'promocje' ? 'field_is_promotion' : 'field_is_recommended', 1);
    $ids = $query->sort('created', 'DESC')->sort('product_id', 'DESC')->pager(16)->execute();
    $cards = [];
    foreach ($storage->loadMultiple($ids) as $product) if ($data = Products::data($product, $cache)) $cards[] = ['type' => 'product', 'data' => $data];
    $intros = ['nowosci' => 'Poznaj produkty dodane w ostatnich 30 dniach oraz pozycje wyróżnione jako nowości.', 'promocje' => 'Aktualnie wyróżnione oferty promocyjne. Szczegóły cen i warunków znajdziesz na karcie produktu.', 'polecane' => 'Wybrane przez nas produkty z różnych działów. Sprawdź dostępność i dobierz rozwiązanie do swoich potrzeb.'];
    return $this->page($section, $intros[$section], $cards, $cache, $section === 'promocje' ? 'Aktualnie nie ma opublikowanych ofert w tym dziale. Sprawdź polecane produkty lub zajrzyj do pełnego katalogu.' : 'Wkrótce pojawią się tu kolejne propozycje. Zobacz dostępne produkty w katalogu.');
  }
}
