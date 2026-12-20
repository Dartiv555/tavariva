# Opłacalność sprzedaży

## Tabela całego katalogu Allegro

Panel: http://127.0.0.1:8080/admin/commerce/profitability/allegro

Przeliczono 439 wariantów: 435 z potwierdzoną ceną zakupu brutto w PLN z importu oraz cztery warianty demonstracyjne bez ceny zakupu. Brakujące dane są szare i nie otrzymują wymyślonego kosztu. Tabela zawiera zakup, sprzedaż, prowizję, wynik, marżę, cenę na próg, stan i ocenę. Można wyszukiwać nazwę/SKU/kategorię, filtrować ocenę i sortować po wyniku lub marży.

Jest jedno globalne pole prowizji Allegro. Początkowo pozostaje puste: tabela pokazuje wtedy **potencjał przed prowizją i wysyłką**, a nie zarobek po wszystkich kosztach. Wpisz procent i wybierz **Przelicz wszystkie produkty**, aby zastosować go do całego katalogu. Zapisany raport ma własną datę i założenia; nie zmienia cen w sklepie.

Kolory: zielony — dodatni wynik i marża od 20%, jasnozielony — 10–20%, żółty — poniżej 10% lub próg, czerwony — wynik ujemny, szary — brak potwierdzonych danych. Kolor opisuje potencjał/wynik według założeń raportu. Porównanie dotyczy jednej sztuki w zamówieniu, bez wysyłki, opakowania, reklam, dodatkowych opłat, PIT/CIT i rozliczenia VAT. Nie pobiera taryfy Allegro; globalna stawka jest podawana przez użytkownika.

Analiza zapisuje prywatne wyniki w partiach do 100 wariantów, z punktem wznowienia i stronicowaną tabelą. Dostęp wymaga `calculate tavariva profitability`; anonimowy użytkownik otrzymuje 403. Waluta i podstawa zakupu są potwierdzone z zapisanych plików CSV, a kolejne importy przechowują je osobno od ceny.

## Kalkulator pojedynczego wariantu

Panel: http://127.0.0.1:8080/admin/commerce/profitability

Osobny moduł `tv_profitability` liczy przychód z produktów i dostawy, zakup, prowizję marketplace, prowizję płatniczą, rzeczywistą wysyłkę, opakowanie, reklamę, inne koszty i rezerwę na zwroty. Wynik obejmuje zarobek zamówienia, zarobek na jednostkę, procent marży i cenę na próg rentowności.

Wpisz aktualną prowizję właściwą dla kategorii i swojej umowy. Wszystkie kwoty muszą mieć jedną walutę i jedną podstawę netto lub brutto. To szacunek przed PIT/CIT i rozliczeniem VAT, bez automatycznych kursów i pobierania taryf operatorów. Cena zakupu z feedu nie jest automatycznie podstawiana, ponieważ wymaga potwierdzenia jej waluty i podstawy.

Kwoty są liczone dziesiętnie przez Commerce Calculator. Można zapisać prywatny scenariusz dla wariantu i kanału, a później go wczytać. Nie zmienia to ceny sprzedaży w katalogu. Dostęp wymaga `calculate tavariva profitability`; scenariusze i cena zakupu nie trafiają do publicznych kart produktu.

Przykład testowy: sprzedaż 200 zł + dostawa 10 zł, zakup 100 zł, wysyłka 15 zł, opakowanie 2 zł, stała prowizja 1 zł, reklama 3 zł, pozostałe 4 zł, rezerwa 5 zł, prowizje 10% + 2% od 210 zł: **54,80 zł** wyniku.
