# HS Views Table Rotate 1.1.1

Moduł dla Drupal 10 i 11. Każdy wynik Views staje się kolumną,
a każde widoczne pole Views wierszem. Pierwszy wiersz danych jest pogrubiony.

## Instalacja

1. Wgraj katalog `hs_views_table_rotate` do `modules/custom` i włącz moduł.
2. Przebuduj pamięć podręczną Drupala.
3. W widoku wybierz format „HS — Tabela obrócona (transpozycja)”.
4. Dodaj pola i ustaw ich kolejność oraz etykiety w Views.

Moduł ma osobne identyfikatory i może działać obok `views_table_rotate`.
Istniejące widoki wymagają ręcznego wyboru nowego formatu. Oryginalny moduł
i jego konfiguracja nie są zmieniane. Szablony nadpisujące stary format
nie dotyczą nowego modułu.

## Karta produktu i warianty Drupal Commerce

- Utwórz blok Views oparty na wariantach produktu.
- Dodaj filtr kontekstowy identyfikatora produktu i przekaż ID produktu
  z aktualnej strony. Brak argumentu powinien zwracać pusty wynik.
- Dodaj pola wariantu, w tym jego atrybuty. Dla danych produktu dodaj
  relację do produktu i wybierz ją w odpowiednich polach.
- Nie ograniczaj widoku do jednego wyniku; wyłącz pager lub ustaw limit
  wystarczający do pokazania wszystkich wariantów.
- Umieść blok na karcie produktu. Każdy wynik (wariant) będzie kolumną.

Moduł odpowiada za formatowanie wyników Views. Sam nie tworzy widoku,
relacji, filtra kontekstowego ani umiejscowienia bloku. Relacje wielowartościowe
mogą powielać wyniki; skonfiguruj je tak, aby jeden wynik odpowiadał wariantowi.
Tabela nie dodaje nagłówka „Pole” ani automatycznych nazw encji.
Aby pokazać nazwę wariantu, dodaj ją jako pierwsze pole Views.

## Ukrywanie pól

- Pole wykluczone w Views nie jest pokazywane.
- Pole encji nieprzypisane do typu danego wariantu lub z pustą wartością
  daje pustą komórkę, także gdy skonfigurowano tekst zastępczy w Views.
- Cały wiersz znika, jeżeli wszystkie jego komórki są puste.
- Wiersz z wartością dla choć jednego wariantu pozostaje widoczny;
  puste komórki zachowują pozycje kolumn.
- Zero jest wartością. Puste znaczniki HTML i same spacje nie są wartością.
- Pola obliczane i tekstowe są oceniane na podstawie wyniku renderowania.

## Sprawdzenie po instalacji

Sprawdź produkt z jednym i kilkoma wariantami, pola produktu przez relację,
różne typy wariantów, pole puste dla wszystkich i tylko części wariantów,
wartość zero, pole wykluczone oraz pogrubienie pierwszego widocznego wiersza.
Sprawdź również dostęp do pól jako użytkownik anonimowy i odświeżenie tabeli
po zmianie produktu lub wariantu.

## Historia

1.1.1: usunięcie automatycznego nagłówka; pełna szerokość i równe kolumny,
zawijanie tekstu, delikatne linie i przewijanie poziome na małych ekranach.
Po podmianie katalogu modułu przebuduj pamięć podręczną Drupala, aby odświeżyć
szablon i CSS. Pierwszy wiersz danych nadal jest pogrubiony.

1.1.0: odrębne nazwy, rejestracja szablonu i biblioteki, standardowe
renderowanie pól Views, ukrywanie pustych i nieprzypisanych pól,
pogrubienie pierwszego wiersza oraz metadane pamięci podręcznej encji.

Każdą kolejną poprawkę zapisuj w nowym katalogu wersji w `releases`.
