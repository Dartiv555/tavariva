# Uwagi do polityk prywatności i cookies Tavariva.pl

Projekty opracowano 23 grudnia 2026 r. na podstawie danych właściciela,
sprawdzenia konfiguracji i wskazanych źródeł. Przed publikacją wymagają
uzupełnienia oznaczonych pól i weryfikacji prawnej dla rzeczywistej działalności.

## Stan sprawdzony i planowane usługi

Na serwerze moduły Google Analytics, Google Tag oraz piksel Facebooka są
wyłączone. W niezależnej sesji sprawdzono stronę główną, kontakt, logowanie
i katalog. Odnotowano wyłącznie żądania do tavariva.pl, bez cookies oraz bez
wpisów w localStorage i sessionStorage w tym przebiegu. Nie jest to dowód
braku cookies po logowaniu, użyciu koszyka albo innych czynnościach.

Klaro jest dostępne lokalnie; przycisk ustawień w stopce otwiera panel.
Skonfigurowano przechowywanie wyboru w cookie `klaro` do 180 dni. W konfiguracji
sesji Drupala `cookie_lifetime` wynosi 2 000 000 sekund, a `gc_maxlifetime`
200 000 sekund. Nie opisano cookie sesji jako usuwanego wyłącznie przy
zamknięciu przeglądarki. Ustawienia Klaro obejmują opcjonalne YouTube i Vimeo.

Właściciel zapowiedział Google Analytics, Google Merchant Center, Google Tag
Manager oraz zewnętrznych partnerów realizacji zamówień. Opis tych usług w
projektach jest wyraźnie oznaczony jako planowany. Sporządzenie dokumentów
nie uruchamia żadnej z nich. Paynow uwzględniono zgodnie z wyborem właściciela;
na serwerze podczas sprawdzenia nie było skonfigurowanej bramki płatniczej.

## Informacje do ustalenia

Nie podano jeszcze dostawców obsługi zamówień i poczty, szczegółów ich umów,
lokalizacji przetwarzania i właściwych mechanizmów transferów. Kategorie
odbiorców opisano, lecz wskazanie konkretnych partnerów pozwoli doprecyzować
role i przekazywanie danych. Nie potwierdzono wyznaczenia IOD; jeśli został
wyznaczony, trzeba dodać jego dane kontaktowe.

Retencja logów i kopii zapasowych wymaga potwierdzenia z dostawcami.
Retencję danych zdarzeń GA4 należy określić w rzeczywistej usłudze po jej
konfiguracji. Nie wpisano fikcyjnych terminów ani deklaracji automatycznego
kasowania zgłoszeń: formularze Webform mają obecnie wyłączony automatyczny
purge. Sam dokument nie wdraża harmonogramu usuwania danych.

Przy uruchamianiu Google należy zweryfikować tagi, dane zdarzeń, odbiorców,
transfery oraz brak analitycznych i reklamowych żądań przed zgodą w przyjętym
modelu podstawowym. Zakres ewentualnego Google Ads, remarketingu, Google
Signals i rozszerzonych konwersji nie został uzgodniony. Merchant Center
opisano w zakresie oferty produktowej, bez zakładania eksportu danych klientów.

## Źródła

- Cele, podstawy, odbiorcy i obowiązek przejrzystej informacji:
  [UODO – obowiązki administratora](https://uodo.gov.pl/pl/645/4097)
  oraz [RODO](https://eur-lex.europa.eu/legal-content/PL/TXT/?uri=CELEX:32016R0679).
- Ograniczenie przechowywania i zrozumiałe kryteria retencji:
  [wyjaśnienia UODO](https://sdt.uodo.gov.pl/pl/676/4260).
- Warunki dostępu do informacji w urządzeniu, w tym wyjątek dla usług
  niezbędnych: [Prawo komunikacji elektronicznej, art. 399](https://eli.gov.pl/api/acts/DU/2024/1221/text.html).
- Okres przechowywania dokumentacji podatkowej:
  [Ministerstwo Finansów – dokumentacja](https://podatki.gov.pl/poradniki-i-informatory/zakonczenie-dzialalnosci-gospodarczej).
- Domyślne cookies i ich konfigurowalność:
  [Google – cookies GA4](https://support.google.com/analytics/answer/11397207).
- Różnica między podstawowym blokowaniem tagów a zaawansowanym wysyłaniem
  sygnałów bez cookies: [Google – Consent Mode](https://support.google.com/tagmanager/answer/14009635?hl=en).
- Zakres danych i zabezpieczenia transferów:
  [Google – dane z witryn partnerskich](https://policies.google.com/technologies/partner-sites?hl=pl),
  [Google – zasady przesyłania danych](https://policies.google.com/privacy/frameworks?hl=pl).
- Operatorzy płatności i właściwe dokumenty:
  [Paynow – regulaminy i prywatność](https://www.paynow.pl/regulaminy).

Uwagi są przeznaczone dla właściciela; nie stanowią części tekstów dla klientów.
