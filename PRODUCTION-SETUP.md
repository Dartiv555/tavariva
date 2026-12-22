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

## Raport stanu, media i formularze

Fragment `drupal/settings.production-health.php` ustawia zaufane domeny
`tavariva.pl` i `www.tavariva.pl` oraz walidację formularzy po stronie Drupala.
W produkcyjnym `web/sites/default/settings.php` dodaj raz:

```php
require dirname(__DIR__, 3) . '/settings.production-health.php';
```

Po `composer install` uruchom w katalogu `drupal` (PHP CLI musi wskazywać 8.4):

```bash
php8.4 vendor/drush/drush/drush.php --uri=https://tavariva.pl en honeypot -y
php8.4 vendor/drush/drush/drush.php --uri=https://tavariva.pl php:script /home/host844835/domains/tavariva.pl/public_html/scripts/configure-production-health.php
php8.4 vendor/drush/drush/drush.php --uri=https://tavariva.pl webform:libraries:download -y
php8.4 vendor/drush/drush/drush.php --uri=https://tavariva.pl cr
```

Przed aktualizacją bibliotek wykonaj ich kopię: polecenie Webform zastępuje
lokalne kopie zarządzanych bibliotek. Zależności PHP i ich wersje są w Composer,
a wersje bibliotek JavaScript określa zainstalowana wersja Webform.
Nie dodawaj pobranych bibliotek, ustawień bazy ani kopii zapasowych do Gita.
