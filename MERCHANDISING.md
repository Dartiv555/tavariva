# Banery produktowe i promocje w menu

Panel lokalny: http://127.0.0.1:8080/admin/structure/tavariva-merchandising
Podgląd: http://127.0.0.1:8080/

W panelu wybierz „Edytuj: Slider produktów Tavariva”. Każdy slajd ma wybór produktu przez podpowiedzi nazwy. Puste pola tytułu, opisu i zdjęcia pobierają aktualne dane produktu. Zaznaczenie „Przycisk prowadzi do wybranego produktu” tworzy odnośnik do dostępnego wariantu. Własne zdjęcia i tekst mają pierwszeństwo. Odznacz tę opcję, aby podać inny adres, np. kategorii. Bez wyboru produktu można przygotować samodzielny baner z własnym odnośnikiem.

Biblioteka mediów pozwala wybrać istniejące zdjęcie albo dodać nowe. Osobne zdjęcie mobilne jest opcjonalne. Slajdy można włączać, usuwać, przestawiać i dodawać bez przeładowania formularza; zmiany zatwierdza „Zapisz blok”. Limit wynosi 20. Dostępne są przyciski, etykiety, gradienty, efekty i interwał. Automatyczne przewijanie początkowo jest wyłączone. Obsługiwane są strzałki, punkty nawigacji, gesty, pauza, klawiatura i preferencja ograniczenia ruchu.

Każdy główny dział menu ma osobny wybór: automatyczny produkt, ręcznie wskazany produkt, oryginalny baner działu albo wyłączenie. Wybór ręczny może wskazywać dowolny dostępny produkt. Etykieta nad tytułem jest edytowalna. Zdjęcie, cena i link aktualizują się z produktu.

Tryb automatyczny jest regułą redakcyjną, nie wyliczoną szansą zakupu ani oznaczeniem bestsellera. Wybiera opublikowany, dostępny anonimowo produkt z publicznym zdjęciem i dodatnim stanem Commerce Stock; preferuje uzupełniony opis i galerię. Przeszukuje do 100 najstarszych/najnowszych produktów działu i buforuje wybór na 15 minut. Nie używa prywatnych cen zakupu, marż ani statystyk Allegro. Do modelu opartego na konwersji potrzebne będą rzeczywiste dane sprzedażowe i odsłony.

Zmiany produktów, wariantów, zdjęć i konfiguracji unieważniają cache. Zmiana stanu przez integrację Commerce Stock odświeża powiązane banery. Produkt niedostępny lub nieopublikowany jest ukrywany; ręczny wybór nie przełącza się sam na inny produkt. Pokazywane są ceny bazowe wariantów, tak jak w istniejącym katalogu; kupony i rabaty koszyka są naliczane w Commerce. Obrazy są publiczne, skalowane do 960 × 720 bez powiększania, z odroczonym ładowaniem kolejnych slajdów. Banery bez powiązania z produktem pozostają niezależne od jego stanu.

Kod: `tv_merchandising` 1.0.0 oraz lokalne rozszerzenie dostarczonego przez użytkownika `hs_slider` 1.9.1+tv1. Zmiana w hs_slider dodaje wybór produktu, publiczną walidację zdjęć, szablon i poprawkę zakresu identyfikatorów biblioteki mediów (obsługa slajdów powyżej piątego). To lokalna wersja, nie oficjalne wydanie. Nie zastępować jej bez przeniesienia tych zmian.

Instalacja: `drush en tv_merchandising -y`, następnie `drush php:script scripts/setup-merchandising.php` z katalogu projektu. Skrypt tworzy styl obrazu i przykładowy slider wyłącznie wtedy, gdy nie istnieje aktywny blok hero. Nie zastępuje istniejących ustawień. Po zmianach panelu wykonaj eksport konfiguracji. Produkty i media są danymi treści: trzeba przenieść je osobno; wybór produktów zapisuje UUID, zdjęcia we własnych banerach korzystają z identyfikatorów Media odziedziczonych po hs_slider. Konfiguracja menu jest związana z UUID linków menu w tej instalacji.

Zweryfikowano na lokalnym Drupal 11.5. Moduł nie został dodany do laboratorium Drupal 12, ponieważ zależności slidera i Commerce nie mają tu zweryfikowanego wsparcia tej wersji.

Testy: `scripts/check-merchandising.php` (publikacja, dostępność, wybór działu, domyślne pola, tagi cache, pochodne zdjęć) oraz `scripts/check-merchandising.cjs` (desktop, mobile, przewijanie, linki, menu i panel). Opcja `--save-test-block` wymaga wcześniej utworzonego wyłączonego bloku `tv_merchandising_test`; używa wyłącznie jego konfiguracji, po teście należy go usunąć.
# Strona startowa

Dedykowana strona `/start` zastępuje katalog jako stronę główną. Katalog,
filtry i wybór liczby wyników pozostają pod `/katalog`. Przełączenie wykonuje
`scripts/configure-frontpage.php`, zachowując pozostałe ustawienia witryny.

Na stronie startowej są baner z rzeczywistym produktem, sześć kategorii z
opublikowanym asortymentem, do ośmiu dostępnych produktów i przewodnik po filtracji.
Dobór korzysta z ograniczonej puli kandydatów oraz publicznych zdjęć, aktualnych
cen i natywnego stanu Commerce Stock. Nie używa kosztów zakupu ani danych klientów.
Cache ma maksymalny czas 15 minut i tagi produktów, wariantów, mediów i kategorii.
Oryginalne zdjęcia muszą istnieć; usunięty plik nie trafia do poleceń.

Oferta na głównej wybiera najwyżej jeden produkt z danej kategorii. Oprócz
sześciu kafelków kategorii pokazuje trzy propozycje tematyczne i przekrój
asortymentu, obejmujący również UV oraz narzędzia serwisowe. Banery pokazują
cenę konkretnego dostępnego modelu; ich link otwiera właśnie ten wariant.
