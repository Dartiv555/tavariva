# Struktura kart produktów Tavariva

Zmiany oparto na transkrypcji i rozdziałach [filmu Kulkowski Digital](https://www.youtube.com/watch?v=i9-2dnIdil4): konkretne informacje na początku, czytelne parametry z jednostkami, odpowiedzi na pytania oraz zgodność danych wariantów. Układ nie jest kopią wizualną filmu.

Karta produktu zawiera kolejno galerię, nazwę i skrót opisu, trzy najważniejsze parametry, cenę i dostępność wybranego wariantu, zakup, SKU/EAN, opis, specyfikację, porównanie wariantów, pytania, dostawę i zwroty, opinie oraz pliki. Karty w katalogu pokazują dwa pierwsze parametry. Puste sekcje redakcyjne nie są wyświetlane.

Kliknięcie dużego zdjęcia otwiera okno galerii nad stroną (jak Colorbox), z oryginalnymi plikami, licznikiem, opisem i strzałkami. Okno obejmuje zdjęcie aktualnego wariantu oraz zdjęcia produktu, pomijając duplikaty. Miniatury nadal zmieniają główne zdjęcie. Obsługiwane są strzałki klawiatury, Tab/Shift+Tab, Escape, kliknięcie tła i przesunięcie palcem. Po zamknięciu fokus wraca do zdjęcia. Bez JavaScriptu link prowadzi do pliku. Implementacja używa natywnego dialogu i nie wymaga dodatkowego modułu ani biblioteki jQuery. Test: `node scripts/check-gallery.cjs`.

W edycji produktu dodano pola „Dla kogo i do czego”, „Zgodność i ograniczenia”, „Co jest w zestawie”, powtarzalne parametry (nazwa/wartość/jednostka) oraz pytania z odpowiedziami. Należy wpisywać potwierdzone informacje dla konkretnego modelu. Po uzupełnieniu nowych parametrów zastępują one wyświetlanie starej tabeli; poprzednie dane pozostają zachowane. Gdy nowe pole jest puste, odczytywana jest dotychczasowa tabela specyfikacji. Marka, model, dostawca i gwarancja uzupełniają tę samą tabelę.

Parametry, pytania i tabela wariantów są w HTML generowanym przez serwer, bez konieczności uruchamiania JavaScriptu. Nawigacja prowadzi do widocznych sekcji. Każdy wariant ma URL `?v=ID`, własny SKU, cenę i dostępność. Dane Product/Offer/ProductGroup korzystają z tych samych pól Commerce co karta. Znaczenie atrybutu (kolor, rozmiar, materiał, wzór) ustawia się w edycji atrybutu; ogólny atrybut nie jest automatycznie uznawany za kolor. Wspólny canonical produktu pozostaje jeden, zgodnie z [dokumentacją wariantów Google](https://developers.google.com/search/docs/appearance/structured-data/product-variants).

Pytania demonstracyjne pochodzą z istniejących parametrów, nie są przedstawiane jako faktyczna korespondencja klientów. Opinie obsługuje moduł Comment: nie rozszerzono uprawnień ról, nowe zgłoszenia są domyślnie zamknięte. Nie dodano sztucznych ocen, gwiazdek, FAQPage ani fikcyjnych danych o kosztach dostawy. Włączenie zbierania opinii wymaga osobnego ustalenia zasad publikacji i moderacji.

Instalacje lokalne nadal mają `noindex` oraz blokadę indeksowania. Nie skonfigurowano Merchant Center ani nie zagwarantowano rekomendacji AI. Dane przykładowych produktów i ręczne stany magazynowe wymagają zastąpienia rzeczywistymi danymi przed publikacją. Dane strukturalne powinny odzwierciedlać rzeczywistą ofertę zgodnie z [dokumentacją Google](https://developers.google.com/search/docs/appearance/structured-data/merchant-listing).

Aktualizacja istniejącej instalacji: `scripts/drush.ps1 updatedb -y`, następnie `scripts/drush.ps1 php:script scripts/configure-product-structure.php` (najlepiej ze ścieżką absolutną) i `scripts/drush.ps1 cache:rebuild`. Skrypt konfiguracji jest idempotentny i nie nadpisuje opisów, zdjęć ani istniejących pytań.

Testy: `node scripts/check-product-structure.cjs` sprawdza widoczność bez JS, zgodność parametrów z JSON-LD, grupę wariantów, ich indywidualne ceny i dostępność oraz szerokość mobilną. `check-products.cjs` sprawdza galerię, PDF, AJAX wariantów, koszyk, wyszukiwanie i bibliotekę mediów. Adres bazowy można zmienić przez `TAVARIVA_TEST_URL`.

Podgląd: http://127.0.0.1:8080/product/1 oraz http://127.0.0.1:8081/product/1 (laboratorium Drupal 12). Źródła: `drupal/web/modules/custom/tv_catalog`, `drupal/web/modules/custom/tv_site`, `drupal/web/themes/custom/tavariva_them`.
