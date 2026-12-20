# Tavariva Catalog Facets 1.1.0

Przycisk filtrów znajduje się po prawej stronie nad produktami. W jednym rozwijanym panelu są wyszukiwanie, kategoria, parametry oraz przyciski zastosowania i czyszczenia. Zmiana cechy lub kategorii odświeża wyniki i wartości faset przez AJAX; tekst wyszukiwania ma opóźnienie 450 ms. Otwarty panel, fokus i adres filtrów są zachowane. Dostępny jest reset, historia Wstecz/Dalej, ponowienie po błędzie oraz formularz GET bez JavaScriptu. Układ wymaga aktualnego motywu Tavariva 1.6.0. Po podmianie plików przebuduj cache.

Filtrowanie danych technicznych konkretnych wariantów przez Search API, Facets Exposed Filters i Better Exposed Filters. Rozszerzenie wymaga istniejącego katalogu Tavariva (`tv_catalog`, typ produktu i wariantu `default`, widok `tavariva_catalog`) oraz aktualnego motywu `tavariva_them`.

Zależności Composer: `drupal/facets:^3.0`, `drupal/better_exposed_filters:^8.0`, Search API z backendem Database. Włącz `tv_catalog_facets`, następnie zindeksuj najpierw `tv_variant_filters`, potem `tv_faceted_products`. Pole parametrów wariantu ma nazwę `field_variant_facts`. Ustawienia: `/admin/commerce/config/tavariva-facets`, wymagane uprawnienie `administer search_api`.

Backend rozszerza Search API Database o korelację wariantów: wszystkie wybrane cechy i SKU muszą pasować do tego samego publicznego wariantu. Wyniki i liczniki liczą produkty. Parametry wariantu zastępują wspólne parametry produktu o tej samej nazwie. Jednostki są częścią wartości filtra; nie są przeliczane. Widok obsługuje checkboxy, OR wewnątrz filtra i AND między filtrami oraz stronicowanie.

Sprawdzone środowisko: Drupal 11.5.1, Commerce 3.4, PHP 8.4, SQLite, Facets 3.0.7, Better Exposed Filters 8.0.1. Oficjalny Facets 3.0.7 nie deklaruje Drupal 12, dlatego tej funkcji nie włączono w laboratorium Drupal 12. Deklaracja `^12` własnego kodu nie oznacza dostępności zgodnych zależności.

MySQL/PostgreSQL i duże obciążenia wymagają osobnych testów. Migracja na Solr wymaga osobnego adaptera korelacji wariantów. Zapewnij cron oraz indeksowanie po importach. Nowe nazwy parametrów/atrybuty wymagają aktualizacji ustawień i przebudowy indeksów. Szczegóły instalacji, testów i skryptów są w `FACETS.md` w katalogu głównym projektu.
