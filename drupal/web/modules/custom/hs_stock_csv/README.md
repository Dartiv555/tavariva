# HS Stock CSV 1.7.1 — tabela wariantów, ceny, cenniki i stany

**1.7.1:** przycisk „Pobierz CSV” korzysta z osobnej trasy `/wholesaler/pobierz-csv`, wymagającej zalogowania. Nie interpretuje dodatkowego nagłówka Authorization jako klucza API. Na adresach API (`/wholesaler.csv` i starszym `/moj-cennik.csv`) pusty nagłówek lub Basic nie są traktowane jako klucz modułu — wymagają aktywnej sesji klienta. Błędny nagłówek Bearer nadal jest odrzucany, także gdy istnieje sesja. Klucze, zakres cen grupowych i pliki danych pozostają bez zmian. Po aktualizacji wykonaj `drush cr` i pobierz plik przyciskiem z Wholesaler.

**1.7.0:** strona **Wholesaler** (`/wholesaler`) z wyglądem dopasowanym do szablonu HS, przyciskami CSV/API, polskim formatem kwot, czytelną tabelą i widokiem na telefonie. Odświeżono też stronę klucza i jednorazowe wyświetlenie nowego klucza w aktywnym szablonie Drupala. Własny szablon przycisków zapobiega pokazywaniu lupy zamiast tekstu w szablonie HS. Nowa kolumna `image_url` zawiera pełny adres publicznego obrazu wariantu (Image lub Media), z zastępczym zdjęciem produktu. Dotyczy CSV klienta i eksportu tabeli administratora.

Przy aktualizacji podmień również `hs_stock_csv.module`, katalogi `templates`, `css`, `js` i `config`, następnie wykonaj `drush cr`. Nowe adresy: `/wholesaler`, `/wholesaler/klucz-api`, `/wholesaler.csv`. Stare adresy `/moj-cennik…` pozostają obsługiwane bez zmiany kluczy. Instrukcja dla klienta: [INSTRUKCJA-API.md](INSTRUKCJA-API.md).

**1.6.0:** prywatny cennik klienta w przeglądarce i CSV z indywidualnym kluczem API. Cena zakupu brutto pochodzi z cennika grupy/konta, a cena sprzedaży brutto z pola Price. Dotychczasowy import i tabela administratora pozostają dostępne.

## Udostępnianie cen innym sklepom — konfiguracja 1.6.0

1. Podmień pliki modułu, włącznie z nowymi katalogami `config` i `src/Controller`, oraz wyczyść pamięć podręczną Drupala (`drush cr`). Nie odinstalowuj modułu przy aktualizacji. Nowa funkcja nie wymaga zmiany schematu bazy.
2. Włącz Commerce Pricelist. W jego cennikach typu wariantów produktu przypisz **role klientów** (np. Instalatorzy, Hurtownie) albo konkretne konta klientów. Grupa w tej funkcji oznacza rolę Drupala przypisaną do cennika; osobne moduły grup nie są automatycznie mapowane. Skonfiguruj również sklep, daty i aktywne ceny progu ilościowego 1.
3. Rolom klientów nadaj wyłącznie nowe uprawnienie **Dostęp do własnych cen i klucza API**. Nie potrzebują uprawnień importu ani administracji Commerce Pricelist. Administratorowi nadaj **Konfiguracja udostępniania cenników klientom**.
4. W Commerce → **Udostępnianie cen klientom** (`/admin/commerce/stock-csv/customer-feed`) wybierz sklep, potwierdź kwoty brutto i włącz udostępnianie. Domyślnie jest wyłączone. Używaj HTTPS.
5. Zalogowany klient otwiera **Mój cennik brutto** (`/moj-cennik`). Widzi własną cenę zakupu brutto, standardową cenę sprzedaży brutto i stan. Z tej strony pobiera CSV lub przechodzi do **Mój klucz API** (`/moj-cennik/klucz-api`).
6. Klient generuje własny klucz. Klucz jest pokazywany tylko raz; należy go skopiować do konfiguracji importera drugiego sklepu. W bazie pozostaje tylko skrót, a nie treść klucza. Nowy klucz unieważnia stary. Przycisk unieważnienia natychmiast odbiera dostęp staremu kluczowi.

### Pobieranie CSV przez API

Zalogowany klient pobiera plik w przeglądarce bez wpisywania klucza. Inny sklep pobiera ten sam plik przez HTTPS, wysyłając indywidualny klucz w nagłówku:

```text
GET https://twoj-sklep.pl/moj-cennik.csv
Authorization: Bearer KLUCZ_KLIENTA
```

Klient loguje się, aby zarządzać swoim kluczem; importer automatyczny nie potrzebuje ciasteczka ani hasła do konta. Sam klucz jest poświadczeniem odczytu. Nie daje dostępu do edycji ani do panelu administratora. Nie umieszczaj klucza w URL — endpoint nie akceptuje parametrów `api_key`/`token`. Importer docelowego sklepu musi obsługiwać nagłówek Authorization, nie tylko publiczny adres pliku. PHP/serwer WWW musi przekazywać ten nagłówek do Drupala.

Zablokowanie konta lub odebranie uprawnienia od razu blokuje jego klucz. Zmiana grupy od razu zmienia zakres dostępnych cen. Wyłączenie funkcji w ustawieniach blokuje pobieranie także wcześniej wydanym kluczom. Formularze zarządzania kluczem są chronione mechanizmem CSRF Drupala. Cenniki i klucze nie są publikowane w publicznym katalogu plików ani zapisywane w konfiguracji eksportowalnej jako jawne klucze.

### Zakres i format danych klienta

```csv
sku;nazwa;cena_zakupu_brutto;waluta_zakupu;cena_sprzedazy_brutto;waluta_sprzedazy;stock;image_url
ABC-001;Przykładowy produkt;80.12;PLN;129.990000;PLN;6;https://twoj-sklep.pl/sites/default/files/produkt.jpg
```

CSV: UTF-8 z BOM, separator średnik, kwoty z kropką. **Obie ceny są oznaczone jako brutto.** Są to zapisane kwoty; eksport nie dolicza VAT i nie przelicza walut. Jeśli Price lub cenniki zawierają ceny netto, nie można ich prawidłowo oznaczyć jako brutto samym włączeniem funkcji — potrzebna jest osobna konfiguracja obliczania podatku. Potwierdzenie administratora zapobiega włączeniu eksportu bez sprawdzenia tego warunku.

`image_url` to pełny adres pierwszego dostępnego obrazu wariantu, również z Media. Jeśli wariant nie ma obrazu, używane jest zdjęcie produktu. Eksport respektuje dostęp do pól i Media, a adresy plików prywatnych nie są udostępniane. Brak publicznego zdjęcia daje pustą komórkę. W widoku przeglądarkowym kwoty formatuje Commerce zgodnie z walutą i językiem; CSV zachowuje pełną precyzję źródła.

„Cena zakupu” to cena, za którą klient kupuje od Ciebie, nie Twój wewnętrzny koszt zakupu. Ten koszt ani ceny innych grup nie są eksportowane. Produkty bez własnej ceny grupowej lub bez Price są pomijane. Eksport obejmuje wyłącznie opublikowane warianty i produkty należące do wybranego sklepu, do których właściciel klucza ma dostęp.

Commerce Pricelist sprawdza sklep, daty, aktywność, role i konta klientów. Jeżeli jednocześnie przypisano role i konkretne konta, obie reguły muszą być spełnione. Ogólne cenniki bez przypisanej roli ani konta nie są źródłem ceny zakupu. W razie kilku pasujących cenników obowiązuje kolejność Commerce Pricelist: najmniejsza waga, potem większe ID. Kilka aktywnych cen progu 1 w zwycięskim cenniku blokuje eksport zamiast losowego wyboru kwoty. Wyższe progi ilościowe nie są eksportowane.

`stock` oznacza sumę stanów magazynów dostępnych dla wybranego sklepu i klienta, według konfiguracji Local stock. Wartość jest nieujemna, zaokrąglona w dół do jednostek. Brak danych magazynowych daje puste pole, a nie zmyślone zero. Zakres dotyczy jednego sklepu wybranego przez administratora.

Podgląd ma strony po 50 wariantów katalogu. Produkty bez ceny klienta są pomijane, więc strony mogą zawierać mniej wierszy. CSV obejmuje cały katalog wybranego sklepu do 10 000 wariantów; dla większego katalogu zawęź pobieranie parametrem `?sku=FRAGMENT`. Są to dane pobierane na żądanie, bez harmonogramu odświeżania. Nie jest to feed XML Google Merchant Center.

### Test nowej funkcji

```text
php tests/standalone/customer-feed.php /sciezka/do/commerce
```

Testy izolowane sprawdzają własność kluczy, rotację i unieważnienie, blokadę konta, odebranie uprawnień, izolację dwóch grup, brak dostępu do nieprzypisanych i nieaktywnych cen, brak publikacji produktów, rozdzielenie cen zakupu/sprzedaży brutto, HTTPS i prywatne odpowiedzi CSV. Przed produkcją sprawdź na dwóch kontach klientów działanie uprawnień, przypisań cenników, terminów ważności, pobierania w przeglądarce i rzeczywistego importera drugiego sklepu. W tym katalogu nie ma działającego Drupala; testy z atrapami usług nie zastępują tej próby.

**1.5.1:** po zmianie stanu importer zapisuje wariant po zaksięgowaniu transakcji Commerce Stock, aby istniejące reguły zapisu wariantu mogły przeliczyć dostępność. Nie wymaga włączenia formatu dostępności z 1.5.0.

**1.5.0:** format pola Commerce Stock „Dostępność według Commerce Stock”. Oblicza etykietę przy wyświetlaniu wariantu: powyżej 1 → Dostępny; 1 lub mniej → Na zamówienie. Nie zmienia publikacji ani zasad składania zamówień.

Po podmianie modułu i wyczyszczeniu pamięci podręcznej przejdź do **Zarządzaj wyświetlaniem** typu wariantu. Dla pola Commerce Stock wybierz format **Dostępność według Commerce Stock** w trybie wyświetlania używanym na stronie. Jeśli sklep wyświetla wcześniejszą etykietę z osobnego pola, ukryj to pole w tym widoku. Wariant musi korzystać z usługi Local stock; odczyt uwzględnia magazyny dostępne dla sklepu zgodnie z konfiguracją Commerce Stock.

**1.4.2:** import CSV zaokrągla docelowe stany w dół do pełnych sztuk (np. `27,9` → `27`). Stany ujemne nadal dają 0; ręczna edycja tabeli zachowuje dotychczasową precyzję.

**1.4.1:** opcja „Korekta liczb z eksportu iBiznes” obejmuje także stan magazynowy, np. `27.sie` → `27.08`. Ujemny stan nadal jest importowany jako 0.

**1.4.0:** ujemne ilości z CSV są traktowane jako docelowy stan 0. Nieprawidłowe wpisy tekstowe nadal blokują przygotowanie podglądu dla dopasowanego SKU.

**1.3.0:** opcjonalna korekta cen z eksportu iBiznes: `cze.38` → `6.38`, `02.mar` → `2.03`. W imporcie wybierz separator średnik, zaznacz „Ceny z eksportu iBiznes” i przypisz `SKU`, `Stan`, `Cena Brutto 1` oraz pozostałe kolumny cen do właściwych cenników. Opcja nie jest domyślnie włączona. Sprawdź kwoty w podglądzie.

**Wersjonowanie:** od wydania 1.0.0 stosujemy schemat MAJOR.MINOR.PATCH. Poprawki zwiększają PATCH, zgodne wstecznie funkcje — MINOR, a zmiany niezgodne wstecz — MAJOR. Numer w pliku `hs_stock_csv.info.yml` i nazwie paczki `hs_stock_csv-X.Y.Z.zip` musi być taki sam.

**1.2.0:** wybór 20, 50, 100 lub 500 wariantów na stronę w filtrach tabeli. Kliknij „Wyświetl”, aby zastosować wybór. Do zapisu dużych stron serwer może wymagać ustawienia PHP `max_input_vars = 5000`; w razie obcięcia formularza moduł odrzuci zapis.

**1.1.0:** miniatury z pól Obraz i odwołań Media oraz osobna kolumna aktualnego stanu Commerce Stock.

**1.0.1:** przycisk „Wyświetl” zachowuje wybór cenników, magazynu i filtr SKU oraz przekazuje go do tabeli.

**1.0.0:** pierwsze numerowane wydanie; mapowanie nagłówków CSV dla SKU, stanów, ceny bazowej i cenników oraz poprawka błędu otwierania tabeli wariantów.

Dla **Drupal 11, Commerce 3, Commerce Stock 3**; integracja cenników sprawdzona ze źródłami **Commerce Pricelist 8.x-2.16**. Pricelist jest opcjonalny: bez niego działają cena wariantu, stany i CSV.

## Instalacja aktualizacji

Zastąp pliki modułu i wykonaj `drush cr`. Nie odinstalowuj modułu. Nie ma zmian schematu bazy danych. Usuń stare podglądy importu i przygotuj je ponownie po aktualizacji.

Otwórz **Commerce → Warianty — ceny i stany** (`/admin/commerce/stock-csv/variations`). Nowa zakładka **Ceny i stany wariantów** jest również dostępna na stronie konkretnego produktu (`/product/ID/stock-prices`). Pokazuje wyłącznie jego warianty; lista w Commerce obejmuje cały katalog i ma filtr SKU.

Uprawnienia:
- `import stock csv` — wejście, zapis stanów i eksport;
- `import variation prices csv` — dodatkowo zapis cen bazowych i cennikowych;
- `administer commerce_pricelist` — dodatkowo zapis cen cennikowych;
- dostęp do edycji danego wariantu — wymagany do zapisu z tabeli;
- dostęp do edycji produktu — dodatkowo wymagany dla jego zakładki.

## Korzystanie z tabeli

1. Wybierz magazyn oraz maksymalnie trzy różne cenniki i naciśnij **Wyświetl**. Kolumny pokazują nazwy i ID wybranych cenników. Możesz zostawić cenniki lub magazyn niewybrane.
2. Zdjęcie pochodzi z pola Obraz lub obrazu w Media przypisanego do wariantu. Jeśli go nie ma, tabela szuka zdjęcia produktu. „Aktualny stan” pokazuje ilość wybranego magazynu albo sumę aktywnych magazynów dostępnych dla wariantu, jeśli nie wybrano magazynu. Do edycji pola „Nowy stan” wybierz magazyn i kliknij „Wyświetl”.
3. Wpisz wartości w komórkach. Stan jest wartością docelową wybranego magazynu. Waluta jest widoczna przy cenie; edycja w tabeli zachowuje walutę. Dla nowej ceny cennikowej przyjmuje walutę wariantu.
4. Lub zaznacz wiersze i wybierz szybką operację: ustaw wartość, dodaj kwotę/ilość albo zmień o procent. Ujemna kwota lub procent oznacza obniżkę. Operacja zmienia pola na ekranie, a zapis następuje dopiero po naciśnięciu przycisku pod tabelą. Dodawanie i procent pomijają puste ceny; operacja ustawienia może utworzyć cenę.
5. Naciśnij **Zapisz wszystkie zmiany cen i stanów na tej stronie**. Zapis obejmuje wszystkie zmienione komórki na stronie, niezależnie od zaznaczeń służących do operacji masowej.

Tabela ma **25 wariantów na stronę**. Zapisz zmiany przed przejściem na inną stronę, zmianą filtrów lub eksportem. Eksport odczytuje zapisane dane. Do masowej zmiany całego katalogu użyj eksportu i importu CSV (do 10 000 pozycji).

Puste komórki nie kasują cen ani stanów. Wartość `0` jest zapisywana. Ceny nieujemne: do 13 cyfr przed przecinkiem i 6 po; stan nieujemny: do 9 cyfr i 2 po. Operacja procentowa zaokrągla ceny do 6 miejsc, stany do 2 miejsc; obliczenia cen w przeglądarce używają liczb całkowitych zamiast float.

Ceny cenników dotyczą **progu ilościowego 1**. Inne progi pozostają bez zmian. Brakująca pozycja jest tworzona jako aktywna po podaniu ceny. Istniejąca wyłączona pozycja pozostaje wyłączona. Kilka pozycji dla tego samego wariantu i progu 1 (np. różne waluty) jest traktowane jako niejednoznaczność — tabela blokuje tę komórkę, import/eksport zgłasza błąd zamiast wybierać arbitralnie. Cenniki innych typów encji nie są wyświetlane.

Zapis porównuje oryginalne ceny i stany z aktualnymi danymi. Konflikt powoduje pominięcie całego wariantu. Transakcja bazy obejmuje cenę bazową, ceny cenników i stan jednego wariantu; błąd cofa zmiany tego wariantu. Pozostałe poprawne wiersze zostają zapisane. Wspólna blokada chroni przed innym zapisem tego modułu. Nie blokuje sprzedaży ani integracji zewnętrznych; pozostają ograniczenia pracy równoległej opisane niżej.

## CSV z cennikami

W formularzu **Import CSV** otwórz **Nazwy kolumn CSV**. Wybierz z podpowiedzi nagłówek po wskazaniu pliku lub wpisz go ręcznie. Osobno możesz przypisać indeks (SKU), stan, cenę bazową i walutę oraz cenę i walutę każdego cennika. Pola cenników pojawiają się, gdy włączony jest Commerce Pricelist i są skonfigurowane cenniki wariantów. Puste pole mapowania używa nazwy standardowej, np. `sku`, `quantity`, `price` lub `price_list_7`; stary format nie wymaga konfiguracji. Błędny lub dwukrotnie przypisany nagłówek zatrzymuje przygotowanie podglądu.

Tabela wariantów nie wymusza już zapisywania stanu formularza podczas otwierania strony. Oryginalne wartości są podpisane i sprawdzane przy wysłaniu formularza, aby zachować wykrywanie zmian między wyświetleniem a zapisem.

**Eksportuj CSV** pobiera wszystkie warianty pasujące do zastosowanych filtrów lub danego produktu, wybrany magazyn i wybrane cenniki. Limit: 10 000 wariantów. Format UTF-8 z BOM, separator średnik. Stan jest pusty dla wariantów nieobsługujących wybranego magazynu.

```csv
sku;quantity;price;currency_code;price_list_7;price_list_7_currency;price_list_12;price_list_12_currency
ABC-001;14;129.99;PLN;119.99;PLN;109.99;PLN
ABC-002;0;89.50;PLN;79.50;PLN;;
```

`7` i `12` są **rzeczywistymi ID cenników**, a nie numerami kolumn w tabeli. Dzięki temu zmiana kolejności wybranych cenników nie przenosi cen do innego cennika. Import akceptuje dowolną liczbę takich kolumn, nie tylko trzy.

Zmień dane i otwórz zakładkę **Import CSV** (lub link pod tabelą). Wgraj CSV, wybierz ten sam magazyn dla stanów, sprawdź podgląd wszystkich zmian i zatwierdź. Eksport nie zapisuje numeru magazynu w pliku — wybór magazynu podczas importu jest świadomą decyzją operatora.

- `price_list_ID` — cena progu 1; pusta pozostawia bez zmian;
- `price_list_ID_currency` — opcjonalna waluta; domyślnie obecna waluta pozycji, dla nowej pozycji waluta wariantu;
- plik może zawierać tylko `sku` i `price_list_ID`, bez ceny bazowej i stanów;
- dotychczasowe pliki `sku;quantity` i `sku;price;currency_code` nadal działają;
- nieznane SKU są nadal pomijane, import nie tworzy wariantów;
- kolumny SKU otwieraj w arkuszu jako tekst, aby zachować zera wiodące i literalne indeksy.

## Weryfikacja nowej wersji

```text
php tests/standalone/csv.php
php tests/standalone/import.php /sciezka/do/commerce /sciezka/do/commerce_stock
php tests/standalone/pricelist.php /sciezka/do/commerce
node tests/standalone/worksheet.cjs
```

Testy izolowane obejmują parser rozszerzonego CSV, dotychczasowy import 10 000 pozycji, tworzenie i zmianę cen cennikowych, waluty, cenę zerową, ponowny zapis, konflikt edycji, uprawnienia, ochronę innych progów i dokładność działań masowych. **W tym katalogu nie ma uruchomionego Drupala**: układ tabeli, zakładki, rzeczywisty zapis z formularza i pobieranie CSV wymagają sprawdzenia na kopii sklepu. Te testy nie są testami integracyjnymi Drupala.

---

Poniżej szczegóły dotychczasowego importera, nadal obowiązujące z rozszerzeniem o cenniki opisanym powyżej.

# HS Stock CSV — stany Commerce Stock i ceny Price

Moduł dla Drupal 11, Commerce 3 i Commerce Stock 3.0.0. Nowy CSV ustawia docelowy stan w wybranym magazynie oraz bazową cenę w standardowym polu `price` (**Price**) wariantu produktu. Obsługuje import obu wartości razem, samych stanów albo samych cen. Limit wynosi **10 000 pozycji CSV i 20 MB**. SKU nieobecne w sklepie są automatycznie pomijane.

Stany są aktualizowane przez transakcje API Commerce Stock. Przykład: obecnie 10, CSV 14 → transakcja +4 → stan 14. Historia magazynowa pozostaje zachowana. Ceny są zapisywane przez `setPrice(new Price(...))` i zapis encji wariantu, z zachowaniem precyzji dziesiętnej Commerce. Nie są traktowane jako koszt jednostkowy transakcji magazynowej.

## Aktualizacja istniejącego modułu

1. Rozpakuj ZIP i zastąp pliki w `web/modules/custom/hs_stock_csv`. Nie odinstalowuj modułu.
2. Wyczyść pamięć podręczną Drupala: `drush cr` albo Konfiguracja → Wydajność → Wyczyść wszystkie pamięci podręczne.
3. Zaufanej roli nadaj nowe uprawnienie **Import cen wariantów CSV**. Dotychczasowe uprawnienie **Import stanów magazynowych CSV** pozostaje potrzebne do wejścia do formularza; jego identyfikator nie został zmieniony.
4. Otwórz `/admin/commerce/stock-csv` lub Commerce → **Import stanów i cen CSV**. Wgraj plik i poczekaj na przygotowanie podglądu z paskiem postępu. Podgląd ma strony po 100 pozycji. Zatwierdzenie uruchamia drugi pasek postępu: zapis całego importu.

Nie ma aktualizacji schematu bazy. Otwarte przed aktualizacją podglądy należy przygotować ponownie. ZIP zawiera wyłącznie pliki modułu, przykłady, instrukcję i testy, bez kopii modułów zależnych i narzędzi weryfikacji.

## Pierwsza instalacja

1. Umieść katalog `hs_stock_csv` z ZIP w `web/modules/custom/hs_stock_csv`.
2. Włącz **HS Stock CSV** na stronie Rozszerzenia lub wykonaj `drush en hs_stock_csv -y`, następnie `drush cr`.
3. Nadaj wymienione wyżej uprawnienia zaufanej roli. Sam import stanów wymaga tylko dotychczasowego uprawnienia.
4. Dla importu stanów skonfiguruj **Local stock** dla importowanych wariantów i aktywny magazyn dostępny dla tych wariantów. Import samych cen nie wymaga usługi Local stock dla wariantu ani wybrania magazynu, ale moduły Commerce Stock nadal są zależnościami modułu.
5. Waluty cen muszą być dodane w Commerce → Konfiguracja → Waluty i dopuszczone w ustawieniach pola Price.

## CSV: stany i ceny

```csv
sku;quantity;price;currency_code
ABC-001;14;129,99;PLN
ABC-002;0;89.50;PLN
ABC-003;5,50;;
```

- `sku`: dokładne SKU wariantu produktu; zera wiodące są zachowane. Jeśli nie istnieje w sklepie, wiersz jest pomijany. Import nie tworzy nowych produktów ani wariantów.
- `quantity`: docelowa ilość w wybranym magazynie, nie zmiana do dodania. Nieujemna, maks. 999999999,99, do 2 miejsc po przecinku. Wartość `0` zeruje stan. Pusta komórka pozostawia stan bez zmian.
- `price`: docelowa bazowa cena **Price**, nie **List price**. Nieujemna, do 13 cyfr przed separatorem i 6 po nim, bez separatorów tysięcy, symbolu waluty i notacji naukowej. `0` ustawia cenę zerową, pusta komórka pozostawia cenę bez zmian. Wartość jest zachowana bez obliczeń zmiennoprzecinkowych i bez automatycznego zaokrąglania.
- `currency_code`: trzyliterowy kod waluty, np. PLN, EUR. Bez kodu używana jest obecna waluta Price danego wariantu. Jeśli wariant nie ma obecnej ceny, kod jest wymagany. Podany kod wymaga niepustej ceny. Zmiana kodu waluty zapisuje podaną kwotę w nowej walucie, bez przeliczania kursu.

CSV musi być zapisany w UTF-8 (również z BOM). Separator średnik lub przecinek wybierasz w formularzu. Dla separatora przecinkowego wartości z przecinkiem dziesiętnym muszą być ujęte w cudzysłowy. Nazwy nagłówków są rozpoznawane bez uwzględniania wielkości liter, dodatkowe kolumny są ignorowane. Wiersz dla istniejącego SKU musi zawierać co najmniej jedną niepustą wartość: quantity lub price. Powtórzone istniejące SKU blokuje przygotowanie importu.

## Pomijanie nieznanych indeksów

SKU jest porównywane z rzeczywistym SKU wariantu, z uwzględnieniem wielkości liter i zer wiodących. Jeśli indeks nie występuje w sklepie, jego wiersz jest pomijany jeszcze przed sprawdzeniem ceny, waluty i ilości. Takie dane nie blokują dopasowanych produktów i nie powodują utworzenia nowego wariantu. Liczba pominiętych wierszy jest widoczna w podglądzie i podsumowaniu.

Jeśli wariant zostanie usunięty lub jego SKU zmieni się już po przygotowaniu podglądu, jest pomijany również podczas zapisu. Jeśli żaden indeks nie pasuje, nic nie zostaje zmienione — nawet przy zaznaczonym zerowaniu brakujących SKU. Nagłówki, kodowanie SKU i liczba kolumn muszą nadal być poprawne, ponieważ są potrzebne do odczytania pliku. Limit 10 000 obejmuje wszystkie niepuste wiersze danych, także pomijane.

## Import samych stanów

Dotychczasowy format nadal działa:

```csv
sku;quantity
ABC-001;14
ABC-002;0
```

Brak kolumny `price` pozostawia ceny bez zmian. Nie jest wymagane nowe uprawnienie do cen.

## Import samych cen

```csv
sku;price;currency_code
ABC-001;119,99;PLN
ABC-002;79,50;PLN
```

Magazyn można pozostawić pusty. Stany magazynowe nie są zmieniane. Można też pominąć kolumnę `currency_code`, aby zachować obecne waluty cen wariantów.

Price jest polem wariantu i dotyczy wszystkich sklepów korzystających z tego wariantu, niezależnie od magazynu wybranego dla stanów. Podaj kwotę w tej samej konwencji podatkowej, jak przy ręcznej edycji Price w sklepie; importer nie dolicza ani nie odejmuje VAT. Nie zmienia pola List price, rabatów ani cen zapisanych w złożonych zamówieniach. Cenniki Commerce Pricelist zmienia wyłącznie po podaniu kolumn price_list_ID opisanych powyżej. Własne resolvery cen mogą wpływać na cenę widoczną klientowi.

## SKU nieobecne w pliku

Domyślnie dane takich SKU pozostają bez zmian. Dla pełnego spisu magazynu można zaznaczyć **Wyzeruj SKU nieobecne w pliku**. Opcja zeruje wyłącznie stany pozostałych wariantów Local stock dostępnych w wybranym magazynie. Nie zeruje ich cen. Wymaga quantity dla każdego dopasowanego SKU w pliku, aby import cen nie spowodował przypadkowego zerowania stanów. Podgląd zawiera wszystkie zerowane SKU. Cały katalog oraz podgląd przy tej opcji mogą zawierać maksymalnie 10 000 wariantów.

## Podgląd i zapis

Przygotowanie oraz zapis używają Drupal Batch API i są podzielone na małe operacje wykonywane w kolejnych żądaniach. Podgląd pokazuje obecny i docelowy stan, różnicę ilości, obecną i docelową cenę wraz z walutą. Dane podglądu są przechowywane po stronie serwera, w prywatnym magazynie tymczasowym użytkownika, w częściach po maksymalnie 50 wariantów. Formularz wyświetla 100 pozycji na stronę. Na etapie podglądu stany ani ceny nie są zapisywane.

Przed zapisem każdej pozycji cena i stan są porównywane z podglądem. Jeśli zmieniły się na inne niż docelowe wartości, ta pozycja nie jest zapisywana, a pozostałe są przetwarzane dalej. Podsumowanie pokazuje liczbę zmienionych stanów i cen, pozycji bez zmian, pominiętych indeksów i błędów. Pierwszych 20 błędów jest pokazanych na ekranie; szczegóły błędów zapisu trafiają też do loggera `hs_stock_csv`.

**Przy przetwarzaniu partiami transakcja bazy obejmuje jeden wariant, nie cały plik.** Stan i cena pojedynczego wariantu są zapisywane razem. Błąd zapisu cofa obie zmiany tej pozycji, natomiast wcześniej zakończone pozycje pozostają zapisane. Również po przerwaniu całego importu wcześniejsze zapisy pozostają w bazie; podsumowanie informuje o tym. Zewnętrzne działania własnych hooków lub subskrybentów (np. wysyłka do API) nie są objęte wycofaniem.

Ponowny import tych samych wartości nie tworzy zbędnych transakcji magazynowych ani zapisów cen. Ponowne wgranie starego spisu po sprzedaży ustawi jednak ponownie ilości z tego spisu — CSV jest źródłem docelowych stanów.

## Limity i praca równoległa

- Maks. 10 000 wierszy danych i 20 MB na import. Zerowanie brakujących SKU obsługuje katalog do 10 000 wariantów.
- Limit przesyłania po stronie PHP i serwera WWW musi pozwalać na rozmiar pliku. Dla plików do 20 MB przykładowe ustawienia PHP to `upload_max_filesize = 20M` oraz `post_max_size = 32M`. Moduł nie zmienia ustawień serwera.
- Pozostaw otwartą stronę z paskiem postępu aż do zakończenia przygotowania lub zapisu. Nie uruchamiaj ponownie tego samego podglądu. Zatwierdzony podgląd jest oznaczany jako użyty, a jego dane są usuwane po zakończeniu. Nieużywane podglądy wygasają zgodnie z ustawieniami PrivateTempStore Drupala (domyślnie po tygodniu).
- Blokada chroni przed równoległymi importami tego modułu. Nie synchronizuje sprzedaży, edycji wariantów ani innych integracji. Dokładną synchronizację spisu wykonuj przy wstrzymanych procesach zmiany stanów i cen; sprawdzenie podglądu nie usuwa ryzyka zmiany w trakcie samego zapisu.
- Przy cenach działają walidatory pola Price. Własne hooki i integracje sklepu wymagają sprawdzenia na jego kopii.

## Weryfikacja

Lokalne testy parsera:

```text
php tests/standalone/csv.php
```

Testy przepływu podgląd → zatwierdzenie, z rzeczywistą klasą Price z Commerce 3 oraz atrapami usług Drupala w pamięci:

```text
php tests/standalone/import.php /sciezka/do/commerce /sciezka/do/commerce_stock
```

Wymagają PHP z rozszerzeniem bcmath. Są to testy izolowane; nie zastępują testu na uruchomionym Drupalu. Kod API sprawdzono na oficjalnych źródłach Commerce 3.0.0 i Commerce Stock 3.0.0.

Testy izolowane obejmują pełne przygotowanie i zapis 10 000 pozycji przez callbacki batch, podział podglądu na strony, pomijanie nieznanych indeksów (także z błędnymi wartościami), usunięcie wariantu po podglądzie, zerowanie pełnego katalogu, limit 10 001 wierszy, kontrolę uprawnień i wycofanie obu zmian jednego wariantu przy błędzie.

Przed użyciem na produkcji sprawdź te scenariusze na kopii sklepu, szczególnie rzeczywisty przebieg obu pasków postępu i wpływ własnych hooków. W tym katalogu nie ma uruchomionej instalacji Drupala, więc testy izolowane nie potwierdzają rzeczywistego czasu przetwarzania 10 000 wariantów w danym sklepie.

Dokumentacja cen Commerce: https://docs.drupalcommerce.org/v2/developer-guide/pricing/prices/

Dokumentacja Drupal Batch API: https://api.drupal.org/api/drupal/core%21includes%21form.inc/function/batch_set/11.x

