# Nagłówek i polecenia koszyka

Wyszukiwarka ma maksymalnie 34 rem szerokości. Pole i przycisk pozostają w jednym wierszu; na telefonie są pod logo i ikonami. Ikony SVG są lokalne i nie wymagają fontów ani zewnętrznych usług.

„Moje konto” otwiera menu logowania/rejestracji dla gościa albo odnośniki do własnych zamówień, adresów i ustawień dla zalogowanego klienta. Logowanie nadal korzysta z istniejącego okna Drupala. Koszyk pokazuje liczbę sztuk, aktualne pozycje i link do pełnego podsumowania. Panele działają przez natywne details/summary także bez JavaScriptu; skrypt dodaje zamykanie klawiszem Esc, kliknięciem poza panelem i wzajemne zamykanie menu.

Podgląd koszyka korzysta ze standardowego lazy buildera Commerce i kontekstu `cart`. Konto ma osobny lazy builder. Dzięki temu prywatne pozycje i opcje konta nie trafiają do wspólnego cache strony katalogu. Strony koszyka pozostają private/no-store.

Sekcja „Dobierz do zamówienia” pojawia się pod pełnym, niepustym koszykiem. Priorytet mają wpisy z pola „Powiązane produkty” produktów w koszyku, następnie te same kategorie i opcjonalnie inne produkty. Lista pomija produkty już w koszyku, nieopublikowane, bez ceny oraz bez dodatniego stanu magazynowego domyślnego wariantu. Zapytania mają ograniczone rozmiary; maksymalnie wyświetlanych jest sześć propozycji.

Dla produktu z jednym aktywnym wariantem dostępny jest standardowy formularz Commerce „Dodaj do koszyka”, z wyborem ilości i sprawdzaniem dostępności. Produkt wielowariantowy prowadzi do wyboru wariantu. Nic nie jest dodawane bez działania klienta. Propozycje wynikają z powiązań w katalogu, nie z analizy historycznych wspólnych zakupów, dlatego domyślny nagłówek nie zawiera deklaracji „inni kupili”.

Ustawienia: `/admin/commerce/config/tavariva-recommendations` (Commerce → Konfiguracja → Polecenia w koszyku). Można wyłączyć sekcję, zmienić nagłówek, limit 2–6 i uzupełnianie produktami z pozostałej części katalogu. Wymagane jest standardowe uprawnienie do zarządzania produktami Commerce. Brak nowych uprawnień dla klientów.

Aktualizacja: skopiuj moduły tv_auth 1.3, tv_catalog 1.3 i motyw tavariva_them 1.4, uruchom aktualizacje bazy oraz przebuduj cache. Hook tv_catalog 13001 włącza dropdown istniejącego bloku koszyka i tworzy domyślną konfigurację poleceń, zachowując istniejące ustawienia tej konfiguracji. `scripts/configure-storefront-header.php` wykonuje to samo dla lokalnej instalacji.

Test `node scripts/check-header-cart.cjs` obejmuje szerokość wyszukiwania, oba menu, logowanie w oknie, mini-koszyk, dodanie polecanego produktu, wykluczenie zakupionych pozycji, telefon, rozdzielenie koszyków oraz dostęp do ustawień. `check-products.cjs` uwzględnia otwieranie logowania przez nowe menu.
