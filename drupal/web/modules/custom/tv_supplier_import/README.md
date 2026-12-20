# tv_supplier_import 1.1.0

Importer wielu źródeł CSV, XML, JSON i JSONL. Profil Hydrostrefy /wholesaler.csv wymaga klucza Bearer zapisanego przez Key. Duże importy obsługuje trwała kolejka.

Instalacja: umieść moduł w web/modules/custom, zainstaluj zależności Composer z projektu i włącz przez Drush. Następnie uruchom aktualizacje bazy oraz cache:rebuild. Zależności i wersje określa plik .info.yml.

Pełne instrukcje i ograniczenia: SUPPLIER-IMPORT.md, CONTENT-PAGES.md, WEBFORMS-RETURNS.md, MARKETPLACES.md, PROFITABILITY.md oraz TESTING-COMMERCE-TOOLS.md w katalogu projektu. Produkcyjne API wymagają konfiguracji i testów z operatorami; same paczki nie zawierają kluczy ani bibliotek. Zgodność całego stosu z Drupal 12 zależy również od wydań modułów contrib.


