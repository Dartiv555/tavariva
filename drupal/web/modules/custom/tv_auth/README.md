# tv_auth 1.3.0

Moduł dla Drupala 11.5/12, Commerce i motywu tavariva_them. Link „Konto” w nagłówku otwiera okno logowania dla gości. Z okna można przejść do rejestracji lub odzyskania hasła. Pełne strony Drupala to `/user/login`, `/user/register` i `/user/password`. Można je otworzyć bezpośrednio lub przez link „Otwórz na osobnej stronie” w popupie. Działają również przy wyłączonym JavaScripcie.

## Instalacja

1. Rozpakuj katalog `tv_auth` do `web/modules/custom`.
2. Uruchom `vendor/bin/drush en tv_auth -y` oraz `vendor/bin/drush cr`.
3. Otwórz sklep w oknie prywatnym i kliknij „Konto”.

Przy aktualizacji nadpisz pliki modułu i przebuduj cache przez `vendor/bin/drush cr`. Jeżeli moduł jest aktywny, pomiń polecenie instalacji.

Wersja 1.2 dodaje panel własnego konta: podsumowanie ostatnich zamówień, wszystkie dostępne zakładki w bocznym menu, polskie opisy, formularze i widok mobilny. Motyw sklepu jest używany także przy edycji własnego konta administratora; strony zarządzania innymi kontami zachowują dotychczasowe działanie. Dopasowanie panelu wymaga również aktualnych szablonów tavariva_them i reguły prywatności tv_site. Wykonaj `vendor/bin/drush updatedb -y` przed przebudowaniem cache.

Aktualizacja 12001 przyznaje roli zalogowanych klientów standardowe uprawnienia Profile wyłącznie do widoku/edycji/usuwania własnego profilu customer oraz tworzenia adresu. Nie przyznaje dostępu do cudzych adresów, zarządzania użytkownikami ani innymi typami profili. Operacje, CSRF, walidacja haseł i dostępy do zamówień pozostają obsługiwane przez Drupal/Commerce. Nie dodano własnych formularzy do zbierania danych kart ani integracji operatora płatności.

Panel nie ma własnego JavaScriptu; dane są renderowane na serwerze. Zapytanie podsumowania pobiera maksymalnie trzy ostatnie zamówienia właściciela, a historia zachowuje filtrowanie i paginację Views. Konto i jego podstrony korzystają z private/no-store oraz noindex. Dane testowe do testów tworzy `scripts/account-test-fixture.php`; po testach uruchom go z `TAVARIVA_ACCOUNT_TEST_CLEANUP=1`. Test przeglądarkowy: `node scripts/check-account.cjs`.

Rejestracja i weryfikacja adresu e-mail korzystają z ustawień Drupala w `/admin/config/people/accounts`. Moduł pokazuje opcję rejestracji, gdy gość ma dostęp do strony rejestracji. Odzyskanie hasła wymaga działającej wysyłki poczty na stronie.

HTML formularza popupu i jego CSS są dostarczane przy pierwszym otwarciu okna. Moduł używa biblioteki okien dialogowych Drupala. Własny kod do otwierania popupu jest ładowany w motywie sklepu dla gości. Sprawdź logowanie z poprawnymi i błędnymi danymi, rejestrację, odzyskanie hasła, obsługę klawiaturą i widok telefonu na instalacji docelowej.

