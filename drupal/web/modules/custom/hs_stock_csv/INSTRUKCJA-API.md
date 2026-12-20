# Wholesaler — instrukcja dla klienta

## 1. Otwórz swój cennik

Zaloguj się na konto klienta u dostawcy. W menu konta wybierz **Wholesaler** lub otwórz `/wholesaler` w jego sklepie.

Zobaczysz wyłącznie ceny dostępne dla Twojej grupy:

- **Twoja cena zakupu brutto** — cena, za którą kupujesz od dostawcy.
- **Cena sprzedaży brutto** — standardowa cena sprzedaży produktu z pola Price.
- **Stan** — dostępna liczba jednostek, jeśli dostawca udostępnia te dane.

Obie ceny są kwotami **brutto**. Nie doliczaj VAT drugi raz. Waluty mogą się różnić — odczytuj je z odpowiednich kolumn. Do pobrania pliku w przeglądarce użyj przycisku **Pobierz CSV**. Pobierze cały dostępny cennik, a nie tylko aktualnie wyświetlaną stronę. Przycisk otwiera `/wholesaler/pobierz-csv` i korzysta z Twojego zalogowania — nie wpisuj tam klucza API. Dla automatycznego importera nadal używaj adresu `/wholesaler.csv` i nagłówka Bearer.

## 2. Wygeneruj klucz do swojego sklepu

1. Na stronie Wholesaler kliknij **Klucz API**.
2. Kliknij **Wygeneruj klucz API**. Jeśli masz już klucz, przycisk nazywa się **Wygeneruj nowy klucz**.
3. Skopiuj wyświetlony klucz przyciskiem **Kopiuj klucz API** i zachowaj go w bezpiecznym miejscu. Jest pokazywany tylko raz.
4. Wróć do ustawień klucza i skopiuj **Adres pliku CSV**.

Klucz traktuj jak hasło. Osoba, której go przekażesz, może pobrać Twój cennik. Nie daje on dostępu do edycji produktów ani do cenników innych grup. Nie umieszczaj klucza w adresie strony i nie publikuj go w wiadomościach lub zrzutach ekranu.

## 3. Podłącz importer w drugim sklepie

W konfiguracji importera podaj adres CSV skopiowany ze strony Wholesaler i ustaw nagłówek:

```text
Authorization: Bearer TWOJ_KLUCZ_API
```

Zastąp `TWOJ_KLUCZ_API` własnym kluczem. W miejscu adresu użyj adresu dostawcy, np.:

```text
https://twoj-dostawca.pl/wholesaler.csv
```

Importer musi obsługiwać **niestandardowe nagłówki HTTP**. Samo pole z adresem XML/CSV może nie wystarczyć. Nie podawaj importerowi hasła do swojego konta — klucz API wystarcza do automatycznego pobierania danych. Logowanie w przeglądarce jest potrzebne do podglądu i zarządzania kluczem, ale nie do każdego automatycznego pobrania.

Ustaw format CSV, kodowanie **UTF-8** i separator **średnik (`;`)**. Kwoty w pliku mają kropkę dziesiętną. Połącz produkty po kolumnie `sku`; podczas importu zachowaj zera na początku indeksu. Nie otwieraj i nie zapisuj pliku ponownie w Excelu, jeśli program zamienia kwoty na daty.

## 4. Przypisz kolumny

| Kolumna | Znaczenie |
| --- | --- |
| `sku` | Indeks wariantu produktu do dopasowania w Twoim sklepie |
| `nazwa` | Nazwa wariantu |
| `cena_zakupu_brutto` | Twoja grupowa cena zakupu od dostawcy |
| `waluta_zakupu` | Waluta ceny zakupu, np. PLN |
| `cena_sprzedazy_brutto` | Standardowa cena sprzedaży z Price |
| `waluta_sprzedazy` | Waluta ceny sprzedaży |
| `stock` | Aktualna ilość; pusta komórka oznacza brak danych, nie zero |
| `image_url` | Pełny adres publicznego zdjęcia wariantu; jeśli go nie ma, zdjęcia produktu |

Pole `stock` zawiera **stan docelowy**, nie ilość do dodania: jeżeli masz 9 sztuk, a plik zawiera 6, po synchronizacji ma być 6. W swoim importerze wybierz zastępowanie stanów. Kwoty przypisz zgodnie z przeznaczeniem — nie pomyl ceny zakupu z ceną sprzedaży. Jeśli chcesz ustalać własną cenę sprzedaży, nie włączaj nadpisywania jej z pliku.

`image_url` pozwala importerowi pobrać zdjęcie. Pusta komórka oznacza brak publicznego zdjęcia; nie powinna automatycznie usuwać zdjęć, które masz już w sklepie.

## 5. Sprawdź pierwszą synchronizację

Przed włączeniem cyklicznego pobierania sprawdź kilka produktów: dopasowanie SKU, obie ceny brutto, waluty, stan i zdjęcie. Szczególnie sprawdź produkt ze stanem 0. Częstotliwość synchronizacji ustawiasz w importerze swojego sklepu; Wholesaler zwraca aktualne dane przy każdym pobraniu.

## 6. Zmień lub wyłącz dostęp

- **Wygeneruj nowy klucz** — poprzedni natychmiast przestaje działać. Nowy klucz wpisz także w importerze.
- **Unieważnij klucz** — automatyczne pobieranie przestaje działać. Aby je wznowić, wygeneruj nowy klucz.
- Po zmianie grupy klienta dane pobierane tym samym kluczem będą pochodziły z nowego cennika. Zablokowane konto nie ma dostępu do pliku.

## Najczęstsze problemy

| Problem | Co sprawdzić |
| --- | --- |
| `401` — nieprawidłowy klucz | Czy nagłówek zawiera `Bearer`, spację i aktualny klucz? Czy poprzedniego klucza nie wymieniono lub nie unieważniono? |
| `403` — brak dostępu | Użyj HTTPS. Poproś dostawcę o sprawdzenie uprawnień konta i włączenia udostępniania. |
| `400` — za duży eksport | Limit obejmuje katalog do 10 000 wariantów. Dostawca może zalecić podział pobierania filtrem `?sku=FRAGMENT`. |
| `409` — nie można przygotować pliku | Skontaktuj się z dostawcą; może to być problem z konfiguracją cen. |
| Brak produktu w pliku | Produkt musi być opublikowany, należeć do sklepu i mieć aktywną cenę dla Twojej grupy przy progu ilościowym 1. |
| Nie wiesz, czy importer obsługuje API | Przekaż wykonawcy sklepu adres CSV, powyższy opis kolumn i informację o nagłówku Authorization. Klucz przekaż bezpiecznie. |

Dotychczasowe adresy `/moj-cennik`, `/moj-cennik/klucz-api` i `/moj-cennik.csv` nadal działają. Przy nowej konfiguracji korzystaj z adresów Wholesaler.
