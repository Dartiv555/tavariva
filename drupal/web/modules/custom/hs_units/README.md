# HS Units 1.0.4

Drupal 11, Commerce 3. Wgraj folder hs_units do web/modules/custom. W katalogu projektu wykonaj vendor/bin/drush en hs_units -y oraz vendor/bin/drush cr. Najpierw sprawdź na kopii sklepu.

W Handel → Konfiguracja → Jednostki sprzedaży (/admin/commerce/config/sales-units) edytuj słownik i CSV. Nadaj administratorom uprawnienie „Zarządzaj jednostkami i importuj ustawienia sprzedaży”. W edycji wariantu znajdziesz Ustawienia sprzedaży. Moduł włącza pola w formularzu wariantu podczas jego budowania. Stare puste wartości oznaczają szt., 1, 1, bez limitu, 1.

Cena Commerce i stan magazynowy dotyczą jednej jednostki. Ustaw cenę 18 PLN za litr, jednostkę l, minimum 25, krok 25, opakowanie 25. Dla dowolnej ilości od 20 l wpisz minimum 20 i krok 1. Dozwolone ilości to minimum + n × krok. Maksimum dotyczy sumy w koszyku dla wariantu. Przy nietypowym minimum 5 i kroku 3 suma dwóch porcji po 5 jest niedozwolona po scaleniu. Edytuj wtedy ilość w koszyku.

CSV UTF-8 z separatorem średnikowym. Zapisz kopię eksportu. W Excelu ustaw typ kolumny SKU na tekst. Przykład

    sku;unit;min;step;max;pack_size
    ZYWICA;l;25;25;;25
    WEGIEL;kg;20;1;100;1

W motywie hs symbol jest widoczny przy stanie magazynowym (field_stock). Moduł wykorzystuje istniejące przyciski i dodaje jednostkę bezpośrednio do cen netto i brutto w formaterze hs_lastprice. Cena detaliczna i najniższa cena z 30 dni pozostają bez zmian. Pozycja zamówienia zapamiętuje jednostkę przy pierwszym zapisie w danych hs_unit oraz tytule w nawiasach. Szablony e-mail i Views muszą korzystać z tytułu pozycji zamówienia. Własne szablony wyprowadzające surową cenę lub nazwę produktu wymagają dostosowania. Nie zmieniaj jednostki SKU z otwartymi koszykami bez ich sprawdzenia.

## Integracje z osobnej paczki

Zrób kopię obu plików. Porównaj je z wersjami na serwerze. W katalogu web/modules/custom podmień tylko dwa pliki z zachowaniem ścieżek wewnątrz integracje. Następnie wykonaj vendor/bin/drush cr z katalogu projektu.

- hs_cart/src/Controller/HsCartController.php obsługuje krok, limit i usunięcie poniżej minimum w bocznym koszyku. Bazą jest lokalna kopia hs_cart.
- hs_shipping_packing/src/Resolver.php dla wersji 1.2.8 zaokrągla liczbę opakowań w górę w obrębie przesyłki. Profil pakowania powinien podawać masę i limity dla całego worka, np. 20 000 g za worek 25 l. Przy częściowym worku liczy pełną masę. Osobne pole wagi Commerce nadal podawaj za litr. Moduł nie przelicza istniejących stanów ani cen.

## Test przed produkcją

Sprawdź zmianę wariantu AJAX, cenę detaliczną i B2B, 25 → 50 l (450 → 900 PLN), odrzucenie 26 i 25,5, przekroczenie limitu po ponownym dodaniu, oba koszyki, checkout, e-mail, stan magazynu i wycenę dwóch worków. Przetestuj też zwykłą sztukę, import bez zmian oraz błędne SKU. Sprawdź własne przyciski ilości motywu pod kątem duplikatów. W razie wycofania przywróć najpierw oba pliki integracji i wyczyść cache. Odinstalowanie modułu usuwa jego ustawienia wariantów, więc zachowaj eksport.