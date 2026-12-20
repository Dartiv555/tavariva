# Hurtownie dropshipping dla Tavariva i wariant z Hydrostrefą

Sprawdzenie publicznych stron: 17.12.2026. Potwierdzenie oznacza deklarację dostawcy na jego stronie, nie test jakości realizacji ani aktywne konto partnerskie. Ceny zakupu i marża wymagają indywidualnej weryfikacji. Nie kontaktowano się z firmami i nie zakładano kont.

## Lista dostawców

| Dostawca i źródło | Dopasowanie asortymentu | Deklarowana integracja | Warunek lub ograniczenie |
|---|---|---|---|
| [Dropcom / KAMAI](https://kamai.eu/dropshipping/) | Dom, ogród, kemping | XML, API; deklarowane automatyczne przekazywanie zamówień; integracje z pośrednikami | Współpraca z firmami; uzyskać dokumentację API, cennik i zasady zwrotów |
| [DIKEL](https://dikel.pl/hurtownia-dropshipping) | Dom, ogród, donice, organizacja | Base Connect albo panel B2B + XML | Bez Base zamówienia ręczne; brak publicznego API zamówień; katalog dropshippingowy jest osobną ofertą |
| [Na-Bu](https://b2b.na-bu.pl/news/n/38/FAQ) | Narzędzia budowlane, malarskie i remontowe | Deklarowane API i eksport XML | Dostawy tylko w Polsce; koszty dostawy po rejestracji |
| [Sellteo](https://b2b.sellteo.pl/dropshipping) | Dom, ogród, kuchnia, narzędzia i pozostałe kategorie | XML oferty oraz osobny XML cen i stanów | Deklarowany bezpłatny dostęp, bez minimum i abonamentu; zamówienia opisane jako składane w panelu; zwroty B2B uzgadniane indywidualnie |
| [Dom Ogród i My](https://hurt.domogrodimy.pl/Wspolpraca-dropshipping-clinks-pol-33.html) | Dom i ogród | XML po aktywacji konta | Brak minimum logistycznego; deklarowana wysyłka do 24 h od zaksięgowania wpłaty; dostępne własne etykiety |
| [Ikonka](https://www.ikonka.eu/hurtownia-dropshipping) | Dom, ogród, zabawki, akcesoria, rekreacja | XML, API, Base Connect | Konto B2B; abonament XML jest usługą płatną — sprawdzić aktualną kwotę i warunki zwolnienia |

Informacje o płatnym dostępie Ikonki: [zasady XML](https://www.ikonka.eu/blog/en/integrations/xml-integration). Nie zakładać, że cały proces jest bezpłatny na podstawie ogólnego hasła o starcie bez zatowarowania.

## Hydrostrefa

Roboczo przyjęto serwis [hydrostrefa.com](https://hydrostrefa.com/). Jest to hurtownia systemów uzdatniania wody z ofertą B2B: filtry, wkłady, zmiękczacze, osmoza, UV i części. Może pasować do specjalistycznego działu Tavariva „Woda i filtracja”.

Nie znaleziono publicznego potwierdzenia dropshippingu, XML ani API. [OWS](https://hydrostrefa.com/ows) dopuszczają dostawę na wskazany adres, ale to nie potwierdza pełnej usługi dropshippingowej. Dokument jest oznaczony jako projekt; aktualne warunki trzeba uzgodnić.

Proponowana współpraca: Hydrostrefa jako dostawca i zaplecze techniczne, Tavariva jako kanał sprzedaży detalicznej. Najpierw proste, jednoznacznie opisane produkty eksploatacyjne. Dobór większych stacji i urządzeń przekazywać do konsultacji technicznej.

Do potwierdzenia: możliwość bezpośredniej neutralnej wysyłki do klienta Tavariva, ceny partnerskie, prawo do użycia materiałów, sposób aktualizacji stanów, przekazywanie zamówień, tracking oraz zasady reklamacji i zwrotów.

## Proponowana kolejność wyboru

To rekomendacja na podstawie dopasowania oferty i deklarowanych możliwości technicznych, bez porównania cen zakupowych i bez testów dostaw:

1. **Hydrostrefa jako potencjalny partner specjalistyczny**, jeśli jej dostępność i warunki można szybko uzgodnić. Nie traktować jej jeszcze jako aktywnego dostawcy dropshipping.
2. **Dropcom / KAMAI** do sprawdzenia pełniejszej automatyzacji przez API.
3. **DIKEL** do porównania oferty domu i ogrodu, szczególnie przy decyzji o użyciu Base.
4. **Na-Bu** przy rozwoju działu narzędzi.
5. **Sellteo, Dom Ogród i My lub Ikonka** do porównania wybranych produktów i warunków, bez importowania wszystkich katalogów na start.

Pilotaż: jeden potwierdzony dostawca, 10–30 produktów i jedna próbna dostawa. Hydrostrefę można dodać jako drugi strumień po uzgodnieniu warunków. Nie mieszać od razu wielu hurtowni w jednym koszyku bez obsługi kosztów i terminów osobnych paczek.

## Sposób połączenia z Tavariva

### Import danych

XML/API dostawcy → walidacja i mapowanie → produkty i warianty Drupal Commerce.

- Klucz integracyjny: identyfikator dostawcy + jego SKU. EAN jako dodatkowe pole do porównań, nie jedyny klucz.
- Import cen zakupu, stanów, parametrów i materiałów, z zachowaniem uzgodnionych praw do ich użycia.
- Częstotliwość aktualizacji dopasowana do ograniczeń dostawcy. Pełny katalog i lekkie aktualizacje cen/stanów obsługiwane osobno.
- Próg minimalnej marży, bufor ostatnich sztuk, alarm starych danych i wstrzymanie sprzedaży, gdy nie można wiarygodnie potwierdzić dostępności.

### Przekazywanie zamówień

Potwierdzona płatność → podział według dostawcy → ponowna kontrola ceny i dostępności → ręczne zatwierdzenie w pilotażu → API albo panel B2B → potwierdzenie przyjęcia → tracking w Tavariva.

API automatyzować dopiero po otrzymaniu dokumentacji i udanym teście. Sam plik XML nie oznacza możliwości przesyłania zamówień. Base lub inny pośrednik jest wariantem do wyceny; gotowe połączenie z docelową wersją Drupal Commerce wymaga osobnego sprawdzenia.

### Rola agentów AI

Agenci mogą przygotowywać szkice opisów, porządkować parametry i raportować anomalie importu. Ceny, stany, zlecenia zakupu i płatności powinny przechodzić przez kontrolowane reguły aplikacji. Agent doradczy korzysta z aktualnych danych i przekazuje specjalistyczny dobór urządzeń do człowieka.

## Pytania przed aktywacją dostawcy

1. Czy wysyłacie bezpośrednio do klienta sklepu, bez własnych ofert reklamowych i dokumentu z ceną zakupu?
2. Jakie są opłaty stałe, opłaty za pakowanie, minima i koszty poszczególnych przesyłek?
3. Jakie są ceny partnerskie i czy obowiązują ograniczenia kanałów sprzedaży?
4. Jak często aktualizowane są stany? Czy dostępna jest rezerwacja towaru?
5. Czy jest próbny XML i dokumentacja API? Czy API obsługuje zamówienia, statusy i tracking?
6. Kiedy zamówienie staje się przyjęte do realizacji i jak zapobiega się duplikatom?
7. Jakie są godziny graniczne, terminy nadania i zasady braków magazynowych?
8. Czy można używać własnych etykiet?
9. Czy można legalnie używać zdjęć, opisów, parametrów i dokumentacji produktów we własnym sklepie?
10. Kto przyjmuje zwroty, reklamacje, uszkodzenia i przesyłki nieodebrane? Jakie są potrącenia?
11. Jak rozliczane są dane odbiorców i jakie dokumenty współpracy są wymagane?

## Najbliższe prace

- Zebrać próbne dane i warunki od 2–3 wybranych dostawców.
- Porównać 10–20 konkretnych produktów: koszt zakupu, realna cena sprzedaży, wysyłka, prowizje, rezerwa na zwroty i koszt pozyskania klienta.
- Wybrać dostawcę po kalkulacji wyniku na zamówieniu i próbnej dostawie.
- Dodać do backlogu Tavariva import pierwszego źródła oraz ręczne przekazanie pierwszego zamówienia.
- Dopiero po sprawdzeniu realizacji automatyzować zamówienia i dodawać kolejnych dostawców.
