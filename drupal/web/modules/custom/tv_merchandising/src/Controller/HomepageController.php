<?php

namespace Drupal\tv_merchandising\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\tv_merchandising\Products;

/** A bounded, cacheable homepage using public products and real stock. */
final class HomepageController extends ControllerBase {
  public function build(): array {
    $cache = (new CacheableMetadata())
      ->addCacheTags(['commerce_product_list', 'commerce_product_variation_list', 'taxonomy_term_list:tv_categories', 'media_list'])
      ->addCacheContexts(['languages:language_interface', 'url.site'])
      ->setCacheMaxAge(900);
    $query = \Drupal::database()->select('commerce_product__field_categories', 'c');
    $query->join('commerce_product_field_data', 'p', 'p.product_id = c.entity_id AND p.langcode = c.langcode');
    $query->fields('c', ['field_categories_target_id'])->condition('p.status', 1)->condition('p.type', 'default')->condition('c.deleted', 0)->groupBy('c.field_categories_target_id');
    $query->addExpression('COUNT(DISTINCT p.product_id)', 'products');
    $counts = $query->execute()->fetchAllKeyed();
    $departments = [
      'Dzbanki filtrujące' => ['Na kuchennym blacie', 'dzbanki'],
      'Wkłady do dzbanków' => ['Codzienna wymiana', 'wklady'],
      'Systemy odwróconej osmozy' => ['Filtracja pod zlewem', 'osmoza'],
      'Zmiękczacze wody' => ['Rozwiązania dla domu', 'zmiekczacze'],
      'Filtry mechaniczne' => ['Pierwszy etap filtracji', 'filtry'],
      'Złączki i akcesoria RO' => ['Dopracuj swoją instalację', 'akcesoria'],
      'Sterylizatory UV' => ['Rozwiązania do instalacji', 'uv'],
      'Narzędzia i sprzęt serwisowy' => ['Do montażu i serwisu', 'narzedzia'],
      'Baterie i wylewki' => ['Przy Twoim zlewie', 'baterie'],
      'Złoża filtracyjne' => ['Eksploatacja urządzeń', 'zloza'],
      'Filtry przenośne' => ['Na wyjazd i w teren', 'podroz'],
    ];
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'tv_categories', 'name' => array_keys($departments)]);
    $byName = [];
    foreach ($terms as $term) {
      $access = $term->access('view', new AnonymousUserSession(), TRUE);
      $cache->addCacheableDependency($term)->addCacheableDependency($access);
      if ($term->isPublished() && $access->isAllowed() && !empty($counts[$term->id()])) {
        $byName[$term->label()] = $term;
      }
    }
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product');
    $categories = [];
    $selected = [];
    foreach ($departments as $name => [$description, $key]) {
      if (count($selected) >= 8) break;
      if (!isset($byName[$name])) continue;
      $term = $byName[$name];
      $ids = $this->candidates((int) $term->id());
      $cover = NULL;
      foreach ($storage->loadMultiple($ids) as $product) {
        if ($data = Products::data($product, $cache)) {
          $cover ??= $data;
          $data['category'] = $name;
          $data['category_url'] = $term->toUrl();
          $selected[$product->id()] = $data;
          break;
        }
      }
      if (count($categories) < 6) $categories[] = ['name' => $name, 'description' => $description, 'key' => $key, 'count' => (int) $counts[$term->id()], 'url' => $term->toUrl(), 'image' => $cover['image'] ?? NULL];
    }
    // At most eight candidates per department plus sixteen fallback products.
    foreach ($storage->loadMultiple($this->candidates()) as $product) {
      if (count($selected) >= 8) break;
      if (isset($selected[$product->id()])) continue;
      if ($data = Products::data($product, $cache)) {
        $data['category'] = 'Wybrane dla Ciebie';
        foreach ($product->get('field_categories')->referencedEntities() as $term) {
          $cache->addCacheableDependency($term);
          if ($term->isPublished() && $term->access('view', new AnonymousUserSession())) {
            $data['category'] = $term->label();
            $data['category_url'] = $term->toUrl();
            break;
          }
        }
        if (!in_array($data['category'], array_column($selected, 'category'), TRUE)) $selected[$product->id()] = $data;
      }
    }
    $products = array_values($selected);
    $byCategory = array_column($products, NULL, 'category');
    $offers = [];
    foreach ([
      ['Dzbanki filtrujące', 'Do Twojej kuchni', 'Mała zmiana na co dzień.', 'Sprawdź dzbanek do codziennego użytku i dobierz pasujące wkłady.', 'kitchen'],
      ['Zmiękczacze wody', 'Dla całej instalacji', 'Pomyśl o całym domu.', 'Porównaj urządzenia i wybierz parametry odpowiednie do swojej instalacji.', 'home'],
      ['Narzędzia i sprzęt serwisowy', 'Montaż i serwis', 'Dobrze mieć je pod ręką.', 'Zobacz narzędzia przydatne podczas montażu i obsługi instalacji.', 'tools'],
    ] as [$category, $label, $title, $description, $key]) {
      if (isset($byCategory[$category])) $offers[] = ['product' => $byCategory[$category], 'label' => $label, 'title' => $title, 'description' => $description, 'key' => $key];
    }
    if (count($offers) < 3 && isset($byCategory['Wkłady do dzbanków'])) {
      $offers[] = ['product' => $byCategory['Wkłady do dzbanków'], 'label' => 'Wymiana i eksploatacja', 'title' => 'Czas na nowy wkład?', 'description' => 'Sprawdź zgodność z dzbankiem i wybierz wkład do swojego modelu.', 'key' => 'replacement'];
    }
    $build = [
      '#theme' => 'tv_storefront_home',
      '#hero' => $products[0] ?? NULL,
      '#categories' => $categories,
      '#products' => $products,
      '#offers' => $offers,
      '#attached' => ['library' => ['tavariva_them/homepage']],
    ];
    $cache->applyTo($build);
    return $build;
  }

  private function candidates(int $category = 0): array {
    $query = \Drupal::entityTypeManager()->getStorage('commerce_product')->getQuery()
      ->accessCheck(FALSE)->condition('status', 1)->condition('type', 'default')
      ->condition('variations.entity.status', 1)
      ->condition('variations.entity.field_stock_quantity', 0, '>')
      ->sort('product_id')->range(0, $category ? 8 : 16);
    if ($category) $query->condition('field_categories.target_id', $category);
    return $query->execute();
  }
}
