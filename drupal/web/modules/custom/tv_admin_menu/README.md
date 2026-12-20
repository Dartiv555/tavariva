# Tavariva Admin Menu 1.4.0

Statyczna belka nad treścią na frontendzie i backendzie Drupala 11.5/12. Sekcje dropdown korzystają z systemowego menu administracji i jego uprawnień, w tym odnośników Commerce. Belka uczestniczy w normalnym układzie strony; nie zasłania treści podczas przewijania. Dropdowny działają także bez JavaScript, a skrypt dodaje zamknięcie poza panelem, Escape i zamykanie pozostałych sekcji.

## Instalacja

1. Skopiuj folder `tv_admin_menu` do `web/modules/custom/`. Jeśli katalog główny Drupala zawiera bezpośrednio `core/`, użyj `modules/custom/`.
2. Uruchom z katalogu projektu:

   ```bash
   vendor/bin/drush en tv_admin_menu -y
   vendor/bin/drush cr
   ```

3. Otwórz `/admin/people/permissions`. Jeżeli korzystasz z własnej roli administratora, nadaj jej **Use the Tavariva administration bar** i **Access administration pages**. Klucz uprawnienia pozostaje `access tavariva storefront admin menu`, aby zachować istniejące role. Rola administracyjna otrzymuje wszystkie uprawnienia automatycznie.
4. Sprawdź stronę sklepu i panel. Po wylogowaniu lub zalogowaniu na konto klienta belka powinna zniknąć.

Menu działa z motywami, które renderują standardowy region `page_top` w swoim szablonie HTML. Otwieranie działa także bez JavaScript. Klawisz Esc oraz kliknięcie poza panelem zamykają go po załadowaniu skryptu.


