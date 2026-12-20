# Kategorie produktów Tavariva

Struktura została rozbudowana na podstawie sposobu grupowania asortymentu w [Allegro — Elektronika](https://allegro.pl/dzial/elektronika), [Allegro — Dom i ogród](https://allegro.pl/dzial/dom-i-ogrod), [Allegro — Sport i turystyka](https://allegro.pl/dzial/sport-i-turystyka) oraz głównych działów [OLX](https://www.olx.pl/oferty/). To własny podział sklepu, dopasowany do handlu produktami. Nie importuje ofert, opisów ani identyfikatorów kategorii tych portali.

15 działów głównych:

- Elektronika
- Dom i ogród
- AGD
- Narzędzia
- Budowa i remont
- Motoryzacja
- Sport i turystyka
- Dziecko i zabawki
- Moda
- Uroda i zdrowie
- Supermarket
- Zwierzęta
- Biuro i szkoła
- Kultura i hobby
- Firma i przemysł

Definicja obejmuje 391 pozycji na maksymalnie trzech poziomach. Przy rozbudowie utworzono 347 nowych terminów i zachowano wszystkie 44 pierwotne kategorie. Po uporządkowaniu asortymentu wodnego 435 produktów ma nowe ścieżki nadrzędne, z zachowaniem identyfikatorów kategorii szczegółowych i starych adresów.

Podział asortymentu wodnego:

- **Dom i ogród → Wyposażenie kuchni**: dzbanki, wkłady do dzbanków, filtry podzlewozmywakowe, systemy odwróconej osmozy, mineralizatory, baterie i wylewki.
- **Budowa i remont → Uzdatnianie wody**: centralne urządzenia filtrujące i zmiękczające, UV, wkłady, membrany oraz części i materiały serwisowe.
- **Budowa i remont → Instalacje hydrauliczne**: rury, złączki PE, przyłącza, zawory, zbiorniki hydroforowe i uszczelki.
- **Sport i turystyka → Turystyka i biwak**: filtry turystyczne.
- **Narzędzia → Pomiary i warsztat**: narzędzia i sprzęt serwisowy.

Kategorie są zwykłymi terminami taksonomii `tv_categories`. Edytuj je w `/admin/structure/taxonomy/manage/tv_categories/overview` lub przez „Sklep → Kategorie produktów”. Linki menu są natywnymi elementami menu `tv-catalog`, dostępnymi w `/admin/structure/menu/manage/tv-catalog`. Etykieta i rodzic terminu oraz tytuł i rodzic linku menu są niezależnymi danymi Drupala; przy ręcznej reorganizacji trzeba zmienić oba. Menu pokazuje trzy poziomy; nowe działy są dostępne również przed dodaniem do nich produktów.

W filtrze katalogu Search API dostępne jest całe drzewo, z zachowaniem AJAX. Puste nowe kategorie poprawnie wyświetlają brak produktów. Nowe rozpoznane produkty profilu Hydrostrefa bez własnej kategorii otrzymują powyższe ścieżki; nieznane rodziny wymagają ręcznej klasyfikacji. Istniejące kategorie tego profilu są zachowywane przy aktualizacji treści bez kategorii w źródle. Jawne mapowanie kategorii w źródle ma pierwszeństwo. Numery i UUID lokalnej taksonomii nie są identyfikatorami Allegro ani OLX.

Definicja pod kontrolę Git: `drupal/web/modules/custom/tv_catalog/data/category-tree.yml`. Kategorie, menu i aliasy są treścią bazy, więc sam eksport konfiguracji YAML ich nie przenosi. Do odtworzenia struktury na nowej instalacji służy `scripts/setup-categories.php` uruchamiany przez Drush z katalogu projektu. Domyślnie pokazuje plan; zapis wymaga zmiennej środowiskowej `TAVARIVA_CATEGORIES_APPLY=1`. Dla instalacji posiadającej wcześniejsze 391 kategorii najpierw użyj migracji `scripts/reorganize-water-categories.php` (plan domyślnie, zapis przy `TAVARIVA_WATER_APPLY=1`). Migracja przenosi istniejące terminy i menu, aktualizuje przodków produktów, zachowuje pozostałe wybrane kategorie i indeksuje katalog. Nie uruchamiaj najpierw zwykłego setupu na starym drzewie, aby nie tworzyć nowych odpowiedników przenoszonych kategorii. Przed zapisem wykonaj kopię bazy. Laboratorium Drupal 12 pozostaje osobne.

Skrypt dopasowuje kategorię po rodzicu i nazwie, później zapamiętuje jej UUID w State API. Tworzy wyłącznie brakujące terminy, linki i aliasy, nie zmienia ręcznych opisów, kolejności ani istniejących przypisań. Jeśli wcześniej zarządzana kategoria została ręcznie przeniesiona, zatrzymuje zapis do czasu dostosowania definicji. Nowe aliasy obejmują całą ścieżkę, np. `/kategoria/firma-i-przemysl/magazyn-i-logistyka/opakowania-wysylkowe`. Ponowne wykonanie po tej instalacji tworzy zero duplikatów.

Przed zmianami wykonano lokalną kopię bazy. `scripts/check-categories.php` porównuje istniejące przypisania produktów i aliasy z kopią, sprawdza rodziców terminów/linków oraz unikalność adresów. Opcjonalna zmienna `TAVARIVA_CATEGORIES_BASELINE` wskazuje plik SQLite kopii. `scripts/check-categories.cjs` sprawdza menu desktop/mobile, stronę nowej kategorii, listę kategorii w filtrze i AJAX starej kategorii Hydrostrefy. Przy większym menu sidebar i treść mają osobne przewijanie; przełączenie działu wraca do początku jego treści.
