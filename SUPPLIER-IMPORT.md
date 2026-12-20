# Dostawcy, pliki i API

Panel: http://127.0.0.1:8080/admin/commerce/suppliers

Moduł `tv_supplier_import` obsługuje wiele niezależnych źródeł CSV, XML, JSON i JSONL. Każde ma mapowanie kolumn, uwierzytelnienie przez Key, harmonogram, rozmiar strony API i wielkość partii. Dostęp wymaga uprawnienia `administer supplier imports`.

## Hydrostrefa

Gotowy profil pobiera `https://hydrostrefa.com/wholesaler.csv` z nagłówkiem Bearer. W edycji źródła wpisz klucz API albo wybierz istniejący Key. Klucza nie podawaj w rozmowie ani w adresie URL. Profil jest domyślnie wyłączony i uruchamiany ręcznie.

Mapowanie zgodne z dostarczonym `hs_stock_csv`: `sku`, `nazwa`, `cena_sprzedazy_brutto`, `waluta_sprzedazy`, `cena_zakupu_brutto`, `stock`, `image_url`. Cena zakupu trafia do prywatnej tabeli importera. Nie jest publicznym polem produktu. Jej walutę sprawdź w pliku źródłowym przed użyciem w kalkulatorze.

Najpierw pobierz plik i podgląd. Sprawdź nagłówki, walutę, stany i mapowanie. Dopiero potem rozpocznij import. Możesz również przesłać własny plik do prywatnego katalogu.

## Duże katalogi

- Pobieranie strumieniowe do pliku prywatnego; domyślny limit 2 GB na plik.
- CSV i XML są czytane kolejno; JSON używa JSON Machine. Dane po normalizacji trafiają do pliku NDJSON z punktami wznowienia.
- Import encji w partiach 50, maksymalnie 200. Błędne rekordy mają osobny raport; zapis pozycji i przesunięcia w pliku jest transakcyjny.
- Paginacja API: parametry strony i limitu; koniec przy pustej stronie, limit stron oraz wykrycie powtarzanego pliku strony.
- Zdjęcia mają osobną kolejkę, ograniczenia typu i rozmiaru. Import produktu nie czeka na wszystkie zdjęcia.
- Search API aktualizuje indeks wariantów przed indeksem produktów. Nowe produkty domyślnie są szkicami.

Uruchamianie lokalnego procesu:

```powershell
./scripts/supplier-worker.ps1 -Action Start
./scripts/supplier-worker.ps1 -Action Status
./scripts/supplier-worker.ps1 -Action Stop
```

Jednorazowy cykl: `-Action Run`. Ten proces obsługuje także kolejki marketplace i powiadomień klienta. Na serwerze produkcyjnym potrzebny jest stały proces CLI lub harmonogram. Samo otwarcie panelu nie zastępuje procesu kolejki. Statusy importów są widoczne w panelu oraz Queue UI.

Zwykły `scripts/start-local.ps1` uruchamia również proces kolejki głównej instalacji w tle. `scripts/stop-local.ps1` zleca jego zatrzymanie. Laboratorium Drupal 12 ma osobny proces serwera i nie uruchamia tego pracownika.

Test parsowania 100 000 rekordów CSV i 100 000 XML wykazał około 6 MB dodatkowej pamięci. To test parsera, a nie deklaracja przepustowości zapisu 200 000 encji ani test obciążenia produkcji. Nie wykonano pobierania rzeczywistego pliku Hydrostrefy bez klucza.

## Identyfikatory i stan

SKU lokalne ma postać `identyfikator_źródła-SKU_dostawcy`, dzięki czemu równe kody z różnych hurtowni nie łączą cudzych produktów. Opcjonalny identyfikator grupy łączy warianty jednego produktu. Import nie przejmuje istniejących obcych SKU.

Commerce Stock jest źródłem stanu. Dotychczasowe pole ilości jest projekcją do list i Search API. Niezmieniony stan dostawcy nie przywraca lokalnie sprzedanych sztuk, także gdy zmieniła się cena. Zmiana stanu w pliku jest jednak nową absolutną migawką. Import nie rezerwuje towaru u dostawcy i nie wysyła mu zamówienia. Brak produktu w pliku nie usuwa automatycznie produktu sklepu.

Domyślnie zachowujemy ręcznie poprawione opisy i zdjęcia. Nadpisanie wymaga opcji źródła. Nie uruchamiaj niezależnych importerów stanów dla tych samych SKU jednocześnie.

Klucze i surowe pliki wymagają kopii prywatnego katalogu poza repozytorium. Eksport konfiguracji zawiera odwołania do Key, nie wartości sekretów. HTTPS jest obowiązkowy dla zdalnych źródeł; przekierowania oraz adresy sieci prywatnych są blokowane.
