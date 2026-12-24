# Menu główne, poradniki i porównania

Moduł `tv_discovery` wykorzystuje zwykłe wpisy Drupala i menu `main`.
Kategorie zachowują osobne megamenu. Linki menu głównego edytuje się pod
`/admin/structure/menu/manage/main`.

## Wpisy

Zawartość → Dodaj zawartość → **Poradnik / porównanie produktów**
(`/node/add/tv_article`). Wybierz rodzaj wpisu, wypełnij wstęp i treść,
opcjonalnie dodaj zdjęcie i sekcje Paragraphs. Wskaż do sześciu produktów.

Porównanie pokazuje aktualne ceny, dostępność oraz zapisane parametry produktów
i ich wybranych wariantów. Nie uzupełnia brakujących specyfikacji domysłami.
W poradniku powiązane produkty są prezentowane jako karty prowadzące do zakupu.
Nieopublikowane produkty nie są ujawniane przez te elementy.

Wpisy trafiają odpowiednio do `/porownania` i `/poradniki` po opublikowaniu.
Pierwsze dwa wpisy są zwykłą zawartością i można je edytować. Ponowne
uruchomienie skryptu konfiguracji nie nadpisuje ich treści.

## Kolekcje

- `/nowosci`: produkty dodane w ostatnich 30 dniach lub oznaczone jako **Nowość**.
- `/promocje`: produkty oznaczone polem **Promocja**. Właściciel odpowiada
  za prawidłowe ceny, warunki i informacje o najniższej cenie przy obniżkach.
- `/polecane`: produkty oznaczone polem **Polecany produkt** w sekcji
  **Oznaczenia produktu** po prawej stronie edytora.

Kolekcje pokazują produkty z dostępnym, opublikowanym wariantem i publicznym
zdjęciem. Stronicowanie obejmuje 16 produktów. Zmiany cen, stanów, produktów
i wpisów unieważniają odpowiednie cache; maksymalny czas cache to 15 minut.

Pierwsza lista polecanych jest wyborem redakcyjnym z różnych kategorii,
a nie rankingiem sprzedaży. Nie utworzono fikcyjnych przecen ani oznaczeń
bestsellerów. Gdy nie ma oznaczonych promocji, strona pokazuje informację
i odnośnik do katalogu.

## Wdrożenie

Po instalacji zależności wykonaj przez Drush:

```bash
php8.4 vendor/drush/drush/drush.php --uri=https://tavariva.pl php:script /home/host844835/domains/tavariva.pl/public_html/scripts/configure-discovery.php
php8.4 vendor/drush/drush/drush.php --uri=https://tavariva.pl cr
```

Skrypt instaluje strukturę, menu, pierwsze artykuły i wybór polecanych. Jeśli
istnieją już ręcznie oznaczone polecane produkty, nie zastępuje tego wyboru.
