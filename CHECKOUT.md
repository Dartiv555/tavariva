# Checkout Tavariva

Checkout korzysta z istniejącego Drupal Commerce, jego walidacji, profili, płatności i kontroli dostępu. Moduł `tv_checkout` 1.1.0 zmienia prezentację formularza i normalizuje polskie kody pocztowe. Motyw `tavariva_them` 1.2.0 dostarcza układ, podsumowanie i style wyłącznie dla checkoutu.

## Przebieg

1. Wybór zakupu bez konta albo logowania. Zakup bez konta jest pierwszą opcją; żadne dane nie są wymagane do samego przejścia dalej.
2. Jeden adres e-mail, dane rozliczeniowe i aktywna metoda płatności. Przegląd formularza nie wymaga ponownego wpisywania e-maila. Zalogowany klient również może sprawdzić i zmienić e-mail zamówienia.
3. Przegląd produktów, rzeczywistej ceny, wybranego wariantu, danych i płatności. Link „Popraw dane” wraca do formularza z zachowanymi wartościami. Regulamin nie jest domyślnie zaznaczony; przycisk końcowy brzmi „Zamawiam i płacę”.
4. Potwierdzenie z numerem zamówienia i rzeczywistym statusem płatności. Samo zapisanie zamówienia nie powoduje wyświetlenia „Opłacone”; status pochodzi z Commerce. Gotowe zamówienie nie oferuje już linku „Zmień” w podsumowaniu.

Wskaźnik pokazuje trzy etapy: Dane, Podsumowanie, Potwierdzenie. Logowanie jest częścią etapu Dane, a przekierowanie do operatora płatności częścią finalizacji. Nie wyświetlamy linków pozwalających ominąć walidację etapów.

## Układ i obsługa

- Uproszczony nagłówek i stopka z pomocą, regulaminem, prywatnością, odstąpieniem oraz ponownym otwarciem ustawień cookies.
- Na komputerze formularz i przyklejone podczas przewijania podsumowanie; na telefonie podsumowanie znajduje się przed przyciskiem kontynuacji/zapłaty.
- Podsumowanie zawiera jedną nazwę produktu, miniaturę, wariant, ilość i cenę z zamówienia. Zdjęcia respektują dostęp do mediów. Rozliczenie używa danych i korekt Commerce, bez własnego przeliczania wartości po stronie JavaScript.
- Kod rabatowy jest w rozwijanej sekcji. Błędny kod nie usuwa wpisanych danych; dalej działa natywna obsługa AJAX Commerce. Komunikaty kuponów uzupełniono po polsku.
- Włączono rdzeniowy `inline_form_errors`. Błędy są widoczne przy polach; wymagane dane i akceptacja regulaminu nadal są sprawdzane na serwerze. Działa obsługa klawiaturą i przeglądarkowy autofill.
- Polski kod `00123` lub `00 123` jest normalizowany do `00-123`; niepoprawny kod wyświetla podpowiedź formatu. Adresy innych krajów pozostają przy walidacji modułu Address.
- Formularz sygnalizuje wysyłanie i blokuje ponowne zdarzenie submit w trakcie tej samej nawigacji. Nie wyłącza prawdziwego przycisku ani nie zmienia jego wartości wysyłanej do Drupal Form API. To ułatwienie interfejsu; weryfikacja i księgowanie płatności nadal należą do Commerce i bramki.
- Lokalna bramka przykładowa jest wyraźnie oznaczona jako testowa. Konfiguracja rzeczywistych płatności i kurierów pozostaje opisana w [CUSTOMER-SERVICE.md](CUSTOMER-SERVICE.md); nie włączono nieaktywnych usług ani fikcyjnych kosztów dostawy.

## Odtwarzanie i testy

`scripts/configure-checkout.php` stosuje domyślny układ paneli i brakujące polskie tłumaczenia komunikatów. Skrypty instalacyjne wywołują go automatycznie. Przy ponownym uruchomieniu przejrzyj ustawienia: skrypt ustawia m.in. pojedynczy e-mail i etykiety paneli. Konfigurację aktywnego sklepu eksportuje `scripts/export-config.ps1`; tłumaczenia interfejsu pozostają także zapisane w tym skrypcie, ponieważ nie są eksportem YAML.

`node scripts/check-checkout-ui.cjs` sprawdza widok mobilny i komputerowy, zakup bez konta, błędny kupon przez AJAX, błędny i normalizowany kod pocztowy, zachowanie danych, powrót do edycji i obowiązkową akceptację regulaminu. Na głównej instalacji kończy przed złożeniem zamówienia. Zmienna `TAVARIVA_TEST_URL=http://127.0.0.1:8081` pozwala dodatkowo zakończyć testowe zamówienie wyłącznie po sprawdzeniu znacznika odizolowanego podglądu. Wyniki i zrzuty trafiają do `.local/checkout-ui/drupal11/` oraz `.local/checkout-ui/drupal12/`.

Pełny zakup z testową kartą, walidacją i zapisem akceptacji regulaminu przeszedł na Drupal 12; sprawdzenie danych zapisu wykonuje `scripts/check-preview-order.php`. Nowy wygląd działa również na Drupal 11. Testy nie obciążają rzeczywistej karty.
