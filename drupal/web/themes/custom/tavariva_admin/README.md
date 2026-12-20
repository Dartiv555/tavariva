# Tavariva Admin

Motyw administracyjny dla Drupala 11. W makiecie `tavariva/src/admin` wzorcem układu są granatowa nawigacja, jasny obszar roboczy i niebieskie wskazanie aktywnej sekcji. Motyw ma własny układ i arkusze stylów. Drupal zapewnia bloki administracyjne, formularze, komunikaty, widżety i obsługę AJAX.

## Instalacja

1. Skopiuj folder `tavariva_admin` do `web/themes/custom/` serwisu Drupal. Jeżeli katalog główny Drupala zawiera bezpośrednio `core/`, użyj `themes/custom/`.
2. Upewnij się, że moduł Block z rdzenia jest włączony. Jeśli go brakuje, uruchom `vendor/bin/drush en block -y`.
3. Z katalogu projektu zawierającego `vendor/` wykonaj:

   ```bash
   vendor/bin/drush theme:enable tavariva_admin -y
   vendor/bin/drush config:set system.theme admin tavariva_admin -y
   vendor/bin/drush cr
   ```

4. Otwórz `/admin`. Rola administratora powinna mieć uprawnienia do stron administracyjnych i do wyświetlania motywu administracyjnego. Możesz też wybrać motyw w **Wygląd** na `/admin/appearance`.

Do własnego polskiego tłumaczenia użyj importu plików PO w module Interface Translation i wybierz `translations/tavariva_admin.pl.po`. Etykiety menu pochodzą z Drupala i z włączonych modułów.

## Zakres

- Menu używa systemowego drzewa `admin`. Drupal sprawdza uprawnienia i rozwija aktywną gałąź. Na małych ekranach menu można rozwinąć przyciskiem, a bez JavaScript pozostaje widoczne.
- Własne rozmieszczenie bloków obejmuje tytuł, okruszki, zakładki, akcje lokalne, komunikaty i główną zawartość. Jeśli działa moduł Help, motyw ma także region i konfigurację dla jego bloku.
- Produkty, zamówienia, promocje i inne funkcje Commerce pojawiają się w standardowych ekranach i nawigacji po włączeniu odpowiednich modułów oraz przyznaniu uprawnień. Raporty, podział paczek, banery i Klub Tavariva wymagają odpowiednich modułów lub widoków. Prototyp React przechowuje przykładowe dane w przeglądarce, więc motyw korzysta z ekranów i danych zainstalowanego Drupala.
