# Produkty Tavariva

Podgląd: [katalog](http://127.0.0.1:8080/katalog) · [produkt z wariantami](http://127.0.0.1:8080/product/1).

Edycja: [produkty](http://127.0.0.1:8080/admin/commerce/products) · [warianty i stany](http://127.0.0.1:8080/admin/commerce/variants) · [biblioteka mediów](http://127.0.0.1:8080/admin/content/media).

## Dane produktu

| Pole | Zastosowanie |
| --- | --- |
| Nazwa, opis i krótki opis | Tytuł, pełny opis i skrót widoczny na karcie produktu. |
| Marka, model, dostawca / producent | Identyfikacja produktu. Marki są taksonomią. |
| Kategorie | Hierarchiczna taksonomia; produkt może należeć do kilku kategorii. |
| Zdjęcia produktu | Wielokrotne odniesienie do mediów typu „Zdjęcie produktu”. Pierwsze zdjęcie jest okładką. |
| Pliki do pobrania | Wielokrotne odniesienie do mediów typu „Dokument produktu”. |
| Najważniejsze cechy | Lista krótkich punktów. |
| Dane techniczne | CKEditor z obsługą tabel. Format „Opis i specyfikacja produktu”. |
| Gwarancja | Opcjonalne, rzeczywiste warunki; szablon nie podaje ich domyślnie. |
| Nowość | Znacznik na karcie i stronie produktu. |
| Powiązane produkty | Produkty wybrane ręcznie, pokazywane pod opisem jako karty. |

Galeria i dokumenty korzystają z modułów Media i Media Library z rdzenia. W edycji produktu wybierz **Dodaj media** — można wybrać istniejący plik albo dodać nowy. Do zdjęć uzupełnij tekst alternatywny. Zmieniaj kolejność zdjęć w polu produktu, aby ustalić okładkę i układ galerii.

Zdjęcia: JPG, PNG i WebP do 10 MB. Dokumenty: PDF, DOC/DOCX, XLS/XLSX, ODT/ODS, TXT, CSV i ZIP do 20 MB. Dokumenty przypięte do produktów są przeznaczone dla klientów; nie umieszczaj tutaj dokumentacji wewnętrznej.

## Dane wariantu

| Pole | Zastosowanie |
| --- | --- |
| Kod towaru (SKU) | Istniejące, unikalne pole Commerce. Nie utworzono drugiego SKU. |
| EAN / GTIN | Tekst zachowujący zera na początku. Sprawdzana długość 8/12/13/14 cyfr i cyfra kontrolna. Opcjonalne. |
| Kod producenta (MPN) | Identyfikator producenta. |
| Kod towaru u dostawcy | Wewnętrzny identyfikator w wyszukiwarce administracyjnej. |
| Stan magazynowy | Całkowita liczba sztuk, minimum 0. Puste pole oznacza brak zadeklarowanego stanu. |
| Czas wysyłki | Liczba dni roboczych. |
| Cena i cena katalogowa | Standardowe pola Commerce. |
| Najniższa cena z 30 dni przed obniżką | Opcjonalna ręczna wartość; nie wylicza historii cen. |
| Wariant | Atrybut Commerce, np. Grafitowy / Srebrny. |
| Zdjęcie wariantu | Opcjonalne medium; jest zdjęciem głównym wybranego wariantu. Wspólne zdjęcia produktu pozostają dostępne jako miniatury. |

Cena, SKU, EAN, dostępność, czas wysyłki i zdjęcie wariantu zmieniają się przez standardowy AJAX Commerce. Przy stanie 0 przycisk zakupu jest nieaktywny. Backend kontroluje zadeklarowany stan w sprawdzaniu dostępności koszyka i checkout. **Stan jest edytowany ręcznie: nie ma automatycznego odejmowania, rezerwacji ani synchronizacji z ERP.** Nie dodano magazynów ani lokalizacji półek.

## Kategorie i wyszukiwanie

Katalog `/katalog` wyszukuje po nazwie, modelu, marce, kategorii, SKU, EAN i MPN oraz ma filtr kategorii. Widok `/kategoria/{id}` pokazuje produkty przypisane do danej kategorii. W danych testowych produkty należą do działu i podkategorii; podczas dodawania produktów przypisz również kategorię nadrzędną, jeśli produkt ma pojawiać się na jej stronie.

Wyszukiwanie obsługuje Search API z backendem Database Search. Indeks jest aktualizowany przy zapisywaniu produktów. Zmiany pól powiązanych wariantów są śledzone przez Search API i mogą wymagać indeksowania / cron:

```powershell
./scripts/drush.ps1 search-api:index tv_products
```

Lista `/admin/commerce/variants` wyszukuje bezpośrednio w bazie po nazwie wariantu, SKU, EAN, MPN i kodzie dostawcy. Nie wymaga przebudowy indeksu.

## Źródła i konfiguracja

- `drupal/web/modules/custom/tv_catalog/` — struktura pól, media, walidacja EAN, dostępność i formatery galerii / dokumentów.
- `drupal/web/themes/custom/tavariva_them/templates/commerce/` — produkt i karta katalogowa.
- `drupal/web/themes/custom/tavariva_them/css/products.css` — wygląd produktu, katalogu i ekranów mobilnych.
- `drupal/config/sync/` — eksport pól, widoków, formatów i ustawień do Git.

Zmiany konfiguracji eksportuj przez `./scripts/export-config.ps1`. Produkty, media, kategorie i pliki są danymi — nie przenosi ich eksport YAML.

`scripts/seed-products.php` uzupełnia lokalne produkty demonstracyjne o zdjęcia, PDF i warianty. Nie uruchamiaj go po edycji produktów demonstracyjnych, jeśli chcesz zachować własne zmiany w tych produktach.

## Sprawdzenie

```powershell
./scripts/drush.ps1 php:script "$PWD/scripts/check-product-data.php"
./scripts/check-local.ps1
```

Testy przeglądarkowe wymagają lokalnego Edge i Playwright Core (tylko do testów):

```powershell
npm.cmd install --prefix .local/browser playwright-core --no-audit --no-fund
node scripts/check-products.cjs
```

Test przeglądarkowy sprawdza galerię, PDF, kategorie, zmianę wariantu, blokadę wariantu bez stanu, koszyk, szukanie SKU/EAN, bibliotekę mediów i układ mobilny. Tworzy testowy koszyk, bez składania zamówienia. Zrzuty ekranu zapisuje w `.local/`.

Dokumentacja: [Media Library](https://www.drupal.org/docs/core-modules-and-themes/core-modules/media-library-module/overview), [Search API](https://www.drupal.org/project/search_api), [warianty Commerce](https://docs.drupalcommerce.org/v2/developer-guide/products/product-information-structure/).
