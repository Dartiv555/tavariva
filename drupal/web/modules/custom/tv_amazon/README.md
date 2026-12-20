# tv_amazon 1.0.0

Osobny adapter Amazon SP-API: LWA, Listings Items z VALIDATION_PREVIEW oraz Orders 2026-01-01. Wymaga ról konta, Seller/Marketplace ID i kompletnych atrybutów productType.

Instalacja: umieść moduł w web/modules/custom, zainstaluj zależności Composer z projektu i włącz przez Drush. Następnie uruchom aktualizacje bazy oraz cache:rebuild. Zależności i wersje określa plik .info.yml.

Pełne instrukcje i ograniczenia: SUPPLIER-IMPORT.md, CONTENT-PAGES.md, WEBFORMS-RETURNS.md, MARKETPLACES.md, PROFITABILITY.md oraz TESTING-COMMERCE-TOOLS.md w katalogu projektu. Produkcyjne API wymagają konfiguracji i testów z operatorami; same paczki nie zawierają kluczy ani bibliotek. Zgodność całego stosu z Drupal 12 zależy również od wydań modułów contrib.

