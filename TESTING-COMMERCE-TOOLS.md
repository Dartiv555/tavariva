# Weryfikacja narzędzi sklepu

Aktualizacja kategorii 1.10: PASS `check-category-updater.php` i `check-category-updater.cjs`. Sprawdzono tworzenie brakujących terminów, menu i aliasów; stabilny plan; zachowanie własnych opisów/nazw i adresów; opcjonalne przywracanie nazw; konflikt hierarchii bez duplikatów; dostęp anonimowy 403; przycisk na natywnej liście; blokadę zmiany opcji po podglądzie oraz pełny zapis przez Batch API. Uzupełniono 44 puste opisy kategorii, ponowny podgląd bez zmian. Trzy własne kategorie testowe usunięto. Regresja: poprawne 391 kategorii i ścieżki 435 produktów Hydrostrefy.

Panel edycji 1.9: PASS `check-product-editor.cjs` oraz `check-product-editor-data.php`. Sprawdzono jeden rząd operacji i sekcji, brak pustego panelu bazowego, zapis czterech oznaczeń i ich widok na karcie produktu, własny alias URL, obecność natywnych ustawień mapy XML, zmianę autora i daty wariantu, zapis między zakładkami, bibliotekę Media, walidację HTML/SKU/EAN, cenę i transakcyjny stan Commerce Stock, telefon oraz formularz bez JS. Potwierdzono zachowanie zdjęć, plików i treści specyfikacji. Własny nieopublikowany produkt testowy usunięto; istniejących produktów nie edytowano.

Porządkowanie uzdatniania wody: PASS `check-water-categories.php` z kopią bazy. Przeniesiono 11 gałęzi, uaktualniono ścieżki 435 produktów, nie dodano kategorii. Wszystkie 391 pozycji mają poprawnych rodziców i linki. Ceny, SKU, projekcje stanów, opisy i stare aliasy są identyczne z kopią. Indeksy trzech katalogów bez zaległości. Powtórny plan migracji: zero przeniesień i zero zmian produktów.

Rozbudowa kategorii: PASS `check-categories.php` z kopią bazy sprzed zmian oraz `check-categories.cjs`. Dodano 347 terminów; razem 391 kategorii w 15 działach. Sprawdzono rodziców taksonomii i menu, unikalne aliasy, brak duplikatów po ponowieniu, zachowanie wszystkich dotychczasowych przypisań produktów i adresów, nową stronę kategorii, filtrowanie Search API przez AJAX oraz większe menu na komputerze i telefonie.

Slider i produkty w menu: PASS `check-merchandising.php` oraz `check-merchandising.cjs --save-test-block`. Sprawdzono pobieranie pól z produktu, link do dostępnego wariantu, skalowanie zdjęć, przewijanie, menu desktop/mobile, brak przepełnienia ekranu, zapis UUID przez natywny formularz bloku i dodawanie slajdów AJAX. Własny wyłączony blok testowy usunięto. Produkty nieopublikowane są pomijane, stany mają tagi unieważniające cache. Audyt po włączeniu slidera: 118 aktywnych rozszerzeń bez deprecated/obsolete.

Kategorie, paginacja i raport zbiorczy: PASS `check-bulk-profit.php` oraz `check-catalog-polish.cjs`. Sprawdzono wszystkie 439 wariantów, globalną stawkę 10% na 20 pozycjach, pięć progów kolorów, cztery braki ceny zakupu, prywatny dostęp 403, przeliczenie całego katalogu przez Batch API, nową paginację AJAX i jej widok mobilny oraz polskie zakładki przy produkcie. Testowy raport usunięto; przeliczenia użytkownika i jego globalną stawkę zachowano. Uzupełniono kategorie, krótkie i pełne opisy 435 produktów, po uprzednim wykonaniu kopii bazy i planu zmian.

Aktualizacja filtrów 1.1.0: PASS `check-facets-data.php`, `check-facets-ajax.cjs` oraz `check-facets.cjs`. Jeden rozwijany panel po prawej zawiera wyszukiwanie, kategorię, parametry i przyciski. Sprawdzono AJAX wartości/liczników/wyników, ceny i adresy pasującego wariantu, fokus i otwarcie panelu, Wstecz/Dalej, ponowienie po błędzie, anulowanie starszego żądania, kontekst strony kategorii, telefon i formularz bez JavaScriptu.

Wyniki lokalne z 20.12.2026, Drupal 11.5.1 / Commerce 3.4 / PHP 8.4 / SQLite:

| Obszar | Wynik |
|---|---|
| Import dostawców | PASS: CSV, XML, JSON, grupowanie wariantów, odseparowanie źródeł, szkice, aktualizacje cen i stanów, powtórzenie importu bez podwojenia zmian, błędne rekordy i indeksowanie. |
| Transport i skala | PASS: Bearer, query auth, prywatne pliki, ograniczenia adresów i przekierowań, paginacja i zatrzymanie powtarzanych stron. 100 000 rekordów CSV + 100 000 XML: około 6 MB dodatkowej pamięci parsera. |
| Interfejs importu | PASS: zapis klucza bez odczytu jego wartości w formularzu, przesłanie pliku, podgląd, prywatny download, odmowa dostępu anonimowego i pobrania pliku klucza, import Batch API. |
| Commerce Stock | PASS: migracja stanu, natywna korekta w edycji wariantu, dokładnie jeden rozchód przy złożeniu zamówienia testowego, zgodność pola indeksowanego, zachowanie lokalnie sprzedanych sztuk przy niezmienionym stanie feedu. |
| Treści | PASS: sześć zwykłych węzłów informacyjnych, natywne menu stopki, Paragraphs zdjęcie/tekst w obu kierunkach i na telefonie. |
| Webform i zgłoszenia | PASS: kontakt, odstąpienie, zwrot z wyborem pozycji, limity ilości, historia statusów, izolacja właścicieli, przyciski przy zamówieniu, kolejka potwierdzeń w lokalnym kolektorze poczty. |
| Opłacalność | PASS: dziesiętne obliczenia, strata, próg rentowności, wynik 54,80 zł przykładu, formularz, zapis / odczyt prywatnego scenariusza i odnośnik z oferty. |
| Marketplace | PASS na atrapach HTTP: trzy adaptery, ERLI grosze i status inactive, Amazon VALIDATION_PREVIEW i cena liczbowa, Allegro PATCH, deduplikacja skrzynki, idempotentne szkice Commerce, zgodność sum, brak rozchodu magazynu, blokady publikacji/rewizji/środowiska, limit 429 i niepewne zapisy. |
| Panel | PASS: nowe ekrany, wielopoziomowe menu, Escape, mobilny pulpit i motyw Default Admin. Claro odinstalowane. |
| Regresja katalogu | PASS: galeria, PDF, kategorie, zmiana wariantu AJAX, dostępność, koszyk, SKU/EAN, biblioteka Media, wyszukiwanie administracyjne i telefon. |
| Utrzymanie | PASS: 116 aktywnych rozszerzeń bez deprecated/obsolete; Composer audit bez zgłoszonych podatności; konfiguracja DB zgodna z eksportem. |
| Drupal 12 | PASS: 87 aktywnych rozszerzeń bez deprecated/obsolete oraz krótki test sklepu, katalogu, informacji i wspólnego panelu. Nowe zależne od contrib narzędzia pozostają w instalacji 11. |

Proces lokalnej kolejki sprawdzono w trybach Run / Start / Status / Stop. Zatrzymanie odbywa się po bieżącej operacji. Po testach usunięto tylko oznaczone konta, zgłoszenia, zamówienia, źródła, produkty, klucze i pliki testowe. Pozostawiono dotychczasowe trzy produkty i zdjęcia użytkownika.

Skrypty testowe w `scripts/` tworzą oznaczone dane i wymagają lokalnego kolektora poczty. Kolejność ponowienia pełnej serii: `check-supplier-import.php`, `check-supplier-transport.php`, `check-service-and-profit.php`, `check-marketplaces.php`, testy przeglądarkowe, `check-service-mail.php`, `cleanup-service-tests.php`, `cleanup-supplier-tests.php`, `check-commerce-tools.php`. Nie uruchamiaj testów tworzących dane na produkcji.

Ograniczenia: nie testowano realnego pobrania Hydrostrefy bez klucza, logowania / publikacji / zamówień na kontach marketplace ani produkcyjnego SMTP. Nie wykonano testów obciążenia serwera lub zapisu setek tysięcy encji. Dokumenty prawne wymagają uzupełnienia i zatwierdzenia. Więcej szczegółów: [importy](SUPPLIER-IMPORT.md), [marketplace](MARKETPLACES.md), [obsługa klienta](WEBFORMS-RETURNS.md).

