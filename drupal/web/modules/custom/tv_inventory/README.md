# tv_inventory 1.0.0

Commerce Stock: źródło stanu, migracja początkowych ilości i projekcja Search API. Konfiguracja tworzy jeden wewnętrzny stan sklepu, bez lokalizacji półek.

Instalacja: umieść moduł w web/modules/custom, zainstaluj zależności Composer z projektu i włącz przez Drush. Następnie uruchom aktualizacje bazy oraz cache:rebuild. Zależności i wersje określa plik .info.yml.

Pełne instrukcje i ograniczenia: SUPPLIER-IMPORT.md, CONTENT-PAGES.md, WEBFORMS-RETURNS.md, MARKETPLACES.md, PROFITABILITY.md oraz TESTING-COMMERCE-TOOLS.md w katalogu projektu. Produkcyjne API wymagają konfiguracji i testów z operatorami; same paczki nie zawierają kluczy ani bibliotek. Zgodność całego stosu z Drupal 12 zależy również od wydań modułów contrib.

