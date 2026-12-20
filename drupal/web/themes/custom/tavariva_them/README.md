# Tavariva 1.0.0

Motyw sklepu dla Drupala 11. Przenosi paletę, układ nagłówka, stopki i kampanii z frontendu Tavariva do Twiga, CSS i Drupal Behaviors. Commerce 3 dostarcza produkty, ceny, koszyk i zamówienia.

## Instalacja

1. Skopiuj folder `tavariva_them` do `web/themes/custom/`.
2. Uruchom z katalogu projektu Drupala:

   ```bash
   vendor/bin/drush theme:enable tavariva_them -y
   vendor/bin/drush config:set system.theme default tavariva_them -y
   vendor/bin/drush cr
   ```

3. Jeśli witryna używa modułu Interface Translation, zaimportuj `translations/tavariva_them.pl.po` pod `/admin/config/regional/translate/import` dla języka polskiego.

## Konfiguracja sklepu

W układzie bloków Drupala (`/admin/structure/block`) przypisz wyszukiwarkę produktów do **Header search**, a odnośniki do ulubionych i koszyk do **Header actions**. Domyślna konfiguracja zawiera blok koszyka, jeśli Commerce Cart jest dostępny przy instalacji motywu. Po późniejszym włączeniu modułu sprawdź układ bloków i w razie potrzeby dodaj blok ręcznie.

Menu główne obsługuje działy sklepu. Na stronie głównej trzy kampanie demonstracyjne korzystają z lokalnych zdjęć projektu. Umieść własny blok w **Homepage campaigns**, aby zastąpić ten układ edytowalną treścią z odnośnikami do kolekcji. **Homepage category shortcuts** służy do skrótów kategorii, a **Homepage offers** do widoków z ofertami, bestsellerami i nowościami.

W widoku katalogu użyj formatu **Lista niesformatowana** oraz dodaj klasę CSS `tv-product-grid` w ustawieniach widoku. Umieść blok filtrów w **Catalog sidebar**. Produkty, ceny, dostępność, ulubione i program lojalnościowy wymagają odpowiedniej konfiguracji Drupala lub modułów. Motyw korzysta z lokalnych fontów Nunito, jeśli przeglądarka je ma, oraz z krojów systemowych.

Motyw zakłada włączony moduł Block. Źródła frontendu React znajdują się w sąsiednim katalogu projektu `tavariva`. Motyw uruchamia się bez procesu kompilacji.
