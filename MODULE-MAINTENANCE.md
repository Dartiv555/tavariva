# Przegląd modułów — 17.12.2026

Aktualizacja 20.12.2026: po dodaniu narzędzi dostawców, Webform i marketplace kontrola objęła 116 aktywnych rozszerzeń. Nie ma aktywnych elementów deprecated/obsolete, a Composer audit nie zgłosił podatności. Motyw administracji korzysta z **Default Admin**; Claro odinstalowano zgodnie z [informacją o wycofaniu](https://classic.drupal.org/node/3623824). Szczegóły nowych dodatków: [MODULE-REVIEW.md](MODULE-REVIEW.md), [wyniki testów](TESTING-COMMERCE-TOOLS.md).

Raport opisuje przegląd przed przygotowaniem migracji do Drupal 12. Późniejsze zmiany zgodności własnych dodatków i wynik testów wersji 12 opisuje [DRUPAL12.md](DRUPAL12.md).

Sprawdzono oznaczenia lifecycle aktywnych modułów i motywów, zależności konfiguracji, stabilne wydania Composer oraz komunikaty o podatnościach i porzuconych pakietach.

## Wykonane zmiany

- Odinstalowano moduł **Search z rdzenia**. Był oznaczony jako `deprecated`; nie miał stron wyszukiwania ani zależnej konfiguracji. Katalog Tavariva korzysta z osobnego, aktywnego Search API i Database Search.
- Usunięto Search z listy modułów w `scripts/setup-local.ps1`, aby nie wrócił przy ponownym przygotowaniu środowiska.
- Wyeksportowano konfigurację: usunięto `search.settings`, zaktualizowano `core.extension`.
- Dodano `scripts/check-extensions.php` i uruchamianie tej kontroli po aktualizacji lokalnej. Kontrola wykrywa aktywne moduły i motywy oznaczone jako `deprecated`, `obsolete` lub z brakującymi plikami.

## Wersje i aktualizacje

Drupal 11.5.1, Commerce 3.4.0, Search API 1.44.0 i Drush 13.8.1 są aktualnymi stabilnymi wersjami zgodnymi z ograniczeniami instalacji. Wykonano `composer update --with-all-dependencies`; Composer nie zmienił wersji w `composer.lock`. Audyt nie zgłosił podatności ani porzuconych pakietów.

Drupal 12 przetestowano następnie w odizolowanej kopii. Własne rozszerzenia deklarują `^11.5 || ^12`; ograniczenia eksperymentalnych zależności opisuje [DRUPAL12.md](DRUPAL12.md).

Nowsze `justinrainbow/json-schema` 6.16.0, `masterminds/html5` 2.13.0 i `revolt/event-loop` 1.1.0 wykluczają ograniczenia `drupal/core-recommended` 11.5.1. Zachowano zależności zalecane dla tego wydania rdzenia.

Nowszy pomocniczy `consolidation/robo` 5.2.4 wymagałby przejścia z Guzzle 8.8.1 na linię 7 oraz zmian kilku dalszych zależności. Sprawdzono ten wariant przez `--dry-run`; zachowano Robo 5.1.1 i obecną linię Guzzle 8. Nie jest to moduł Drupala ani pakiet oznaczony jako porzucony.

Nie usuwano ręcznie nieaktywnych rozszerzeń z `web/core`: są częścią pakietu zarządzanego przez Composer. Nieaktywne moduły deprecated/obsolete nie wykonują kodu i nie wymagają instalowania zamienników, jeśli witryna ich nie używa.

## Kopia i kontrola

Kopia sprzed zmian: `.local/module-maintenance-20261217-230626/` — baza SQLite, pliki Composer i eksport konfiguracji. Kopia pozostaje poza Git.

```powershell
./scripts/drush.ps1 php:script "$PWD/scripts/check-extensions.php"
./scripts/composer.ps1 audit
./scripts/composer.ps1 outdated --direct --minor-only
```

Źródła: [wycofywane rozszerzenia Drupala](https://www.drupal.org/docs/core-modules-and-themes/deprecated-and-obsolete), [Drupal 11.5.1](https://www.drupal.org/project/drupal/releases/11.5.1). Wersje i ograniczenia zależności dodatkowo zweryfikowano bezpośrednio w Composer.
