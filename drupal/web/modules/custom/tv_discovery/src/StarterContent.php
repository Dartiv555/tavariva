<?php

namespace Drupal\tv_discovery;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\node\Entity\Node;
use Drupal\tv_merchandising\Products;

/** Initial editable articles and a modest, diverse editorial selection. */
final class StarterContent {
  public static function install(): void {
    $cache = new CacheableMetadata();
    $products = \Drupal::entityTypeManager()->getStorage('commerce_product');
    $selected = [];
    foreach (['Dzbanki filtrujące', 'Systemy odwróconej osmozy', 'Zmiękczacze wody', 'Wkłady filtrujące', 'Złączki i akcesoria RO', 'Narzędzia i sprzęt serwisowy'] as $name) {
      $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'tv_categories', 'name' => $name]);
      if (!$term = reset($terms)) continue;
      $ids = $products->getQuery()->accessCheck(FALSE)->condition('type', 'default')->condition('status', 1)->condition('field_categories.target_id', $term->id())->condition('variations.entity.status', 1)->condition('variations.entity.field_stock_quantity', 0, '>')->sort('product_id')->range(0, 12)->execute();
      foreach ($products->loadMultiple($ids) as $product) if ($data = Products::data($product, $cache)) { $selected[$name] = $product; break; }
    }
    $existing = $products->getQuery()->accessCheck(FALSE)->condition('field_is_recommended', 1)->count()->execute();
    if (!$existing) foreach ($selected as $product) $product->set('field_is_recommended', TRUE)->save();

    $pair = [];
    foreach (['hydrostrefa-J.Shmidt 500 W', 'hydrostrefa-Provence WH'] as $sku) {
      $variants = \Drupal::entityTypeManager()->getStorage('commerce_product_variation')->loadByProperties(['sku' => $sku]);
      $variant = reset($variants);
      if ($variant instanceof ProductVariation && ($product = $variant->getProduct()) && Products::data($product, $cache, FALSE)) $pair[] = $product;
    }
    if (count($pair) === 2) self::article('comparison-pitchers', 'J.Shmidt 500 czy Provence? Porównanie dzbanków', 'comparison', '/porownania/jshmidt-500-czy-provence', 'Dwa dzbanki z naszej oferty w jednym zestawieniu. Sprawdź aktualne ceny i dostępne parametry, zanim wybierzesz model do swojej kuchni.', '<h2>Od czego zacząć wybór dzbanka?</h2><p>Porównanie warto rozpocząć od sposobu codziennego korzystania. Sprawdź, ile miejsca masz na blacie lub w lodówce, jak często przygotowujesz wodę i jaki wkład pasuje do wybranego modelu. Sama cena urządzenia nie mówi jeszcze, jaki będzie koszt jego eksploatacji.</p><h2>Co sprawdzić przed zakupem?</h2><ul><li>Pojemność i wymiary podane przez producenta.</li><li>Dokładne oznaczenie kompatybilnego wkładu oraz jego dostępność.</li><li>Zalecany sposób użytkowania, czyszczenia i wymiany wkładu.</li><li>Rzeczywistą zawartość zestawu i koszt dalszej eksploatacji.</li></ul><h2>Jak czytać tabelę?</h2><p>Poniżej zestawiamy informacje zapisane w katalogu dla produktów J.Shmidt 500 i Provence. Ceny i dostępność aktualizują się wraz z ofertą. Brak danych nie oznacza braku danej cechy. Jeżeli parametr ma znaczenie dla Twojego wyboru, sprawdź dokumentację konkretnego modelu lub zapytaj nas przed zakupem.</p><h2>Który wybrać?</h2><p>Wybierz model, którego potwierdzone parametry, rozmiar i wymagania eksploatacyjne odpowiadają Twoim potrzebom. Nie wskazujemy zwycięzcy na podstawie samej ceny. Otwórz kartę produktu, aby sprawdzić pełny opis i wybrany wariant.</p>', $pair);
    self::article('guide-cartridges', 'Jak dobrać wkład do filtra? Sprawdź model, wymiary i przyłącza', 'guide', '/poradniki/jak-dobrac-wklad-do-filtra', 'Zanim dodasz wkład do koszyka, sprawdź oznaczenie urządzenia i wymagania producenta. Kilka prostych kroków pomoże uniknąć nietrafionego zakupu.', '<h2>1. Zacznij od oznaczenia urządzenia</h2><p>Odczytaj pełną nazwę i model filtra albo korpusu. W razie potrzeby zrób zdjęcie etykiety oraz starego wkładu. Podobny wygląd dwóch elementów nie potwierdza ich zamienności.</p><h2>2. Porównaj wymiary i sposób montażu</h2><p>Sprawdź długość, średnicę, rodzaj uszczelnienia i mocowanie. Dla elementów z przyłączami zweryfikuj rozmiar oraz typ połączenia. Jeśli opis nie zawiera potrzebnej informacji, zapytaj przed zamówieniem.</p><h2>3. Dobierz przeznaczenie wkładu</h2><p>Wkłady mogą pełnić różne funkcje w instalacji. O wyborze powinny decydować wymagania urządzenia, warunki pracy i informacje producenta. Przy doborze uzdatniania wody znaczenie mogą mieć także wyniki jej badania; sam wygląd wody nie zastępuje odpowiedniej oceny.</p><h2>4. Sprawdź zasady eksploatacji</h2><p>Zapoznaj się z zaleceniami dotyczącymi wymiany, płukania i użytkowania. Czas pracy zależy od konkretnego produktu oraz warunków jego stosowania. Nie przenoś zaleceń jednego modelu na inny.</p><h2>Potrzebujesz pomocy?</h2><p>Napisz do nas przez formularz kontaktowy i podaj oznaczenie urządzenia. Produkty pokazane poniżej są propozycjami z katalogu, a nie potwierdzeniem zgodności z każdym filtrem.</p>', isset($selected['Wkłady filtrujące']) ? [$selected['Wkłady filtrujące']] : []);
  }

  private static function article(string $key, string $title, string $kind, string $alias, string $intro, string $body, array $products): void {
    $known = \Drupal::state()->get('tv_discovery.starter_articles', []);
    if (!empty($known[$key]) && Node::load($known[$key])) return;
    $path = \Drupal::service('path_alias.manager')->getPathByAlias($alias, 'pl');
    if ($path !== $alias) return;
    $node = Node::create(['type' => 'tv_article', 'title' => $title, 'langcode' => 'pl', 'status' => TRUE, 'uid' => 1, 'body' => ['value' => $body, 'format' => 'basic_html'], 'field_article_kind' => $kind, 'field_article_intro' => $intro, 'field_article_products' => array_map(static fn($product) => ['target_id' => $product->id()], $products), 'path' => ['alias' => $alias, 'pathauto' => 0]]);
    if ($products && ($data = Products::data(reset($products), new CacheableMetadata(), FALSE))) $node->set('field_article_image', $data['media_id']);
    $node->setRevisionLogMessage('Pierwszy edytowalny wpis Tavariva.');
    $node->save();
    $known[$key] = (int) $node->id();
    \Drupal::state()->set('tv_discovery.starter_articles', $known);
  }
}
