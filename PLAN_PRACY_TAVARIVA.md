# Tavariva — plan od obecnego projektu do pierwszej sprzedaży

Data: 17.12.2026. Harmonogram liczony od rozpoczęcia prac, bez przypisywania terminów kalendarzowych.

## Cel i założenia

Cel: pierwsze rzeczywiste zamówienie klienta, opłacone, wysłane i dostarczone, z policzoną marżą oraz działającą obsługą po zakupie. Zamówienie testowe nie jest realizacją tego celu.

Wariant roboczy: sklep na rynek polski, Drupal 11 + Commerce 3, istniejące motywy Tavariva, jeden dostawca lub magazyn na start i 10–30 rzeczywistych produktów. „Agenci” oznaczają roboczo agentów AI; wariant współpracy z agentami handlowymi opisano osobno.

Szacunek planistyczny: 6–8 tygodni przy jednym programiście pracującym w pełnym wymiarze oraz bieżącej dostępności właściciela do decyzji, produktów i umów. To nie jest estymacja po audycie uruchomionego sklepu. Weryfikacja dostawcy płatności, gotowość dostawców i zakres braków na serwerze mogą zmienić termin. Przy pracy po godzinach należy rozłożyć plan na większą liczbę tygodni.

## Co już istnieje i czego jeszcze nie potwierdzono

Na podstawie lokalnych plików:

- `tavariva/`: prototyp React z katalogiem, produktem, koszykiem, checkoutem, kontem i panelem administracyjnym.
- `tavariva/src/context/StoreContext.tsx`: koszyk i zamówienia są zapisywane w localStorage; numery zamówień i przesyłek są generowane przykładowo. To wymaga zastąpienia rzeczywistymi procesami po stronie serwera.
- `Tavariva_theme/tavariva_them/`: motyw sklepu dla Drupala 11.
- `Tavariva_admin/tavariva_admin/`: motyw administracyjny.
- `Tv_auth/`, `Tv_menu/`, `Tv_admin_menu/`: moduły konta i nawigacji, w kilku katalogach wersji. Należy wskazać jedną obowiązującą wersję każdego elementu.
- Widok `AdminArchitecture.tsx` opisuje zamierzoną architekturę. Lista modułów w makiecie nie potwierdza ich instalacji, kompatybilności ani ukończenia.

Nie zweryfikowano instalacji produkcyjnej, bazy danych, działających płatności, umów z dostawcami, poczty, integracji logistycznych ani obecnego ruchu i sprzedaży. Pierwszy etap ma ustalić te fakty.

## Decyzja architektoniczna

Przyjąć Drupal Commerce jako źródło prawdy dla produktów, cen, stanów, klientów, zamówień i płatności. Istniejący React traktować jako wzorzec interfejsu. Jeżeli audyt ujawni działający frontend produkcyjny z API, ocenić go przed zmianą kierunku.

Na start rozwijać istniejące motywy i moduły Drupala. Unikać równoległego wdrażania dwóch kompletnych sklepów i dwóch paneli administracyjnych. Ceny, rabaty, dostawa i dostępność muszą być sprawdzane na serwerze przy składaniu zamówienia.

## Etapy i warunki ukończenia

| Etap | Termin roboczy | Najważniejsze prace | Warunek ukończenia |
|---|---|---|---|
| 0. Audyt i oferta | Dni 1–3 | Spis wdrożonych funkcji, wybór produktów i dostawcy, marża, wybór wersji kodu | Backlog z priorytetami i potwierdzona oferta startowa |
| 1. Fundament techniczny | Tydzień 1 | Repozytorium, środowisko testowe, Drupal/Commerce, konfiguracja, backup | Powtarzalne wdrożenie i sprawdzone odtworzenie danych |
| 2. Sklep transakcyjny | Tygodnie 2–3 | Realne produkty, katalog, koszyk, checkout, płatności, dostawa i e-maile | Pełny zakup testowy oraz obsługa błędów |
| 3. Uruchomienie produkcji | Tydzień 4 | Kontrola oferty, treści formalne, monitoring, wdrożenie i zakup kontrolny | Sklep przyjmuje i pozwala zrealizować rzeczywiste zamówienie |
| 4. Pierwszy agent AI | Tygodnie 4–5 | Agent treści lub FAQ, API, uprawnienia, testy i limity | Agent działa w ograniczonym zakresie i przekazuje sprawy człowiekowi |
| 5. Pierwsza sprzedaż | Tygodnie 5–6 | Oferta na wybraną grupę klientów, jeden kanał pozyskania, pomiar i poprawki | Zewnętrzny klient zapłacił i otrzymał towar |
| 6. Stabilizacja | Tygodnie 7–8 | Analiza marży, dostaw, zwrotów, skuteczności kanału i agentów | Decyzja o dalszym rozwoju oparta na danych |

Przygotowanie oferty, zdjęć, umów oraz aktywacja usług płatniczych zaczynają się w pierwszym tygodniu i biegną równolegle z programowaniem. Sprzedaż można rozpocząć po etapie 3; ukończenie agentów nie jest warunkiem otwarcia sklepu.

## 0. Audyt i przygotowanie oferty

- [ ] Sprawdzić stan serwera i działającego sklepu: wersje, moduły, baza, konfiguracja, logi oraz zakres braków względem makiety.
- [ ] Ustalić właściciela kodu i wskazać aktualne wersje motywów oraz modułów.
- [ ] Wybrać jeden segment klientów i konkretną potrzebę zakupową.
- [ ] Wybrać 10–30 produktów oraz 3–5 produktów do promocji startowej.
- [ ] Potwierdzić koszt zakupu, dostępność, prawo do użycia zdjęć, terminy wysyłki, obsługę reklamacji i zwrotów u dostawcy.
- [ ] Policzyć wynik na zamówieniu: przychód po rozliczeniu podatków minus towar, prowizje płatnicze, dopłata do dostawy, pakowanie, rezerwa na zwroty i koszt pozyskania klienta.
- [ ] Ustalić budżet: prace programistyczne, hosting, usługi, zatowarowanie lub rozliczenie dostawcy, obsługa formalna i marketing. Wpisać limity przed uruchomieniem płatnych usług.
- [ ] Uruchomić formalności u wybranego operatora płatności i przewoźnika.

Wynik: lista prac P0/P1/P2 oraz oferta, którą można realnie dostarczyć. P0 blokuje zakup lub realizację; P1 usprawnia sprzedaż; P2 rozwija sklep po walidacji.

## 1. Fundament techniczny

- [ ] Uporządkować kod w Git, wykluczyć klucze, hasła, pliki środowiskowe, kopie baz i prywatne pliki dostępowe.
- [ ] Zbudować środowisko testowe z osobnymi danymi dostępowymi, płatnościami testowymi i zablokowanym indeksowaniem.
- [ ] Potwierdzić zgodność wersji PHP, Drupala, Commerce i potrzebnych rozszerzeń; utrwalić zależności w plikach blokad.
- [ ] Zainstalować obowiązujące wersje motywów i modułów; wyeksportować konfigurację Drupala.
- [ ] Ustalić role: właściciel, obsługa zamówień, redaktor i konto integracyjne z ograniczonym dostępem.
- [ ] Skonfigurować HTTPS, cron, pocztę transakcyjną i rejestrowanie błędów.
- [ ] Zapewnić kopie bazy i plików użytkowników oraz sprawdzić odtworzenie na środowisku testowym.
- [ ] Opisać wdrożenie i wycofanie zmian, w tym postępowanie z zamówieniami utworzonymi po wdrożeniu. Nie odtwarzać starej bazy produkcyjnej bez zabezpieczenia nowych transakcji.

## 2. Programowanie sklepu transakcyjnego

### Produkty i katalog

- [ ] Model produktu i wariantu: SKU, cena, właściwe podatki, stan, dostawca, waga, parametry, zdjęcia i czas dostawy.
- [ ] Import startowego katalogu z walidacją brakujących cen, zdjęć i stanów.
- [ ] Kategorie, działające menu, prosta wyszukiwarka i filtry dla faktycznego asortymentu.
- [ ] Karta produktu na telefonie: cena, dostępność, wariant, koszt lub zasady dostawy i przycisk zakupu.
- [ ] Jednoznaczne źródło dostępności; przy ręcznej aktualizacji wskazana osoba i częstotliwość kontroli.

### Koszyk, płatność i zamówienie

- [ ] Koszyk i zamówienie zapisywane po stronie serwera; zakup bez zakładania konta.
- [ ] Serwer ponownie oblicza sumy i sprawdza dostępność. Ochrona przed sprzedażą ostatniej sztuki dwóm klientom.
- [ ] Jedna bramka płatnicza z metodami potrzebnymi klientom, wybrana po sprawdzeniu zgodności integracji i warunków operatora.
- [ ] Potwierdzenie płatności na podstawie zweryfikowanej informacji operatora; sam powrót klienta na stronę nie oznacza zapłaty.
- [ ] Odporność na ponowione powiadomienia i kliknięcia: brak podwójnego zamówienia, pobrania stanu lub wysyłki.
- [ ] Obsługa płatności przerwanej, odrzuconej, opóźnionej i ponowionej; spójne statusy zamówień i płatności.
- [ ] Test zwrotu płatności i anulowania; poprawne zwolnienie rezerwacji stanu.

### Dostawa i obsługa

- [ ] Jedna potwierdzona metoda dostawy z poprawną ceną oraz danymi adresowymi lub punktem odbioru.
- [ ] Na początku dopuszczalne ręczne nadanie etykiety, jeśli opisano procedurę i odpowiedzialność.
- [ ] Rzeczywisty numer przesyłki wpisywany przez obsługę lub pobierany z integracji.
- [ ] E-maile: przyjęcie zamówienia, potwierdzenie zapłaty i wysyłka. Sprawdzenie dostarczalności poza własną domeną.
- [ ] Panel pozwala znaleźć zamówienie, sprawdzić zapłatę, przekazać je do realizacji i obsłużyć zgłoszenie klienta.

Weryfikacja: zakup gościa na telefonie, zakup zalogowanego klienta, brak stanu, zmiana ceny, błędna płatność, opóźnione i powtórzone powiadomienie, zwrot oraz brak dostępu klienta do cudzego zamówienia.

## 3. Wdrożenie i dopuszczenie do sprzedaży

- [ ] Uzupełnić dane sprzedawcy, kontakt, regulamin, politykę prywatności, informacje o dostawie, zwrotach i reklamacjach odpowiednie dla działalności.
- [ ] Sprawdzić obowiązki dotyczące informacji o produktach i ich bezpieczeństwie, cen, promocji, dostępności cyfrowej oraz zgód na używane narzędzia. Zakres zależy od asortymentu, podmiotu i sposobu sprzedaży.
- [ ] Usunąć przykładowe produkty, opinie, dane klientów, dostępność, rabaty i fikcyjne numery przesyłek.
- [ ] Sprawdzić pełny koszt zamówienia przed płatnością oraz jednoznaczność przycisku kończącego zakup.
- [ ] Ustawić metadane produktów, mapę witryny, właściwe indeksowanie i przekierowania.
- [ ] Ustawić monitoring dostępności, błędów checkoutu, płatności i poczty, z powiadomieniem do osoby odpowiedzialnej.
- [ ] Wykonać kontrolowany zakup produkcyjny na małą kwotę, potwierdzić rzeczywiste rozliczenie i przejść procedurę realizacji.
- [ ] Przeszkolić obsługę: płatność bez powrotu klienta, brak towaru, opóźnienie wysyłki, zwrot i reklamacja.

Warunek startu: właściciel potrafi przeprowadzić całe zamówienie od zakupu do obsługi po dostawie. Sam wygląd sklepu nie wystarcza do zamknięcia etapu.

## 4. Połączenie z agentami AI

Docelowy przepływ: panel lub czat → usługa agenta → kontrolowane narzędzia API → Drupal Commerce. Klucze API i logika uprawnień pozostają na serwerze. Agent nie otrzymuje bezpośredniego dostępu do bazy produkcyjnej.

| Agent | Pierwsze zadanie | Zakres początkowy | Miara przydatności |
|---|---|---|---|
| Treści | Przygotowanie opisu na podstawie danych dostawcy | Zapis szkicu zatwierdzanego przez człowieka | Czas przygotowania i liczba korekt |
| Obsługi klienta | Odpowiedzi o dostawie, zwrotach i produktach | Odczyt zatwierdzonej bazy wiedzy; przekazanie trudnych spraw obsłudze | Trafność odpowiedzi i poprawność eskalacji |
| Operacyjny | Wskazywanie błędów importu i braków dostępności | Odczyt i raport dla właściciela | Liczba użytecznych wykrytych problemów |
| Sprzedażowy | Dobór produktów do potrzeby i budżetu | Aktualny katalog i dostępność; bez składania zamówienia za klienta | Przejścia do produktu i zakupy po rozmowie |

Kolejność: pierwszy agent treści lub FAQ, następnie odczyt produktów, później status zamówienia po potwierdzeniu tożsamości klienta. Rozbudowę uzależnić od faktycznej liczby spraw i jakości danych.

- [ ] Udostępnić tylko potrzebne funkcje, np. `search_products`, `get_product`, `search_help` i później `get_order_status`.
- [ ] Egzekwować autoryzację po stronie API; sam numer zamówienia nie wystarcza do ujawnienia jego danych.
- [ ] Oddzielić dane klienta, treści produktów i instrukcje agenta; treść opisu nie może przyznawać uprawnień do narzędzi.
- [ ] Wprowadzić limit kosztu, czasu i liczby wywołań, logi z ograniczeniem danych osobowych oraz możliwość wyłączenia integracji.
- [ ] Agent ma wskazywać brak danych i przekazywać sprawę człowiekowi, zamiast wymyślać stan, parametry lub termin dostawy.
- [ ] Przetestować 30–50 reprezentatywnych pytań, w tym próby odczytu cudzych danych i wymuszenia rabatu lub zwrotu.
- [ ] Na etapie startowym publikacje opisów, zmiany cen, refundacje i wysyłki wiadomości marketingowych zatwierdza człowiek.

Agent do programowania może równolegle pomagać przygotowywać zmiany i przeglądać kod. Wdrożenia przechodzą przez repozytorium i środowisko testowe.

## 5. Droga do pierwszej sprzedaży

### Przygotowanie podczas budowy

- [ ] Zapisać prostą propozycję: dla kogo jest sklep, jaką potrzebę rozwiązuje i dlaczego warto kupić właśnie tutaj.
- [ ] Przygotować 3–5 ofert startowych z własnym opisem, prawdziwymi zdjęciami, dostawą i policzoną marżą.
- [ ] Zebrać uwagi od 5–10 osób z docelowej grupy na temat produktu, ceny i trudności zakupu.
- [ ] Wybrać jeden główny kanał pozyskania zgodny z kategorią i budżetem: np. wyszukiwanie produktu, społeczność tematyczna albo partner polecający.
- [ ] Przygotować stronę oferty oraz materiały do wybranego kanału.

### Pierwsze 7 dni po uruchomieniu

1. Dzień 1: kontrolny zakup, sprawdzenie źródeł ruchu i pomiaru ścieżki zakupowej.
2. Dni 2–3: pokazanie oferty właściwej grupie odbiorców, zebranie pytań i obserwacja przeszkód w zakupie.
3. Dni 3–5: mały test jednego kanału, z ustalonym limitem wydatków i warunkiem zatrzymania.
4. Codziennie: sprawdzenie wejść na ofertę, dodania do koszyka, rozpoczęcia płatności, opłaconych zamówień i wiadomości klientów.
5. Po zakupie: potwierdzenie zapłaty, realizacja w obiecanym terminie, prawdziwy tracking i kontakt po dostawie zgodny z preferencjami klienta.
6. Koniec tygodnia: analiza wyniku i wybór jednej najważniejszej poprawki na kolejny tydzień.

Nie obiecywać liczby sprzedaży na podstawie samego uruchomienia reklamy. Termin pierwszego zakupu zależy od oferty, ruchu, ceny i zaufania.

### Pomiar i decyzje

| Sygnał | Co sprawdzić w pierwszej kolejności |
|---|---|
| Brak wejść na produkty | Kanał dotarcia, grupa odbiorców, widoczność i komunikat |
| Wejścia bez dodawania do koszyka | Oferta, cena, parametry, wiarygodność i termin dostawy |
| Koszyki bez zakupu | Całkowity koszt, formularz, metody płatności, błędy na telefonie |
| Zamówienia bez potwierdzonej zapłaty | Statusy operatora, powiadomienia i proces ponowienia płatności |
| Sprzedaż z ujemną marżą | Koszt towaru, pozyskania klienta, rabaty, dostawa i zwroty |

Mierzyć: opłacone zamówienia, dostarczone zamówienia, konwersję, koszt pozyskania klienta, wynik na zamówieniu i czas realizacji. Koszt pozyskania porównywać z marżą po kosztach zmiennych; nie zakładać przyszłych powrotów klientów bez danych. Mała próba daje wskazówki, nie pewność skuteczności kanału.

## Jeśli chodzi również o agentów handlowych

Po potwierdzeniu realizacji zamówień przygotować pilotaż z 1–3 partnerami: grupa klientów, katalog, cennik, zasady poleceń, prowizja, przypisanie sprzedaży przez link lub kod oraz rozliczenie anulowań i zwrotów. Partner dostaje materiały i tylko niezbędny dostęp. Najpierw ocenić opłacone, dostarczone zamówienia i marżę, potem zwiększać liczbę partnerów.

## Priorytety zakresu

**P0 — przed pierwszą sprzedażą:** realna oferta, dostępność, produkty, koszyk, checkout, płatność, dostawa, e-maile, obsługa zamówienia, informacje dla klienta, backup i monitoring.

**P1 — przy uruchomieniu lub tuż po nim:** podstawowe filtrowanie, pomiar lejka, pierwszy agent treści lub FAQ, usprawnienia importu i obsługi.

**P2 — po walidacji:** Klub Tavariva, zaawansowane punkty i kupony, podział paczek między wielu dostawców, autonomiczne kampanie, rozbudowane rekomendacje i kolejne kanały. Jeśli model dostaw wymaga wielu dostawców już przy pierwszym zamówieniu, podział paczek przechodzi do P0 i wymaga nowej estymacji.

## Podział odpowiedzialności i rytm pracy

- Właściciel: oferta, dostawcy, ceny, budżet, umowy, akceptacja treści i gotowość operacyjna.
- Programista: backend, motywy, integracje, testy, środowiska i wdrożenia.
- Obsługa: realizacja, kontrola zapłaty, wysyłki, wiadomości, zwroty i reklamacje. Na początku może to być właściciel.
- AI: przygotowanie materiałów, pomoc w kodzie i analiza danych w granicach udostępnionych narzędzi.

Jedna tablica: Do zrobienia → W pracy → Do sprawdzenia → Gotowe. Każde zadanie ma właściciela, priorytet i sprawdzalny warunek ukończenia. Raz w tygodniu przegląd działającego procesu oraz blokad, z aktualizacją harmonogramu.

## Pierwsze trzy dni

1. Dzień 1: audyt rzeczywistej instalacji, spis braków, wybór obowiązujących wersji kodu i architektury.
2. Dzień 2: wybór produktów oraz dostawcy, kalkulacja marży, uruchomienie formalności płatniczych i dostawczych.
3. Dzień 3: uruchomienie środowiska testowego, jeden prawdziwy produkt w Commerce i backlog P0 prowadzący do zakupu testowego.

## Źródła do wykonania integracji i weryfikacji obowiązków

- [Drupal Commerce — konfiguracja płatności](https://docs.drupalcommerce.org/v2/developer-guide/payments/getting-started/): bramka płatnicza wymaga konfiguracji i integracji z operatorem. Zgodność wybranego modułu z docelową wersją należy sprawdzić osobno.
- [Drupal Commerce — bramki i powiadomienia](https://docs.drupalcommerce.org/v2/developer-guide/payments/creating-payment-gateway/): obsługa komunikacji z operatorem płatności.
- [OpenAI — function calling](https://developers.openai.com/api/docs/guides/function-calling): mechanizm udostępniania agentowi kontrolowanych funkcji aplikacji; wybór dostawcy AI pozostaje otwarty.
- [UOKiK — obowiązki informacyjne](https://prawakonsumenta.uokik.gov.pl/pytania-i-odpowiedzi/obowiazki-informacyjne/): punkt wyjścia do weryfikacji informacji wymaganych w sprzedaży konsumenckiej. Lista w tym planie jest zadaniem do wykonania, a nie potwierdzeniem zgodności sklepu.
