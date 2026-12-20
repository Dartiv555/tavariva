# Hydro Strefa Slider 1.9.1

Wersja 1.9.1 dzieli edycję slajdu na dwie równe kolumny. Po lewej są zdjęcia, treść i linki, a po prawej gradient tła, czcionki i kolory przycisków. W wąskim formularzu ustawienia wyglądu znajdują się pod treścią. Po aktualizacji z 1.9.0 wykonaj `drush cr`.

W edycji slajdu zdjęcia komputera i telefonu są obok siebie. Wąski formularz układa je pionowo. Sekcja **Czcionki i kolory przycisków** umożliwia ustawienie osobnych stylów dla etykiety, tytułu, wyróżnienia, opisu i obu przycisków. Wybierz czcionkę systemową lub jeden z dostępnych krojów. Jeśli urządzenie nie ma wybranego kroju, użyje czcionki zastępczej. Rozmiar 10–96 px na ekranach do 640 px zmniejsza się o 20% z zaokrągleniem do pełnych pikseli i dolną granicą 10 px.

Wybierz kolor z palety lub wpisz kod HEX, np. #184675. Usunięcie kodu przywraca domyślny kolor. Przyciski mają osobne ustawienia tekstu, tła, obramowania i tła po najechaniu. Zapisz blok, aby zastosować zmiany. Przy aktualizacji z 1.8.2 podmień pliki i wykonaj drush cr.

Wersja 1.8.2 przenosi uchwyt i strzałki na prawą stronę nagłówka i pokazuje zapisane slajdy jako zwinięte. **Dodaj slajd** odświeża formularz z nowym pustym slajdem. **Usuń slajd** usuwa go z listy, a zapis bloku usuwa go z wyświetlanego slidera. Zdjęcia wybiera się przyciskiem **Wybierz lub dodaj zdjęcie**. Po podmianie plików uruchom `drush cr`.

Wersja 1.8.1 pozwala zmieniać kolejność przeciągając slajd za uchwyt przy nagłówku. Strzałki obok uchwytu przesuwają slajd o jedno miejsce i działają również na telefonie. Slider wyświetla slajdy od góry listy. Zmiany zatwierdza zapis bloku. Po podmianie plików z wersji 1.8.0 uruchom `drush cr`.

Wersja 1.8.0 zmniejszyła tytuł i wyróżniony wiersz na komputerze i telefonie. W edycji bloku kliknij **Dodaj slajd**, wprowadź treść i zaznacz **Wyświetlaj slajd**, aby go pokazać. Przycisk **Usuń slajd** odłącza slajd od bloku, a jego obrazy pozostają w bibliotece mediów. Limit 20 obejmuje slajdy włączone i wyłączone.

Aktualizacja z 1.7.1 wymaga podmiany plików i uruchomienia `drush cr`. Zapisane slajdy zachowują dotychczasową kolejność do czasu jej zmiany w formularzu.

Wersja 1.7.1: tytuły slajdów ustawione wcześniej jako H2 są wyświetlane jako akapity `<p>` z tą samą klasą `hs-slider__title`. Rozmiar, grubość, kolor, wyróżniony wiersz i style mobilne pozostają zachowane. Opcja H1 pozostaje dostępna. Po podmianie plików wyczyść cache Drupala; aktualizacja bazy nie jest potrzebna.

Responsywny slider dla Drupal 11.2 lub nowszego, przygotowany pod moduły rdzenia Media i Media Library na instalacji Drupal 11.4.8, również ze sklepem Commerce 3. Każde umieszczenie bloku ma własną konfigurację do 20 slajdów. Nie wymaga Media Library Form Element ani innych dodatków do biblioteki.

## Instalacja i aktualizacja

Wersja 1.7.0 dodaje sekcję **Gradient tego slajdu** w każdym slajdzie. Zaznacz **Użyj własnego gradientu dla tego slajdu**, aby ustawić jego kolory, krycie, kierunek i krycie na telefonie. Zaznaczenie własnego gradientu i odznaczenie **Włącz gradient** usuwa gradient tylko na tym slajdzie. Bez własnego gradientu slajd dziedziczy aktualne ustawienia bloku. Dotychczasowe slajdy domyślnie nadal korzystają z gradientu bloku. Ustawienia zapisują się jako statyczne zmienne CSS, bez nowego skryptu frontendu. Aktualizacja: podmień pliki i wyczyść cache, bez aktualizacji bazy.

Wersja 1.6.0 dodaje **Gradient tła** w konfiguracji każdego bloku: włączenie/wyłączenie, dwa kolory, krycie początku i końca, osobne krycie końca na telefonie oraz kierunek 0–360°. Ustawienia gradientu są wspólne dla slajdów danego bloku. Gradient jest statycznym CSS, bez dodatkowego JavaScript ani ciągłego przeliczania. Po aktualizacji podmień pliki i wyczyść cache; nowe ustawienia otrzymają wartości domyślne, bez aktualizacji bazy.

Optymalizacja frontendu w 1.6.0: pusty slider nie dołącza zasobów, pojedynczy slajd dołącza wyłącznie CSS, wiele slajdów dołącza niewielki skrypt przewijania. Obserwator widoczności i nasłuchiwanie zmiany widoczności karty powstają tylko przy aktywnym autoplay. Biblioteka mediów i jej skrypt są dołączane wyłącznie do formularza administracyjnego. Animacje używają opacity/transform, bez animowania wymiarów i bez stałej pętli JavaScript. Włączenie agregacji CSS/JS w Konfiguracja → Wydajność dodatkowo ograniczy liczbę żądań. Nie mierzono czasu ładowania ani obciążenia na docelowym sklepie; moduł nie daje gwarancji zerowego wpływu na wydajność.

Największy wpływ mają zdjęcia: przed dodaniem do Media przygotuj wersję desktop ok. 1920 × 800 px i osobną mobilną, najlepiej WebP/JPG po kompresji. Moduł podaje przesłany rozmiar i nie kompresuje obrazów automatycznie.

Wersja 1.5.4 przekazuje wybór z biblioteki do pola oznaczonego w aktualnie otwartym formularzu, zamiast polegać na identyfikatorze HTML po przebudowie AJAX. Przycisk oznacza aktywne pole i jego podgląd; odpowiedź biblioteki aktualizuje właśnie tę parę. To poprawka dla przypadku, gdy okno zamykało się po wyborze, lecz pole slajdu pozostawało puste. Podmień pliki, wyczyść cache i zamknij oraz ponownie otwórz formularz bloku. Aktualizacja bazy nie jest potrzebna. Integracja PHP/Drupal nadal wymaga weryfikacji na docelowej instalacji.

Wersja 1.5.3 poprawia typ parametru `uid` w stanie Media Library: jest tekstem od początku, tak jak po przesłaniu przez HTTP. Poprzedni typ liczbowy zmieniał serializację używaną do podpisu i mógł powodować błąd `Invalid media library parameters specified` przy wgrywaniu, wyszukiwaniu lub zatwierdzaniu zdjęcia. Test regresji zawiera teraz przekazanie stanu przez rzeczywisty ciąg parametrów i odtworzenie go przez `MediaLibraryState::fromRequest`. Test PHP nie został uruchomiony w lokalnym środowisku bez Drupala/PHP.

Przy aktualizacji do 1.5.3 podmień pliki i wykonaj `drush cr`. Zamknij stare okno biblioteki oraz otwórz formularz bloku od nowa, aby otrzymał nowy podpis parametrów. Aktualizacja bazy nie jest potrzebna.

Wersja 1.5.2 otwiera bibliotekę przyciskiem Form API i callbackiem `MediaLibraryWidget::openMediaLibrary` rdzenia Drupala. Identyfikator pola jest jawnie ustawiony przez `#id` i zachowany podczas przebudowy formularza AJAX. Sprawdzenie dostępu akceptuje także wielkie litery i podkreślenia w losowych identyfikatorach generowanych przez Drupal podczas AJAX — wcześniejszy wzorzec mógł odrzucać poprawny identyfikator i blokować okno. Przy aktualizacji z 1.5.1 zastąp pliki, wykonaj `drush cr` i otwórz formularz bloku ponownie. Aktualizacja bazy nie jest potrzebna.

Wersja 1.5.1 usuwa odczyt `SubformState::getValue()` podczas początkowego budowania formularza bloku. W tym momencie Drupal może jeszcze nie znać rodziców podformularza, co powoduje wyjątek przy umieszczaniu bloku. Wersja 1.3.0 miała dodatkową zależność od Media Library Form Element; obecna wersja korzysta tylko z Media i Media Library rdzenia.

Przy problemie z dodawaniem bloku zastąp pliki wersją 1.5.1, a następnie uruchom `drush cr`. W panelu możesz użyć **Konfiguracja → Wydajność → Wyczyść wszystkie pamięci podręczne** (`/admin/config/development/performance`). Jeśli moduł jest wyłączony, włącz go w **Rozszerzenia**. Nie odinstalowuj modułu w celu odświeżenia — usunęłoby to jego konfigurację bloków.

Aktualizacja bazy (`drush updb` lub `/update.php`) jest potrzebna dla wcześniej zapisanych slajdów z bezpośrednimi plikami w wersji 1.0.0, aby uruchomić istniejącą migrację 11001. Sam slider nie tworzy własnych tabel. Wersja 1.5.1 nie dodaje zmian schematu bazy. Jeśli po wyczyszczeniu cache nadal występuje błąd, sprawdź **Raporty → Ostatnie wpisy dziennika** (`/admin/reports/dblog`, przy włączonym Database Logging) lub log PHP i przekaż dokładny komunikat.

Dodałem test regresji Drupala `tests/src/Kernel/BlockConfigurationFormTest.php`: wykrywanie pluginu, początkowy formularz bez przypisanych rodziców podformularza i obecność serwisu biblioteki. Test nie został uruchomiony lokalnie, ponieważ nie ma tu Drupala ani PHP.

1. Skopiuj folder `hs_slider` do `web/modules/custom/hs_slider` (lub `modules/custom/hs_slider`, zależnie od struktury instalacji). Przy aktualizacji zastąp pliki poprzedniej wersji.
2. Włącz moduły i wyczyść cache:

   ```sh
   drush en media media_library hs_slider -y
   drush cr
   ```

3. W **Struktura → Typy mediów** musi istnieć typ ze źródłem **Obraz**. Nazwa maszynowa może być dowolna. Sprawdź ustawienia formularza biblioteki tego typu i wymagane pola.
4. Dodaj blok **Hydro Strefa — slider** przez **Struktura → Układ bloków**. Wyłącz tytuł samego bloku i ustaw region oraz widoczność, np. `<front>`.

Przy aktualizacji z wersji 1.1.0, 1.2.0 lub 1.3.0 wystarczy podmiana plików i wyczyszczenie cache. Referencje Media są zachowane; nowa aktualizacja bazy nie jest potrzebna. Nie ma nowych zależności do instalowania przez Composer. Jeśli Media Library Form Element jest już używany przez inne moduły, pozostaw go — slider nie wymaga jego usuwania.

Przy aktualizacji z 1.0.0 uruchom również `drush updb -y` lub `/update.php` przed edycją starych bloków. Aktualizacja 11001 przenosi stare referencje plików do Media. Wykorzystuje istniejące opublikowane Media z tym samym plikiem w wybranym typie albo tworzy nowe opublikowane Media; nie usuwa zdjęć. Zrób wcześniej kopię bazy i plików.

## Wybieranie i dodawanie zdjęć

Zalecane wymiary zdjęć (szerokość × wysokość): **komputer 1920 × 800 px**, **telefon 800 × 1200 px**. Przy obu polach w konfiguracji slajdu widnieją te wskazówki. Przygotuj WebP lub JPG po kompresji: orientacyjnie 200–400 KB dla komputera i 100–200 KB dla telefonu. To cele kompresji, a nie ograniczenia uploadu. Zdjęcie mobilne jest używane do szerokości ekranu 640 px; gdy go nie wybierzesz, zostanie użyte zdjęcie główne. Baner dopasowuje wysokość do treści i wypełnia obszar zdjęciem, więc żaden jeden rozmiar nie gwarantuje widoczności całego kadru na każdym ekranie. Ważne elementy trzymaj z dala od krawędzi i ustaw odpowiednią pozycję zdjęcia. Nie dodawaj tekstów ani przycisków do samego zdjęcia — użyj pól slajdu.

Aktualizacja z 1.6.0 do 1.6.1 zmienia tylko opisy w formularzu i instrukcję: podmień pliki oraz wyczyść cache. Nie wymaga aktualizacji bazy i nie dodaje zasobów frontendu.

Przy tle głównym i mobilnym kliknij **Wybierz lub dodaj zdjęcie**. W standardowym oknie Media Library z miniaturami wybierz istniejący obraz albo skorzystaj z części dodawania nowego obrazu. Wgraj plik, uzupełnij wymagane pola Media i zatwierdź jego wybór. Podgląd w slajdzie zostanie odświeżony bez przeładowania całego formularza. Następnie zapisz blok. Każde pole pozwala wybrać jeden obraz. **Usuń wybór** odłącza zdjęcie od slajdu, pozostawiając je w Media.

Dodawanie, walidację plików, lokalizację zapisu i wymagane pola obsługuje standardowa biblioteka mediów Drupala. Limity rozmiaru i formaty wynikają z konfiguracji pola obrazów oraz serwera. Moduł nie wyświetla osobnego formularza uploadu ani pola autouzupełniania.

Redaktor potrzebuje uprawnienia do administrowania blokami, wyświetlania Media i dostępu do biblioteki mediów. Dodawanie nowych obrazów wymaga także uprawnienia do tworzenia danego typu Media. Jeżeli część dodawania nie jest widoczna, sprawdź te uprawnienia i konfigurację typu Media. Biblioteka tworzy Media podczas dodawania w swoim oknie; anulowanie późniejszej edycji bloku nie usuwa utworzonego Media.

Wybór obejmuje typy ze źródłem Obraz; Video Embed Media i pozostałe typy wideo nie są używane jako tło. Nie ma potrzeby zmiany modułów HS Loyalty ani innych modułów z listy. Biblioteka musi mieć standardowy widok `media_library` z wyświetlaniem `widget`. Jeśli typ obrazów jest niedostępny, formularz pokazuje informację i zachowuje istniejące referencje.

## Wygląd i działanie

W konfiguracji bloku wybierz **Efekt przejścia**: bez animacji, zanikanie (domyślnie), przesunięcie poziome, przesunięcie pionowe lub delikatne przybliżenie. Pole **Czas przejścia** ustawia długość animacji od 100 do 2000 ms (domyślnie 600 ms). Efekt jest wspólny dla slajdów danego bloku i działa także przy ręcznym przewijaniu. Preferencja ograniczenia ruchu wyłącza efekty. Starsze bloki otrzymują domyślne zanikanie; przy aktualizacji z 1.4.0 podmień pliki i wyczyść cache — aktualizacja bazy nie jest potrzebna.

- Zdjęcie z granatowym gradientem, etykieta, tytuł z niebieskim drugim wierszem, opis i dwa przyciski.
- Osobne zdjęcie na telefon i pozycja kadru. Zalecane tło: 1920 × 800 px, skompresowany WebP/JPG ok. 200–400 KB. Obrazy są podawane w przesłanym rozmiarze.
- Tła są dekoracyjne (pusty `alt`); treść slajdu wpisuj w pola tekstowe. Opis zapisany w Media może służyć innym miejscom używającym tego obrazu.
- Lekki frontend bez Swipera i dodatkowych zewnętrznych bibliotek. Pierwszy obraz ma priorytet, kolejne korzystają z leniwego ładowania.
- Autoplay domyślnie wyłączony; pauza przy fokusie, najechaniu, ukrytej karcie i poza ekranem. Preferencja ograniczenia ruchu wyłącza automatyczne przewijanie. Obsługa klawiatury i gestów.
- Jeden slajd nie pokazuje nawigacji. Bez JavaScript widoczny jest pierwszy aktywny slajd.
- Wybierz region pełnej szerokości w motywie. Slider wypełnia region, lecz respektuje ograniczenia szerokości motywu.
- Kolor możesz zmienić w CSS motywu: `.hs-slider { --hs-accent: #8eb7d9; }`.
- Przyciski mogą prowadzić do produktów Commerce, katalogu lub dowolnej podstrony. Obsługiwane są ścieżki od `/`, http/https, mailto i tel.
- Niedostępne Media nie są wyświetlane użytkownikom bez dostępu. Cache uwzględnia Media i wynik sprawdzenia uprawnień.
- Eksport konfiguracji nie przenosi encji Media ani plików. Przenieś również treści i katalog plików.

## Weryfikacja

Na docelowym Drupalu sprawdź otwarcie biblioteki dla obu teł, wybór istniejącego obrazu, dodanie nowego, wymagane pola Media, usunięcie wyboru, zapis i ponowną edycję. Sprawdź dwa bloki na jednej stronie, przypisanie zdjęcia do właściwego slajdu po operacjach AJAX i zachowanie zmian tekstów podczas wyboru zdjęć. Sprawdź brak możliwości dodawania bez uprawnienia do tworzenia Media oraz widoczność zdjęć dla anonimowego użytkownika.

W środowisku przygotowania nie ma instalacji Drupal ani PHP. Integracja okna biblioteki i składnia PHP wymagają sprawdzenia na docelowym środowisku; nie były uruchomione na hydrostrefa.com. Sprawdzono składnię nowego JavaScript i test odłączania jednego obrazu bez zmiany drugiego (`node --test tests/media-picker.test.cjs`). Wcześniejsze cztery testy JavaScript slidera przeszły (`node --test tests/slider.test.cjs`). Testy z uproszczonym DOM nie sprawdzają integracji biblioteki Media.

Dokumentacja API rdzenia: [MediaLibraryOpenerInterface](https://api.drupal.org/api/drupal/core!modules!media_library!src!MediaLibraryOpenerInterface.php/11.x), [MediaLibraryState](https://api.drupal.org/api/drupal/core!modules!media_library!src!MediaLibraryState.php/11.x). Integracja korzysta z podpisanego stanu biblioteki, własnego serwisu otwierającego i standardowej trasy `media_library.ui`. Wybór jest ograniczony do jednego obrazu, dostępnego dla bieżącego użytkownika. Serwis sprawdza uprawnienie do administracji blokami i zgodność użytkownika z podpisanym stanem.
