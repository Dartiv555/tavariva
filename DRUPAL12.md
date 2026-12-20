# Tavariva na Drupal 12 — środowisko testowe

Podgląd: **http://127.0.0.1:8081/**. Oryginalny sklep na Drupal 11 pozostaje pod **http://127.0.0.1:8080/**.

Katalog instalacji testowej: `.local/drupal12-lab`. Baza jest osobną kopią `.local/drupal12-lab/site.sqlite`, utworzoną mechanizmem backup SQLite. Aktualizacje nie zmieniają oryginalnej bazy `.local/site.sqlite`. Wiadomości pozostają w lokalnym kolektorze, a płatności wykorzystują przykładową bramkę Commerce w trybie testowym.

## Przygotowane dodatki

Moduły `tv_catalog` 1.1.0, `tv_auth` 1.1.0, `tv_admin_menu` 1.2.0, `tv_menu` 1.2.0 i `tv_site` 1.0.0 oraz oba motywy Tavariva 1.1.0 deklarują Drupal `^11.5 || ^12`. Wspólne źródła są w `drupal/web/modules/custom` i `drupal/web/themes/custom`; do kopii testowej przenosi je skrypt przygotowujący preview. Nowa belka administracyjna, SEO i cache: [PERFORMANCE-SEO.md](PERFORMANCE-SEO.md).

Skrypty rozpoznają starszą konsolę Drush 13 oraz nową konsolę `dr` Drupala 12 z Drush 15. Dla nowej konsoli używają `--url`, `system:status` i bezpośredniego API indeksowania Search API. Same testy mogą działać na obu adresach.

## Dokładna konfiguracja preview

- Drupal **12.0.1**, PHP **8.5.14**, SQLite **3.54.1**.
- Commerce **4.x-dev**, commit `e07ed3978e`.
- Address **2.1.x-dev**, commit `0847bbb02e`.
- Entity **1.x-dev**, commit `76aa7c217b`.
- Drush **15.0.0-rc1** i Drupal Code Generator **4.x-dev**.
- Search API **1.44.0** oraz pozostałe zgodne zależności.
- Metatag **2.2.8**, Pathauto **1.16.0**, Redirect **1.14.0**, Simple XML Sitemap **5.x-dev** (commit `64ad42b1e3`).
- Klaro **3.2.0-rc2**, Commerce Shipping **4.x-dev** (commit `7f8aa650ca`), Physical **1.6.0**, klient GUS **6.3.2**. Wymagane podpakiety Commerce Order, Price, Store i Number Pattern również przypięto do `4.x-dev`.

Manifest i dokładny lock są zapisane w `compatibility/drupal12/`. Minimalna stabilność pozostaje `stable`; wyjątki rozwojowe dotyczą jawnie wymienionych pakietów. Nie wyłączono kontroli platformy ani blokowania podatnych pakietów.

**To jest konfiguracja do testów, nie zatwierdzona konfiguracja produkcyjna.** Stabilny Commerce 3.4.0 wyklucza Drupal 12 w wymaganiach Composer. Próba rozwiązania stabilnego wariantu zakończyła się konfliktem; zapis znajduje się w `.local/drupal12-lab/stable-resolution.log`. Testy umożliwia dopiero rozwojowy Commerce 4 i jego zależności. Nie przełączono głównej instalacji na tę konfigurację.

## Uruchamianie i aktualizacja kopii

```powershell
./scripts/setup-drupal12-preview.ps1
./scripts/drupal12-preview.ps1 Start
./scripts/drupal12-preview.ps1 Status
./scripts/drupal12-preview.ps1 Test
./scripts/drupal12-preview.ps1 Stop
```

Przy pierwszym uruchomieniu setup pobiera osobne PHP 8.5, sprawdza jego SHA-256, instaluje wersje z locka, kopiuje bazę i pliki oraz uruchamia aktualizacje schematu. Przy kolejnych uruchomieniach zachowuje bazę preview, kopiuje bieżące źródła własnych modułów i motywów oraz stosuje brakujące aktualizacje. Nie synchronizuje ponownie danych z oryginalnego sklepu. Nie uruchamia generatora produktów demonstracyjnych.

Login i hasło administratora są takie jak w bazie źródłowej; początkowe dane lokalne znajdują się w `.local/admin.json`.

## Sprawdzenie

Nowe filtry techniczne z `tv_catalog_facets` działają wyłącznie w głównej instalacji Drupal 11. Facets 3.0.7 deklaruje obsługę Drupal 10/11; nie wymuszamy instalacji tej zależności na Drupal 12. Istniejąca kopia preview zachowuje wcześniejszy katalog. Tworzenie nowego preview z bazy zawierającej włączony Facets jest blokowane przed skopiowaniem bazy. Szczegóły: [FACETS.md](FACETS.md).

Migracja wykonała aktualizacje rdzenia 12, Address, koszyka Commerce, Text i pozostałe wymagane aktualizacje. Testy obejmują walidację EAN, stany, wyszukiwanie SKU/EAN, kategorie, galerię, PDF, zmianę wariantu przez AJAX, koszyk, otwarcie checkoutu, logowanie, formularz produktu, bibliotekę mediów i układ mobilny.

Test `check-checkout-preview.cjs` tworzy dodatkowo fikcyjne zamówienie wyłącznie na porcie 8081. `check-preview-order.php` sprawdza zapis zamówienia i płatności w kopii bazy. Nie używa prawdziwych danych płatniczych. Zrzuty ekranu i wynik zamówienia zapisują się w `.local/drupal12-lab/test-results/`.

Ostatni test po dodaniu obsługi klienta zakończył się zamówieniem **27**, zapisanym jako złożone i opłacone w PLN, z zerowym saldem, datą akceptacji regulaminu i skrótem jego treści. To zamówienie znajduje się wyłącznie w kopii testowej i korzysta z przykładowej płatności Commerce. Zabezpieczenie testu sprawdza adres lokalny oraz nagłówek środowiska preview, niezależnie od tytułów SEO. Szczegóły nowych modułów i ograniczeń integracji: [CUSTOMER-SERVICE.md](CUSTOMER-SERVICE.md).

Testy lokalne nie zastępują odbioru integracji produkcyjnych: płatności zewnętrznych, poczty, dostaw, ERP ani wydajności i zakupów równoległych.

## Wdrożenie na hosting

Gateway zgłasza serwer `tavariva` jako `unavailable` i blokuje wykonywanie poleceń (`SERVER_NOT_READY`). Nie można obecnie zweryfikować tam PHP 8.5, bazy ani wykonać wdrożenia. Dodatkowo pełny sklep opierałby się obecnie na rozwojowych zależnościach Commerce 4. Główna instalacja pozostaje na stabilnym zestawie Drupal 11 / Commerce 3.

Do przyszłej migracji produkcyjnej potrzebne są wydania Commerce i zależności dopuszczone do produkcji, sprawdzony hosting spełniający wymagania 12 oraz wdrożenie wraz z kopią bazy, kontrolą schematu i testami integracji.

Źródła: [wydanie Drupal 12.0.1](https://www.drupal.org/project/drupal/releases/12.0.1), [wymagania platformy](https://www.drupal.org/about/core/blog/announcing-drupal-1200-platform-requirements), [zgodność Commerce z Drupal 12](https://www.drupal.org/project/commerce/issues/3586548). Wersje i konflikty dodatkowo sprawdzono w Composer.
# Nowe narzędzia dostawców i obsługi klienta

Importer dostawców, Commerce Stock, Paragraphs, Webform oraz zależne od nich integracje marketplace są obecnie uruchomione w głównej instalacji Drupal 11. Nie kopiujemy ich jako aktywnego zestawu do laboratorium 12, dopóki wymagane wydania dodatków nie zadeklarują zgodności. Samo `core_version_requirement` własnego modułu nie potwierdza zgodności całego stosu. Nowy wygląd panelu korzysta z motywu rdzenia Default Admin zamiast wycofywanego Claro.

