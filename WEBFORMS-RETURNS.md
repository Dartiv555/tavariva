# Formularze i obsługa klienta

Webform obsługuje kontakt, odstąpienie od umowy, zwrot i reklamację. Logowanie, rejestracja, checkout i administracja pozostają natywnymi formularzami Drupal / Commerce, zgodnie z uzgodnieniem.

- Formularze: http://127.0.0.1:8080/admin/structure/webform
- Obsługa zgłoszeń: http://127.0.0.1:8080/admin/commerce/customer-cases
- Kontakt: http://127.0.0.1:8080/kontakt
- Odstąpienie: http://127.0.0.1:8080/odstapienie-od-umowy

`tv_service_forms` tworzy formularze `tv_contact`, `tv_withdrawal`, `tv_return`, `tv_complaint`. Odpowiedzi przechowuje Webform; osobna tabela zawiera statusy, numery i historię obsługi. Załączniki są prywatne. Nie zapisujemy adresu IP w zgłoszeniu; ogranicznik zgłoszeń używa skrótu HMAC.

Na stronie złożonego zamówienia klient otrzymuje przyciski **Zgłoś zwrot towaru** i **Zgłoś reklamację**. Wybiera pozycje i ilości, powód, opis i opcjonalne załączniki. Formularz sprawdza właściciela, zakupione pozycje, ilości i wcześniejsze zgłoszenia. Cudze zamówienie nie może być źródłem zgłoszenia. Samo podanie numeru w adresie lub polu ukrytym nie wystarcza.

Zakładka **Zwroty i reklamacje** konta pokazuje zgłoszenia oraz publiczną historię. Obsługa zmienia status: nowe, w analizie, zatwierdzone, odrzucone, zakończone. Wymagana informacja dla klienta trafia do historii i kolejki e-mail.

Zmiana statusu nie wykonuje refundacji, korekty podatku ani przyjęcia magazynowego. Te operacje wymagają sprawdzenia towaru, płatności i decyzji obsługi. Nie wdrożono automatycznej decyzji prawnej o zasadności reklamacji lub terminie zwrotu.

Na lokalnej instalacji wiadomości przechwytuje testowy kolektor. Przed produkcją skonfiguruj transport poczty, rzeczywisty adres obsługi, retencję danych oraz proces kolejki. Dotychczasowe zgłoszenia natywnego formularza pozostają w archiwum, dostępnym z panelu obsługi.
