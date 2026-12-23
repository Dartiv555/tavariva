<?php

namespace Drupal\tv_menu;

/** Present enabled native category links as compact shopping departments. */
final class CatalogPresentation {
  private static function index(array $items): array {
    $result = [];
    foreach ($items as $item) {
      $result[(string) $item['title']] ??= $item;
      $result += self::index($item['below'] ?? []);
    }
    return $result;
  }

  public static function arrange(array $items): array {
    $index = self::index($items);
    $definitions = [
      'Uzdatnianie wody' => ['Filtry i uzdatnianie', 'Urządzenia, wkłady i części do Twojej instalacji.', 'Droplet', [
        'Filtry i urządzenia' => ['Zmiękczacze wody', 'Odżelaziacze i odmanganiacze', 'Stacje wielofunkcyjne', 'Filtry węglowe', 'Korpusy filtrów', 'Filtry mechaniczne', 'Sterylizatory UV'],
        'Wkłady i eksploatacja' => ['Wkłady filtrujące', 'Wkłady Cintropur', 'Membrany osmotyczne', 'Złoża filtracyjne', 'Sól i środki eksploatacyjne', 'Promienniki i osłony UV', 'Akcesoria do lamp UV'],
        'Części i osprzęt' => [],
      ]],
      'Wyposażenie kuchni' => ['Woda w kuchni', 'Dzbanki, wymienne wkłady i filtracja przy kranie.', 'Coffee', [
        'Dzbanki i wkłady' => ['Dzbanki filtrujące', 'Wkłady do dzbanków', 'Butelki filtrujące'],
        'Pod zlewem i przy kranie' => [],
      ]],
      'Instalacje hydrauliczne' => ['Montaż i akcesoria', 'Przewody, połączenia i wyposażenie instalacji wodnej.', 'Wrench', [
        'Połączenia i przewody' => ['Rury PE', 'Złączki PE', 'Przyłącza elastyczne'],
        'Osprzęt instalacyjny' => [],
      ]],
      'Pomiary i warsztat' => ['Narzędzia i pomiary', 'Wyposażenie do montażu, pomiarów i serwisu.', 'Briefcase', ['Do warsztatu i serwisu' => []]],
      'Turystyka i biwak' => ['Filtracja w podróży', 'Przenośne rozwiązania na wyjazd i w teren.', 'Bike', ['Na wyjazd' => []]],
    ];
    $arranged = [];
    $promoted = [];
    foreach ($definitions as $source => [$title, $description, $icon, $buckets]) {
      if (!isset($index[$source])) continue;
      $item = $index[$source];
      $promoted[$item['original_link']->getPluginId()] = TRUE;
      $groups = array_fill_keys(array_keys($buckets), []);
      $last = array_key_last($groups);
      foreach ($item['below'] ?? [] as $child) {
        $bucket = $last;
        foreach ($buckets as $name => $names) {
          if (in_array((string) $child['title'], $names, TRUE)) { $bucket = $name; break; }
        }
        $groups[$bucket][] = $child;
      }
      $item['title'] = $title;
      $item['design'] = ['iconName' => $icon, 'shortDesc' => $description];
      $item['below'] = [];
      foreach ($groups as $heading => $children) {
        $ranking = array_flip($buckets[$heading]);
        usort($children, static fn(array $a, array $b) => ($ranking[(string) $a['title']] ?? PHP_INT_MAX) <=> ($ranking[(string) $b['title']] ?? PHP_INT_MAX));
        if ($children) $item['below'][] = ['title' => $heading, 'url' => NULL, 'below' => $children];
      }
      $arranged[] = $item;
    }
    // Future stocked departments retain their native hierarchy and access rules.
    $prune = static function (array $nodes) use (&$prune, $promoted): array {
      $remaining = [];
      foreach ($nodes as $node) {
        if (isset($promoted[$node['original_link']->getPluginId()])) continue;
        if ($node['below']) {
          $node['below'] = $prune($node['below']);
          if (!$node['below']) continue;
        }
        $remaining[] = $node;
      }
      return $remaining;
    };
    return array_merge($arranged, $prune($items));
  }

  public static function shortcuts(array $items): array {
    $index = self::index($items);
    $shortcuts = [];
    foreach (['Dzbanki filtrujące' => 'Dzbanki', 'Systemy odwróconej osmozy' => 'Odwrócona osmoza', 'Zmiękczacze wody' => 'Zmiękczacze', 'Wkłady filtrujące' => 'Wkłady do filtrów', 'Złączki i akcesoria RO' => 'Akcesoria RO'] as $name => $label) {
      if (isset($index[$name])) $shortcuts[] = ['title' => $label, 'url' => $index[$name]['url']];
    }
    return $shortcuts;
  }
}
