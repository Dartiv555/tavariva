# Tavariva — lokalny sklep Drupal

Środowisko testowe: Drupal 11.5, Commerce 3.4, PHP 8.4 i SQLite. Sklep używa motywów `tavariva_them` i `tavariva_admin` oraz modułów `tv_auth`, `tv_menu`, `tv_admin_menu`, `tv_catalog`, `tv_catalog_facets`, `tv_site`, `tv_support` i `tv_checkout`. Włączone są produkty, koszyk, zamówienia, checkout, płatności testowe, promocje, podatki, media, wyszukiwanie z fasetami, zgody cookies i obsługa języków.

Struktura produktu, media, kategorie i warianty: [PRODUCTS.md](PRODUCTS.md).

Nowe narzędzia sklepu:

- [Pulpit administracji](http://127.0.0.1:8080/admin/tavariva) — wielopoziomowe menu i uporządkowane ekrany oparte na Default Admin.
- [Dostawcy i API](http://127.0.0.1:8080/admin/commerce/suppliers) — [instrukcja importów CSV/XML/JSON](SUPPLIER-IMPORT.md), gotowy profil Hydrostrefy `/wholesaler.csv` z Bearer.
- [Zwroty i reklamacje](http://127.0.0.1:8080/admin/commerce/customer-cases) — [Webform i obsługa klienta](WEBFORMS-RETURNS.md).
- [Kanały sprzedaży](http://127.0.0.1:8080/admin/commerce/marketplaces) — [osobne moduły Allegro, ERLI i Amazon](MARKETPLACES.md), wymagające konfiguracji kont oraz testów z operatorami.
- [Kalkulator opłacalności](http://127.0.0.1:8080/admin/commerce/profitability) — [koszty i wynik sprzedaży](PROFITABILITY.md).
- [Tabela opłacalności Allegro](http://127.0.0.1:8080/admin/commerce/profitability/allegro) — cały katalog, kolory i jedno globalne pole prowizji.
- [Kategorie i przykładowe opisy 435 produktów](CATALOG-CURATION.md).
- [Strony stopki i Paragraphs](CONTENT-PAGES.md) oraz [przegląd dostarczonych modułów](MODULE-REVIEW.md).

Commerce Stock jest źródłem stanu magazynowego. Nowe rozszerzenia działają w głównej instalacji Drupal 11; nie zostały wymuszone na Drupal 12 przy niezgodnych zależnościach. Klucze API należy wprowadzić w panelach; pliki prywatne i bazę należy archiwizować osobno od kodu.

Filtry parametrów technicznych wariantów, Search API i Facets: [FACETS.md](FACETS.md). Nowe filtrowanie działa w głównej instalacji Drupal 11; zgodność laboratorium Drupal 12 ogranicza zależność Facets.

Stopka, kontakt, odstąpienia, dokumenty, cookies oraz konfiguracja Przelewy24/InPost/DPD: [CUSTOMER-SERVICE.md](CUSTOMER-SERVICE.md). Integracje operatorów wymagają aktywacji i danych API; dokumenty pozostają robocze do uzupełnienia danych sprzedawcy.

Wygląd i obsługa checkoutu, konfiguracja oraz testy: [CHECKOUT.md](CHECKOUT.md).

Przegląd wersji i wycofywanych modułów: [MODULE-MAINTENANCE.md](MODULE-MAINTENANCE.md).

Osobna kopia do testów na Drupal 12: [DRUPAL12.md](DRUPAL12.md), podgląd http://127.0.0.1:8081/.

## Uruchamianie w Windows

Z PowerShell 7 w katalogu projektu (Git for Windows dostarcza też powłokę `sh` używaną przez Drush podczas aktualizacji bazy):

```powershell
./scripts/start-local.ps1
```

Sklep: http://127.0.0.1:8080/ · Katalog: http://127.0.0.1:8080/katalog · Panel: http://127.0.0.1:8080/admin

Domyślnie działają cache stron, renderowania i Twig, agregacja CSS/JS oraz OPcache. Po zmianach kodu wykonaj `./scripts/drush.ps1 cache:rebuild`. Tryb do pracy nad szablonem bez cache włączysz przez `./scripts/runtime-mode.ps1 development`, a wydajny przez `./scripts/runtime-mode.ps1 performance`. Szczegóły belki administracyjnej, SEO i przygotowania serwera: [PERFORMANCE-SEO.md](PERFORMANCE-SEO.md).

Login administratora to `admin`. Wygenerowane hasło znajduje się wyłącznie w `.local/admin.json`:

```powershell
Get-Content .local/admin.json
./scripts/stop-local.ps1
```

Pierwsza instalacja na nowym komputerze (wymaga Internetu):

```powershell
./scripts/setup-local.ps1
./scripts/start-local.ps1
./scripts/check-local.ps1
```

Skrypt pobiera PHP z windows.php.net i sprawdza SHA-256, weryfikuje instalator Composera przez SHA-384, instaluje zależności z `composer.lock`, tworzy lokalną bazę i dane testowe. Nie zmienia systemowej instalacji PHP. Nie usuwa ani nie reinstaluje istniejącej bazy. Po przerwaniu pierwszej instalacji sprawdź stan bazy przez `./scripts/drush.ps1 status` przed ponownym uruchomieniem.

## Dane i testy

Sklep ma walutę PLN, trzy przykładowe produkty oraz przykładową bramkę płatniczą Commerce w trybie `test`. Do testu karty można użyć `4111111111111111`, przyszłej daty ważności i CVC `123`. Nie są wykonywane rzeczywiste płatności. Przesyłki, zewnętrzne płatności, ulubione i program lojalnościowy wymagają osobnego wdrożenia i konfiguracji. Katalog obsługuje wyszukiwanie oraz filtr kategorii.

Rejestracja klientów jest włączona i wymaga potwierdzenia e-mail. Wiadomości pozostają w bazie lokalnej, dzięki nadpisaniu ustawień transportu poczty w lokalnym `settings.php`. Można je odczytać poleceniem:

```powershell
./scripts/drush.ps1 php:eval 'print_r(\Drupal::state()->get("system.test_mail_collector", []));'
```

`scripts/check-local.ps1` sprawdza strony sklepu, dodanie produktu do koszyka, otwarcie checkoutu, logowanie administratora i jego panel oraz lokalne zasoby CSS/JS. Test tworzy koszyk testowy; nie składa zamówienia ani nie sprawdza interakcji JavaScript w przeglądarce.

## Pliki do dalszej pracy

Aktywne źródła Drupala:

- `drupal/web/modules/custom/` — moduły Tavariva.
- `drupal/web/themes/custom/` — motywy sklepu i administracji.
- `drupal/config/sync/` — eksport konfiguracji Drupala do YAML.
- `drupal/composer.json` i `drupal/composer.lock` — zależności i ich dokładne wersje.
- `scripts/` — instalacja, uruchamianie, aktualizacja i sprawdzenie lokalne.

Katalogi `Tv_*`, `Tavariva_theme`, `Tavariva_admin` przechowują wcześniejsze paczki źródłowe. Instalacja nie synchronizuje ich z aktywnym kodem. Dalsze zmiany Drupala wykonuj w `drupal/web/.../custom/`. Katalog `tavariva/` to osobna makieta React z przykładowymi danymi; Drupal jej nie uruchamia i nie przejmuje automatycznie jej funkcji.

Po zmianach konfiguracji w panelu:

```powershell
./scripts/export-config.ps1
```

Po pobraniu zmian kodu i konfiguracji:

```powershell
./scripts/update-local.ps1
```

## Przygotowanie do Git i automatycznych wdrożeń

Banery i polecane produkty w menu: panel `/admin/structure/tavariva-merchandising`; instrukcja w [MERCHANDISING.md](MERCHANDISING.md).

Rozbudowane kategorie produktów: 15 działów i 391 kategorii, edycja przez „Sklep → Kategorie produktów”. Definicja do odtwarzania i instrukcja: [CATEGORIES.md](CATEGORIES.md).

Repozytorium zdalne i automatyczne wdrożenia nie są jeszcze podłączone. `.gitignore` wyklucza klucze SSH, hasła, lokalne PHP, bazę SQLite, pliki użytkowników, cache oraz biblioteki odtwarzane przez Composer. W Git powinny znaleźć się kod, skrypty, `composer.lock` i eksport konfiguracji. Produkty, użytkownicy i zamówienia są danymi bazy, więc eksport konfiguracji ich nie obejmuje.

Docelowy przepływ: zmiana lokalna → eksport konfiguracji → commit i push → automatyczne sprawdzenia → wdrożenie z wybranej gałęzi przez SSH. Zmiany w panelu Drupala wymagają eksportu YAML i commita. Uruchomione środowisko lokalne odczytuje bieżące pliki; Git będzie rejestrował i wdrażał zatwierdzone zmiany.

Przed wdrożeniem produkcyjnym trzeba ustalić bazę i katalog aplikacji na serwerze, sekrety wdrożeniowe, kopie zapasowe i oddzielną konfigurację środowiska. Lokalnego `settings.php`, testowej bramki płatniczej i danych testowych nie wdrażaj do sklepu produkcyjnego. Konfiguracja w tym katalogu jest obecnie bazą do testów, nie gotową konfiguracją produkcyjną.

