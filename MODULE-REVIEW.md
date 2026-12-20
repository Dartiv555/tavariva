# Przegląd modułów z dostarczonego katalogu

Włączono cztery dodatki, które rozszerzają obecny katalog: import stanów, jednostki, tabele parametrów oraz slider. Włączanie wszystkich 21 modułów naraz zwiększyłoby liczbę nakładających się hooków koszyka, konta, menu i magazynu.

| Moduł | Decyzja i zastosowanie |
|---|---|
| hs_stock_csv 1.7.1 | Włączony: ręczny import korekt istniejących SKU, historia stanu Commerce Stock. Prywatne eksporty cenników pozostają domyślnie wyłączone. |
| hs_units 1.0.8 | Włączony: jednostki sprzedaży, minimalna ilość, krok i limit; zintegrowany z formularzem koszyka Tavariva. |
| hs_views_table_rotate 1.1.1 | Włączony: opcjonalny format Views do tabel parametrów, bez narzucania go całemu katalogowi. |
| hs_account, hs_auth | Pozostawione w źródłach: dublują istniejące konto i logowanie Tavariva. |
| hs_cart | Pozostawiony: alternatywny koszyk zależny od Commerce Shipping; obecny koszyk i checkout mają własną integrację. |
| hs_categories, hs_menu | Pozostawione: alternatywne bloki i menu, bez potrzeby zastępowania obecnego szablonu. |
| hs_slider | Włączony jako baza slidera produktowego; lokalne rozszerzenie 1.9.1+tv1 współpracuje z tv_merchandising. Szczegóły: MERCHANDISING.md. |
| hs_facets | Pozostawiony: funkcję filtrów skorelowanych wariantów już realizuje tv_catalog_facets / Search API / Facets. |
| hs_stock_availability | Pozostawiony: dodatkowy model dostępności i zależności; aktywny tv_inventory korzysta z Commerce Stock i istniejącego checkera Tavariva. |
| hs_bundle_display | Do późniejszego wdrożenia pakietów produktów; wymaga Commerce Variation Bundle. |
| hs_deferred_paynow | Do scenariusza kupieckiego B2B i Paynow; wybranym operatorem sklepu jest Przelewy24. |
| hs_ibiznes | Wymaga ustalonej integracji ERP i jej danych. |
| hs_lastprice | Wymaga Commerce Pricelist oraz sprawdzenia modelu cen i historii. Nie deklarujemy automatycznej zgodności prawnej promocji. |
| hs_loyalty | Do osobnego wdrożenia programu lojalnościowego z regułami biznesowymi. |
| hs_mail | Do produkcyjnego transportu SMTP / Mail System po ustaleniu wysyłki i szablonów; lokalnie działa kolektor testowy. |
| hs_retail_price | Alternatywna prezentacja cen zależna od danych; obecny szablon aktualizuje cenę wybranego wariantu. |
| hs_shipping_packing | Do konfiguracji opakowań i Commerce Shipping po ustaleniu gabarytów oraz taryf. |
| hs_fivestar | Alternatywne gwiazdki; obecne oceny nie wymagają tego dodatku. |
| hs_velvet_quantity | Warunek promocji dla konkretnego produktu Velvet 22; brak takiej reguły Tavariva. |

Dodatkowo z katalogu Drupal zainstalowano Commerce Stock 3.0.0, Paragraphs 1.23.0, Key 1.23.0, Queue UI 3.2.3 i Webform 6.3.2. JSON Machine 1.2.7 obsługuje strumieniowe czytanie dużego JSON. Dokładne wersje przechowuje composer.lock. Drupal 12 pozostaje osobnym laboratorium: brak deklaracji kompatybilności wymaganych dodatków nie jest omijany zmianą metadanych.

Wersje i wymagania sprawdzono w oficjalnych projektach: [Commerce Stock](https://www.drupal.org/project/commerce_stock), [Paragraphs](https://www.drupal.org/project/paragraphs), [Key](https://www.drupal.org/project/key), [Queue UI](https://www.drupal.org/project/queue_ui), [Webform](https://www.drupal.org/project/webform).
