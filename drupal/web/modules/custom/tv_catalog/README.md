# Tavariva Catalog 1.5.0

Moduł struktury produktu, galerii zdjęć, dokumentów, danych wariantów i katalogu z wyszukiwaniem. Zgodność rdzenia: Drupal `^11.5 || ^12`.

Wymaga Commerce Product / Cart, Media Library, CKEditor 5, Image, Views, Taxonomy, Options, Text oraz Search API z Database Search. Motyw `tavariva_them` dostarcza stronę produktu i karty katalogowe.

Na Drupal 11.5 użyj stabilnego Commerce 3.4. Na Drupal 12 bieżący test wykonano z Commerce `4.x-dev`, Address `2.1.x-dev` i Entity `1.x-dev`; nie jest to gotowy stabilny zestaw do sklepu produkcyjnego.

Skopiuj folder `tv_catalog` do `web/modules/custom/` i włącz moduł. Instalator tworzy pola, typy mediów, style zdjęć, indeks oraz widoki. Na istniejącej instalacji zarządzanej eksportem konfiguracji importuj kompletną konfigurację projektu. Sam ZIP nie zawiera produktów, mediów, bazy ani sekretów.

Drupal 11 / Drush 13:

```shell
vendor/bin/drush en tv_catalog -y
vendor/bin/drush cr
```

Drupal 12 z nową konsolą i testowym Drush 15:

```shell
vendor/bin/dr ex:install tv_catalog --no-interaction
vendor/bin/dr cache:rebuild
```

SKU pozostaje standardowym polem Commerce. EAN sprawdza długość i cyfrę kontrolną. Stan magazynowy jest polem ręcznym; kontrola dostępności blokuje zakup ponad zadeklarowaną ilość, bez rezerwacji i automatycznego odejmowania po zakupie.

Pełna instrukcja i wynik migracji znajdują się w `PRODUCTS.md` i `DRUPAL12.md` głównego projektu Tavariva.

