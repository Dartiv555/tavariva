# Filtry techniczne wariantów

Podgląd: http://127.0.0.1:8080/katalog. Ustawienia: http://127.0.0.1:8080/admin/commerce/config/tavariva-facets (uprawnienie `administer search_api`).

Moduł `tv_catalog_facets` korzysta z Search API, Search API Database, Facets 3 / Facets Exposed Filters i Better Exposed Filters. Widok `tavariva_catalog` zachowuje adresy katalogu i kategorii. Filtry obejmują markę, dostępność, czas wysyłki, atrybuty wariantów i wybrane parametry techniczne. Pokazują liczbę pasujących produktów, pozwalają zaznaczyć kilka wartości i działają przez formularz GET również bez JavaScriptu. W obrębie filtra obowiązuje OR, między filtrami AND.

Od wersji 1.1.0 nad produktami, po prawej stronie, znajduje się przycisk **Filtry produktów**. Rozwija jeden panel zawierający wyszukiwanie, kategorię, parametry i przyciski zastosowania oraz czyszczenia filtrów. Produkty zajmują pełną szerokość. Zaznaczenie wartości albo kategorii odświeża przez AJAX listę produktów, dostępne wartości i liczniki; wpisywanie tekstu ma opóźnienie 450 ms. Otwarcie panelu i grup, fokus oraz pozycja przewijania są zachowane. Adres można skopiować lub odtworzyć przez Wstecz/Dalej. Nowa zmiana anuluje oczekiwanie na poprzednią odpowiedź, aby starsze wyniki nie nadpisały aktualnego wyboru. Po błędzie można ponowić próbę lub otworzyć zwykły odnośnik do wyników.

AJAX korzysta z tego samego widoku GET i backendu Search API / Facets, zachowując istniejące uprawnienia, cache i powiązania wariantów. Bez JavaScriptu działa natywny formularz z przyciskiem „Zastosuj filtry”. Aktualizacja plików nie wymaga przebudowy indeksów, tylko cache Drupala.

## Dane i konfiguracja

W edycji wariantu, w zakładce **Dane techniczne**, dostępne jest pole **Parametry techniczne wariantu**: nazwa, wartość i jednostka. Wariant dziedziczy wspólne parametry produktu; wpis o tej samej nazwie zastępuje wspólną wartość. Normalizacja nazw uwzględnia wielkość liter i odstępy. Jednostki są częścią wartości filtra: `100 W` i `100 kW` to różne wartości, bez automatycznych przeliczeń. Dotychczasowe parametry produktu, w tym tabela HTML, są odczytywane bez nadpisywania danych.

W ustawieniach wybierz atrybuty i wpisz nazwy parametrów, po jednej na wiersz (do 12 atrybutów i 20 parametrów). Przycisk odczytu nazw skanuje opublikowany katalog; nowe nazwy parametrów należy następnie zapisać/zweryfikować w ustawieniach. Wartości są pobierane z danych produktów. Parametr „Kolor” jest scalany z atrybutem o tym znaczeniu, aby nie dublować filtra. Pojedynczy filtr pokazuje najwyżej 100 wartości; identyfikatory SKU/EAN wyszukujemy polem tekstowym.

Po zmianie listy filtrów przebuduj oba indeksy, najpierw warianty, potem produkty:

```powershell
./scripts/drush.ps1 php:script scripts/index-catalog-facets.php
```

Zapis ustawień oznacza wszystkie dokumenty do ponownego indeksowania. Zmiany danych produktów i wariantów śledzi Search API; indeksowanie odbywa się bezpośrednio lub przez kolejkę/cron. Przy masowych importach uruchom powyższy skrypt przed odbiorem katalogu. Produkcyjnie trzeba zapewnić regularny cron. `update-local.ps1` opróżnia kolejkę w tej kolejności.

Pierwsze wdrożenie poza gotową lokalną instalacją:

```powershell
./scripts/composer.ps1 require 'drupal/facets:^3.0' 'drupal/better_exposed_filters:^8.0' --with-dependencies
./scripts/drush.ps1 en tv_catalog_facets -y
./scripts/drush.ps1 php:script scripts/configure-catalog-facets.php
./scripts/drush.ps1 cache:rebuild
```

Skrypt `configure-catalog-facets.php` odtwarza konfigurację widoku i pełne indeksy; używaj go przy instalacji, a do zwykłych aktualizacji używaj `index-catalog-facets.php`. Konfiguracja bieżącego sklepu jest wyeksportowana do `drupal/config/sync`.

## Dlaczego dwa indeksy

`tv_faceted_products` przechowuje jeden dokument produktu. `tv_variant_filters` przechowuje osobny dokument każdego publicznego, aktywnego wariantu. Własny backend `tv_variant_database` rozszerza Search API Database o podzapytania SQL wiążące wszystkie warunki z jednym wariantem. Dzięki temu srebrny wariant z mocą 200 W nie spełnia kombinacji „srebrny + 100 W” tylko dlatego, że inny wariant ma 100 W. SKU/EAN również pozostają powiązane z konkretnym wariantem.

Wyniki są stronicowane jako produkty, a liczniki faset liczą unikalne produkty. Karta pokazuje cenę, zdjęcie i adres pasującego wariantu; karta szczegółowa uwzględnia jego specyfikację i dane strukturalne. Niepublikowane produkty i warianty są pomijane. Indeksowane pola uwzględniają dostęp anonimowego klienta. Starszy indeks `tv_products` pozostaje dostępny dla dotychczasowych narzędzi.

Zapytania korzystają z indeksów, bez skanowania encji całego katalogu przy wyświetlaniu strony. Cache widoku używa tagów Search API, a renderowanie wariantów uwzględnia parametry adresu i tagi encji. Kombinacje filtrów są objęte regułami SEO dla stron filtrowanych. Lokalne środowisko pozostaje zablokowane dla indeksowania.

Backend sprawdzono na lokalnym SQLite. Obsługa MySQL/PostgreSQL oraz wydajność pod obciążeniem wymagają osobnych testów. Search API Database nie daje gwarancji wydajności dla dużego sklepu. Przejście na Solr wymaga osobnego adaptera zachowującego powiązania wariantów i liczniki produktów; sama zmiana serwera w konfiguracji nie wystarczy.

## Testy i Drupal 12

Testy `check-facets-data.php` i `check-facets-ajax.cjs` sprawdzają powiązanie cech jednego wariantu, OR/AND, liczniki produktów, ukryte dane, aktualizację parametru, cenę/adres/specyfikację wariantu, AJAX bez nawigacji dokumentu, kategorię, reset, SKU, fokus, historię adresu, błąd sieci i ponowienie, anulowanie starszych żądań, telefon i działanie bez JavaScriptu. Uruchomienie wymaga tymczasowych danych:

```powershell
./scripts/drush.ps1 php:script scripts/facets-test-fixture.php
./scripts/drush.ps1 php:script scripts/check-facets-data.php
node scripts/check-facets-ajax.cjs
$env:TAVARIVA_FACETS_TEST_CLEANUP = '1'
./scripts/drush.ps1 php:script scripts/facets-test-fixture.php
Remove-Item Env:TAVARIVA_FACETS_TEST_CLEANUP
```

Zapis ustawień bez zmiany ich wartości sprawdza `node scripts/check-facet-settings.cjs`; po tym teście uruchom `index-catalog-facets.php`, aby opróżnić kolejkę indeksowania.

Nowe filtrowanie działa w głównej instalacji Drupal 11.5.1. Oficjalny Facets 3.0.7 deklaruje Drupal 10/11, dlatego modułu nie włączono w laboratorium Drupal 12. Istniejące laboratorium pozostaje osobną bazą z dotychczasowym katalogiem. Klonowanie nowego laboratorium z bazy zawierającej Facets jest blokowane przed zapisem kopii. Deklaracja zgodności kodu własnego `^12` nie zastępuje zgodności zależności.

Źródła: [Facets i wspierane wersje](https://www.drupal.org/project/facets), [Better Exposed Filters](https://www.drupal.org/project/better_exposed_filters), [możliwości backendów Search API](https://www.drupal.org/docs/8/modules/search-api/getting-started/server-backends-and-features), [Search API](https://www.drupal.org/project/search_api).

## Liczba produktów na stronie

Katalog i kategorie udostępniają nad wynikami natywny wybór Views: 16, 32, 64
lub 100 produktów, domyślnie 16. Zmiana działa przez istniejący mechanizm AJAX,
zachowuje filtry i wraca do pierwszej strony. Odnośniki paginacji zachowują wybór.
Aktualizację konfiguracji wykonuje `tv_catalog_update_19002`; ręcznie można
uruchomić `scripts/configure-catalog-pager.php`. Nie przebudowuje to indeksów.
Test interfejsu: `node scripts/check-catalog-page-size.cjs`.
