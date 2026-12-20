# Megamenu Tavariva 1.1.0

## Aktualizacja z 1.0.0

Podmień pliki w folderze web/modules/custom/tv_menu. Uruchom vendor/bin/drush updb -y i vendor/bin/drush cr. Aktualizacja dodaje menu skrótów i zachowuje blok oraz linki katalogu.

## Nowa instalacja

Wypakuj folder tv_menu do web/modules/custom. Uruchom vendor/bin/drush en tv_menu -y. W Struktura → Układ bloków → Tavariva umieść blok Megamenu Tavariva w regionie Primary navigation i ukryj tytuł bloku.

## Zawartość

- W menu Katalog Tavariva ustaw trzy poziomy. Dział trafia do listy po lewej, jego grupa jest nagłówkiem w środkowej kolumnie, a podkategoria jest linkiem pod grupą.
- W menu Skróty Tavariva dodaj linki Promocje, Nowości i Klub Tavariva. Obok skrótów pojawią się działy Elektronika, Dom i ogród, AGD i Narzędzia, jeśli istnieją w katalogu i prowadzą do strony.
- Opis linku działu ma pierwszeństwo przed opisem z prototypu. Karty i ikony są dopasowane po polskiej nazwie. Pozostałe działy dostają ikonę domyślną i szerszą siatkę kategorii.
- Karty korzystają z lokalnych zdjęć projektu. Przycisk karty prowadzi do adresu danego działu w Drupalu.
- Na komputerze panel otwiera się po najechaniu, kliknięciu lub strzałce w dół na przycisku. Strzałki góra i dół zmieniają dział, strzałka w prawo przechodzi do linków, a Escape zamyka panel. Na telefonie działa pełnoekranowa lista z przyciskiem powrotu do działów.
