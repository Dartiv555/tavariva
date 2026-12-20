# Allegro, ERLI i Amazon

Panel: http://127.0.0.1:8080/admin/commerce/marketplaces

Osobne moduły `tv_allegro`, `tv_erli`, `tv_amazon` dostarczają adaptery. `tv_marketplace` zapewnia ustawienia, prywatny magazyn kluczy przez Key, lokalne szkice ofert, skrzynkę zamówień i trwałą kolejkę. Uprawnienie: `administer tavariva marketplaces`.

## Uruchomienie konta

Połączenia i publikacja są domyślnie wyłączone. W ustawieniach kanału wybierz środowisko i sklep Commerce, podaj dane konta i zapisz sekrety w polach hasła lub istniejących Key. Wartości nie wracają do formularza i nie trafiają do konfiguracji eksportowanej. Wybór środowiska nie przenosi ofert między kontami.

- Allegro: Client ID, Client secret, adres powrotu podany w panelu, autoryzacja OAuth konta. Uzupełnij kategorię, cennik dostawy i dokumenty posprzedażowe. Sandbox jest osobnym kontem.
- ERLI: klucz API oraz rynek. Sandbox wymaga udostępnienia przez ERLI. Cenniki dostaw i dokumenty są wskazywane nazwą zgodnie z API.
- Amazon: LWA Client ID / secret, refresh token, Seller ID, Marketplace ID, region i productType. Konto musi mieć role dostępu do danych zamówień. Nie obchodzimy ograniczeń danych osobowych API.

Przycisk sprawdzenia połączenia wykonuje zapytanie odczytujące. Ustawienia należy wcześniej zapisać. Wymagana będzie konfiguracja aplikacji i zgód u każdego operatora.

## Oferty

Wybierz wariant i wygeneruj szablon. Uzupełnij JSON o wymagane parametry kategorii, dokumenty i dane bezpieczeństwa produktu. Zapis lokalnego szkicu nie wysyła danych. Dostępny jest odnośnik do kalkulatora opłacalności z wybranym kanałem i wariantem.

Wysłanie nieaktywnej oferty: Allegro i ERLI otrzymują status nieaktywny; Amazon używa `VALIDATION_PREVIEW`. Publikacja wymaga osobnego zezwolenia połączenia, jawnego zlecenia oraz opublikowanego produktu i wariantu. Zdjęcia muszą mieć publiczne adresy HTTPS. Lokalny adres 127.0.0.1 nie będzie dostępny dla operatora.

API może przyjąć operację asynchronicznie. Status `submitted` oznacza wysłanie, nie potwierdzoną aktywność. Sprawdź status oferty po zakończeniu operacji. Po niepewnym wyniku zapisu sprawdź ofertę na marketplace przed ponownym wysłaniem.

Zadania są przypisane do konta, środowiska i rewizji szkicu. Zmiana tych danych blokuje stare zadanie. Limity API powodują opóźnienie ponowienia; zapisów z niepotwierdzonym wynikiem nie powtarzamy automatycznie. Kontrola nie zastępuje wymagań kategorii i walidacji operatora.

## Zamówienia

Zleć pobranie od wybranej daty. Wynik trafia do prywatnej skrzynki i jest deduplikowany w obrębie konta / środowiska / numeru zamówienia. Paginacja jest obsługiwana kolejką. Mapowanie SKU można poprawić ręcznie.

Po kontroli pozycji, waluty i sumy można utworzyć **szkic Commerce**. Operacja jest idempotentna, zachowuje ceny źródłowe i dostawę, nie oznacza zapłaty i nie rozchoduje magazynu. Różnica sum, brakujące ceny lub niewyjaśnione rabaty blokują konwersję. Adres źródłowy pozostaje w metadanych do weryfikacji; uzupełnij natywny profil rozliczeniowy/dostawy przed dalszą realizacją. Zamówienia FBA wymagają odrębnego obiegu.

Nie wdrożono automatycznej obsługi refundacji, etykiet marketplace, potwierdzania wysyłek ani ciągłej synchronizacji rezerwacji między kanałami. To interfejs przygotowania ofert i pobierania zamówień do kontroli, a nie kompletny wielokanałowy OMS. Cykliczne pobieranie zamówień wymaga dodatkowego harmonogramu; obecnie uruchamia się je z panelu.

Testy lokalne obejmują odpowiedzi atrap HTTP: trzy adaptery, formaty cen, szkice, deduplikację, konwersję do Commerce, zgodność sum, brak rozchodu magazynu, blokady publikacji i środowiska, limit 429 i niepewne zapisy. Bez danych kont nie wykonano autoryzacji i publikacji u operatorów ani pełnego testu ich zamówień. Integracje wymagają prób na kontach testowych i sprawdzenia wymagań wybranych kategorii przed produkcją.

Źródła kontraktów API: [Allegro REST](https://developer.allegro.pl/documentation/), [ERLI](https://pomoc.erli.pl/dokumentacja-api/), [Amazon Orders](https://developer-docs.amazon.com/sp-api/reference/searchorders), [Amazon Listings](https://developer-docs.amazon.com/sp-api/reference/putlistingsitem).
