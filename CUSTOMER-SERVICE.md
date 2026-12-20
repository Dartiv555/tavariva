# Stopka, obsługa klienta i integracje Tavariva

## Podgląd i panel

- Sklep: http://127.0.0.1:8080/; podgląd Drupal 12: http://127.0.0.1:8081/.
- Kontakt: `/kontakt`; odstąpienie: `/odstapienie-od-umowy`; wzór do pobrania: `/odstapienie-od-umowy/wzor`.
- Regulamin: `/informacje/regulamin`; prywatność: `/informacje/polityka-prywatnosci`; cookies: `/informacje/cookies`.
- Pozostałe informacje: `/informacje/dostawa-i-platnosci`, `/informacje/zwroty-i-reklamacje`, `/informacje/pomoc`.
- Panel zgłoszeń: `/admin/commerce/customer-service`.
- Sprzedawca, pobieranie po NIP i edycja dokumentów: `/admin/commerce/config/tavariva/customer-service`.
- Bramki: `/admin/commerce/config/payment-gateways`; dostawy: `/admin/commerce/shipping-methods`.

Drupal może dodawać prefiks języka `/pl`. Linki w stopce generuje routing Drupala. Stopka odtwarza czterokolumnowy układ makiety z `tavariva/src/components/Footer.tsx`, korzysta z rzeczywistych kategorii i działa na telefonach. Pominięto odnośniki do nieistniejącego klubu, punktów i ulubionych. Wskazany sprzedawca to **Vendoo Kamil Pikul, NIP 7292615403**; nie przypisano mu formy prawnej spółki z makiety.

## Dokumenty i formularze

Dokumenty są oznaczone jako robocze. Brakuje potwierdzonych adresów sprzedawcy i zwrotów, e-maila, terminów realizacji, stawek, zasad zawarcia umowy i harmonogramu retencji. Uzupełnij te informacje i dopasuj treści do rzeczywistych procesów przed zatwierdzeniem w panelu. Zaznaczenie zatwierdzenia nie zastępuje przeglądu dokumentów. Wersja lokalna ma blokadę indeksowania.

Formularze korzystają z Drupal Form API. Zapisują treść, UUID zgłoszenia i datę w tabeli `tv_support_submission`, dostępnej wyłącznie przez uprawniony panel. Oświadczenie nie wymaga logowania ani podawania powodu. Klient otrzymuje e-mailem kopię treści, datę i numer zgłoszenia; w razie błędu wysyłka pozostaje w kolejce `tv_support_mail`. Lokalnie e-maile trafiają wyłącznie do kolektora testowego. Po podaniu e-maila sprzedawcy powiadomienia dla obsługi również trafiają do kolejki. Na produkcji trzeba skonfigurować rzeczywistą pocztę i cron co 5 minut. Wysłanie przez transport pocztowy nie gwarantuje doręczenia do skrzynki; monitoruj błędy i zwroty.

Ochrona formularzy obejmuje pole pułapkę i limit 10 zgłoszeń na godzinę na skrót adresu IP. Treść zgłoszeń jest wyświetlana jako tekst, bez wykonywania HTML/JavaScript. Obsługa może zmieniać status bez nadpisywania oświadczenia. Nie zbieramy numeru PESEL, danych karty ani obowiązkowej zgody marketingowej. Produkcyjne terminy przechowywania, procedura usuwania danych i dostęp pracowników wymagają ustalenia; nie ustawiono automatycznego usuwania oświadczeń bez uzgodnionego okresu.

## Cookies

Zainstalowano **Klaro**, stabilne 3.1.2 na Drupal 11 i 3.2.0-rc2 na odizolowanym Drupal 12. Baner pozwala odrzucić opcjonalne usługi, otworzyć ustawienia i zapisać wybór. Przycisk w stopce ponownie otwiera panel. Cookie wyboru to `klaro`, do 180 dni. Niezbędne sesje rozpoznaje wzorzec `^(SESS|SSESS)`.

Nie dodano analityki ani reklam. Nowy skrypt lub osadzenie wymagające zgody trzeba zarejestrować w Klaro i powiązać z właściwą usługą; sam baner nie gwarantuje blokowania dowolnego kodu dodanego poza mechanizmem zgód. Włączono blokowanie nieznanych zasobów rozpoznawanych przez moduł. Panel Klaro udostępnia ustawienia i definicje usług pod `/admin/config/user-interface/klaro`. Testy obejmują odmowę i ponowne otwarcie panelu; nowe integracje wymagają osobnego sprawdzenia ruchu sieciowego przed i po zgodzie.

## Płatności

Moduł `tv_checkout` dodaje bramkę REST **Przelewy24**, ponieważ znaleziony starszy `commerce_przelewy24` nie zapewnia zgodności z aktualnym Commerce. Nowa bramka jest domyślnie wyłączona, z trybem testowym. Ustaw Merchant ID i POS ID w panelu; sekrety API i CRC podaj przez ustawienia środowiska, według `drupal/settings.integrations.example.php`. Nie zapisuj sekretów w YAML ani Git.

Implementacja rejestruje transakcję, przekierowuje do P24, sprawdza podpis SHA-384, identyfikator sprzedawcy, sesję, PLN i kwotę oraz wywołuje `transaction/verify` przed zapisaniem płatności jako zakończonej. Powrót przeglądarki nie oznacza zapłaty. Blokada i zapis stanu chronią przed ponownym zaksięgowaniem powiadomienia. Refundacja przez API nie jest zaimplementowana; obsługuje się ją w panelu operatora i uzgadnia z zamówieniem. Tryb live wymaga HTTPS na tavariva.pl i zatwierdzonych dokumentów.

Test `scripts/check-p24.php` używa **atrapy API**, nie konta P24. Sprawdza przekierowanie sandbox, grosze, fałszywy podpis, niewłaściwą kwotę, nieudaną weryfikację, poprawne potwierdzenie i powtórzenie powiadomienia. Przed aktywacją potrzebne są testy z rzeczywistym kontem sandbox, publicznym HTTPS dla webhooka, dostępem/IP dopuszczonym u operatora oraz test płatności i obsługi błędów. Nie wykonano prawdziwego obciążenia ani testu online P24.

Na stronie przeglądu zamówienia dodano akceptację regulaminu, zapis daty i skrótu jego treści oraz jednoznaczny przycisk „Zamawiam i płacę”. Zmiana treści dokumentu nie nadpisuje skrótu zapisanej akceptacji.

## Dostawy InPost i DPD

Zainstalowano **Commerce Shipping** 3.0.7 na Drupal 11 i przypięte 4.x-dev na Drupal 12. W panelu są przygotowane, **wyłączone** metody: InPost Paczkomat, InPost kurier i DPD kurier. Są to profile stawek `flat_rate` bez ofert dla klienta; kwota 0 jest pustą wartością konfiguracyjną wyłączonej metody, nie deklaracją bezpłatnej dostawy. Uzupełnij stawki i ograniczenia przed włączeniem.

Nie podłączono API przewoźników, wyboru punktów na mapie, nadawania ani etykiet. Sam Commerce Shipping nie jest klientem API InPost/DPD. Te funkcje wymagają umów, kluczy, danych nadawcy, rzeczywistych wag/gabarytów i wyboru usług operatora. Nie uruchomiono checkoutu wysyłkowego z pozornymi stawkami ani wagami. Typ zamówienia i warianty należy doposażyć w wysyłkę po ustaleniu tych danych. Obecny lokalny test checkoutu nadal korzysta z przykładowej płatności Commerce.

## Firma po NIP

Panel sprawdza sumę kontrolną NIP i ma pobieranie z publicznego wykazu MF oraz z GUS BIR przez bibliotekę `gusapi/gusapi` 6.3.2 i SOAP. GUS wymaga klucza `tv_gus_api_key` w settings.php (przykład integracji powyżej). Przycisk GUS jest nieaktywny bez klucza lub SOAP. Pobranie wypełnia formularz do sprawdzenia, nie zapisuje samoczynnie i nie ustala adresu zwrotów.

W tym środowisku test połączenia z MF zakończył się błędem DNS dla `wl-api.mf.gov.pl`; pobrania rzeczywistych danych nie potwierdzono. GUS nie sprawdzono online bez indywidualnego klucza. Ręczne wprowadzanie danych pozostaje dostępne. Nie przepisano adresu z prywatnych katalogów firm do dokumentów sklepu.

## Kod i sprawdzenia

Źródła: `drupal/web/modules/custom/tv_support`, `tv_checkout` oraz motyw `tavariva_them`. Dokumenty i dane sprzedawcy są konfiguracją, eksportowaną przez `scripts/export-config.ps1`; zgłoszenia są prywatnymi danymi bazy i nie należą do Git. Metody dostaw są encjami treści, odtwarzanymi bez nadpisywania przez `scripts/configure-services.php`. Ten skrypt stosuje domyślne ustawienia Klaro — przejrzyj go przed ponownym użyciem po ręcznej zmianie zgód.

Testy: `node scripts/check-support.cjs`, `scripts/check-support-data.php`, `scripts/check-p24.php` uruchamiane przez skrypt Drush. W przeglądarce tworzą wyłącznie lokalne zgłoszenia z adresem `test-support@tavariva.local`. Dotychczasowe testy katalogu, SEO i checkoutu pozostają dostępne. Formularze, zgody, prywatny panel i bramka z atrapą API przeszły testy na Drupal 11 i 12.

Źródła do dalszej weryfikacji: [forma odstąpienia i potwierdzenie elektroniczne — UOKiK](https://prawakonsumenta.uokik.gov.pl/prawo-odstapienia-od-umowy/forma/), [terminy — UOKiK](https://prawakonsumenta.uokik.gov.pl/prawo-odstapienia-od-umowy/terminy-odstapienie/), [RODO i zgoda — UODO](https://www.uodo.gov.pl/pl/701/4467), [API P24](https://developers.przelewy24.pl/), [GUS BIR](https://api.stat.gov.pl/Home/RegonApi), [API MF](https://www.gov.pl/web/kas/api-wykazu-podatnikow-vat), [Klaro](https://www.drupal.org/project/klaro), [Commerce Shipping](https://www.drupal.org/project/commerce_shipping).
