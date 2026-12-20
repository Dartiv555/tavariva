# Konfiguracja nowej instalacji Tavariva

Po instalacji zależności Composer i włączeniu modułów uruchom z katalogu `drupal`:

```bash
php8.4 -d memory_limit=512M vendor/drush/drush/drush.php --uri=https://tavariva.pl php:script /home/host844835/domains/tavariva.pl/public_html/scripts/configure-production-layout.php
php8.4 -d memory_limit=512M vendor/drush/drush/drush.php --uri=https://tavariva.pl cr
```

Skrypt tworzy brakujące kategorie, ich menu i adresy, rozmieszcza bloki motywów,
ustawia motywy Tavariva, język polski, walutę PLN i stronę główną `/katalog`.
Przygotowuje brakujące strony informacyjne oraz profil importu Hydrostrefy.
Zachowuje istniejące bloki, treści stron i ustawienia źródła importu.
Ponowne uruchomienie nie powinno tworzyć duplikatów.

Po uruchomieniu:

1. Utwórz sklep w `/admin/commerce/config/stores`, podając rzeczywisty adres
   sprzedawcy, e-mail, walutę PLN i kraje sprzedaży.
2. Skonfiguruj prywatny katalog plików poza katalogiem `drupal/web`.
3. W `/admin/commerce/suppliers` ustaw dla Hydrostrefy sklep, klucz Bearer
   oraz mapowanie i parametry importu. Wykonaj próbny import małej partii.
4. Zweryfikuj dane sprzedawcy, dokumenty, płatności, dostawy i wysyłanie e-maili
   przed uruchomieniem sprzedaży.

Skrypt nie tworzy produktów, sklepu z fikcyjnym adresem ani bramek testowych.
Nie przenosi kont, haseł, kluczy API lub ustawień indeksowania z lokalnej instalacji.
Nie należy zastępować go importem całego lokalnego `config/sync` ani `seed-local.php`.
