# Zdjęcia dostawców

Import produktów dodaje zdjęcia do osobnej kolejki `tv_supplier_media`.
Dzięki temu pobieranie plików nie blokuje importu cen i stanów magazynowych.
Zakończenie importu produktów nie oznacza zakończenia pobierania zdjęć.

Na hostingu należy uruchomić z katalogu repozytorium:

```bash
bash scripts/install-supplier-media-cron.sh
```

Instalator zachowuje pozostałe zadania użytkownika i zapisuje kopię crontaba
w prywatnym katalogu Drupala. Zadanie działa co minutę, przez maksymalnie
45 sekund między plikami. Blokada `flock` zapobiega nakładaniu się procesów;
trwające pobieranie pojedynczego pliku może wydłużyć cykl.

Instalator wymaga PHP 8.4, `flock`, dostępnego crontaba i katalogu
`drupal/private` poza katalogiem publicznym `drupal/web`. Zapisuje zadanie
dla domeny `https://tavariva.pl`. Ponowne uruchomienie zastępuje wyłącznie
zadanie oznaczone `TAVARIVA_SUPPLIER_MEDIA`.

Obrazki pojawiają się po przejściu kolejki. Miniatury są generowane przy
pierwszym wyświetleniu, a obrazy poza ekranem przeglądarka ładuje stopniowo.
