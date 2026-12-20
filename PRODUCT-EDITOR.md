# Edycja produktu i wariantu

Moduł tv_catalog 1.9 organizuje formularze typu default, korzystając z natywnych grup Form API oraz zakładek Drupala. Zachowuje ścieżki widgetów, kontrolę dostępu i natywne metody zapisu. Motyw tavariva_admin 1.3 zastępuje wymuszany przez Default Admin pusty panel boczny własnym szablonem edytora. Nie modyfikuje rdzenia ani modułów Commerce.

Produkt ma zakładki: Opis, Cena i magazyn, Dane techniczne, Zdjęcia i pliki oraz Sprzedaż i SEO. Pytania klientów są rozwijaną sekcją w opisie, a dotychczasowa tabela specyfikacji pozostaje dostępna w danych technicznych. Zakładki nie zawijają się; przy mniejszej szerokości mają przewijanie poziome. Górne operacje „Widok / Edytuj / Warianty” oraz „Edytuj / Duplikuj” również są w jednym rzędzie.

Cena i magazyn produktu pokazują tabelę jego wariantów: SKU, cenę, stan, status i odnośnik do edycji. Ceny i stany nadal zapisuje się przy konkretnym wariancie. Przy tworzeniu produktu instrukcja wskazuje przycisk „Zapisz i dodaj warianty”.

Wariant ma zakładki: Opis i identyfikacja, Cena i magazyn, Dane techniczne oraz Zdjęcie wariantu. Opis wspólny można otworzyć w produkcie, a jego parametry podejrzeć bez kopiowania ich do wariantu. Identyfikatory SKU/EAN i dostawcy są w pierwszej zakładce, cechy atrybutów i MPN w danych technicznych. Korekta magazynu korzysta z transakcyjnego widgetu Commerce Stock.

Panel po prawej zawiera status publikacji, język, autora i datę utworzenia, czas ostatniego zapisu oraz przyciski zapisu. W produkcie są też natywne ustawienia adresu Pathauto i Simple XML Sitemap oraz cztery oznaczenia: Nowość, Promocja, Super cena i Oferta limitowana. Autor i data są polami aktualnie edytowanej encji. Wariant pokazuje wspólne oznaczenia, adres produktu i odnośniki do edycji wspólnych ustawień; nie zapisuje ich jako niezależnego adresu ani kopii mapy XML. Kontrolki zachowują uprawnienia nadane przez Drupal i Commerce.

Oznaczenia są polami boolean produktu; istniejące `field_is_new` pozostaje bez zmian, trzy nowe pola domyślnie są wyłączone. Wyświetlają się na karcie katalogowej i stronie produktu przez motyw tavariva_them 1.8. Są etykietami redakcyjnymi — rabaty, cenę sprzedaży i cenę odniesienia ustawia się osobno w Commerce. Włączenie etykiety nie nalicza obniżki ceny.

Panel pozostaje przy formularzu na komputerze, z osobnym przewijaniem treści i przyciskami zapisu poza przewijaną częścią. Na telefonie układa się pod polami. Zapis obejmuje wszystkie zakładki jednocześnie. Błąd wymaganej wartości lub walidacji serwerowej ujawnia odpowiednią sekcję. Strzałki klawiatury, Home i End przełączają zakładki. Na ekranach do 640 px oraz bez JavaScriptu dostępne są natywne rozwijane sekcje.

Aktualizacja: skopiuj moduł i oba motywy, uruchom `drush updb -y`, eksport/import konfiguracji zgodnie z kierunkiem wdrożenia i przebudowanie cache. Hook `tv_catalog_update_19001` tworzy brakujące pola oznaczeń oraz dodaje natywne widgety autora i daty wariantu. Nie zmienia oznaczeń, cen ani stanów istniejących produktów. Widgety biblioteki mediów, edytor tekstu, formaty, SEO i walidacja EAN pozostają natywne. Edytor tekstu może normalizować HTML, np. dodać klasę tabeli.

Testy: `product-editor-fixture.php` tworzy wyłącznie tymczasowy nieopublikowany produkt i jego własny wariant. `check-product-editor.cjs` sprawdza zakładki, zapis pól z różnych zakładek, bibliotekę mediów, ujawnienie błędów, telefon i brak JavaScriptu. `check-product-editor-data.php` porównuje zapisane wartości i zachowanie mediów oraz specyfikacji. Po testach fixture usuwa się przez uruchomienie pierwszego skryptu z `TAVARIVA_EDITOR_TEST_CLEANUP=1`.

Podgląd: `/product/1/edit` i `/product/1/variations/1/edit` (po zalogowaniu kontem z dostępem do edycji).
