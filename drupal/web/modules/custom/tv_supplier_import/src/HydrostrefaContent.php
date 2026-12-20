<?php
namespace Drupal\tv_supplier_import;

/** Reviewed title rules for the imported Hydrostrefa catalogue, not specifications. */
final class HydrostrefaContent {
  public static function classify(string $title): ?string {
    $rules = [
      'pitcher'=>'/^(J\.\s*Shmidt|Jasper|Provence)\b/iu',
      'chemistry'=>'/^(Sól |Jasol )/iu',
      'softener'=>'/^(Velvet\s+\d|Evo Plus|Hydro Soft|S(?:550|800|1000)$)/iu',
      'iron'=>'/^(HAS|HAC)\s+\d/iu',
      'multimix'=>'/^Hydro (?:multi|mutli)mix/iu',
      'carbon'=>'/^HCP\s/iu',
      'media'=>'/^(Ecomix|Juraperle|CR100$|Birm|Sorbotech|Turbidex|Greensand|Katalox|Pure Soft|Złoże|Purolite|Imerys|Pyrolox|Pure PMB|Dupont|M Dox|Lewatit|Hydro Mn$)/iu',
      'housing'=>'/^(Gross |Korpus |Big Blue )/iu',
      'mechanical'=>'/^(Cintropur NW|HF-Ruotabile|AZUD Spiral|Filtr\s+wstępny)/iu',
      'sleeve'=>'/^NW[\d\/]/iu',
      'filter_parts'=>'/^Support.*Cintropur/iu',
      'undersink'=>'/^(ECO(?: H)? Pro|Kryształ A)/iu',
      'ro'=>'/^(Morion|Midea \d+\s*GPD|Aquaphor RO|RO6$|RO 3000|Cross (Solo|Ray|Max)$|RO-HP|Filtr RObust|CLEVER ERCANO|Midea JS1844S)/iu',
      'membrane'=>'/^(Membrana(?! kapilarna)|CLV-RO|RO-(?:50|100|150)S$)/iu',
      'portable'=>'/^Filtr terenowy/iu',
      'uv_replacement'=>'/^(Promiennik|V12-20|V25-35-40-80|V30-55|V120$)/iu',
      'uv'=>'/^Sterylizator/iu',
      'uv_parts'=>'/^(Oring V5|Pierścień V15|Klucz serwisowy TMA|Mufa KO|Oprawka ceramiczna UV|Podkładka V5)/iu',
      'pitcher_cartridge'=>'/^(Wkład JS|A5|B15|Wkład B15|Maxfor)/iu',
      'mineralizer'=>'/(Magnesium Booster|wkład mineralizujący|^Pro M$)/iu',
      'cartridge'=>'/^(Wkład|K[1-7]|KH$|Pro 1$|Pro HF$|Pro 2$|SOLO PR HF$|S-L-QARB|S-BL$|S-PS|S-PP|GAC|CLV-CS|PCB Midea|Membrana kapilarna)/iu',
      'tap'=>'/^(Bateria|Chromowana wylewka|Podwójna wylewka|Wylewka|Apala|Royal|Amanda|Crystal|Tusar)/iu',
      'pipe'=>'/^Rura PE/iu',
      'pe_fitting'=>'/PEx/iu',
      'hose'=>'/^Przyłącze elastyczne/iu',
      'tools'=>'/^(Kompresor|Klucz serwisowy|Ściągacz)/iu',
      'pressure_tank'=>'/^(Zbiornik ciśnieniowy|Butla zbiornik)/iu',
      'tank_cover'=>'/^Pokrowiec zbiornika/iu',
      'hydrophore'=>'/^Zbiornik GWS/iu',
      'brine_tank'=>'/^Zbiornik (solanki|soli)/iu',
      'head'=>'/^Głowica|^RX-F67C1$/iu',
      'head_parts'=>'/Clack|Pentair|^Restryktor DLFC/iu',
      'softener_parts'=>'/Velvet|Evo|VELVEM|zmiękczacza/iu',
      'valve'=>'/^Elektrozawór/iu',
      'ro_parts'=>'/^(Kolanko|Kolano|Trójnik|Prostka|Szybkozłączka|Złączka|Klips|Zawór kulowy|Przyłącze mosiężne|Restryktor.*Midea)/iu',
      'seals'=>'/^O-RING FB-E14$/iu',
    ];
    foreach($rules as$kind=>$pattern)if(preg_match($pattern,trim($title)))return $kind;
    return NULL;
  }
  public static function types(): array {
    // Text describes the product family only; no invented performance or certifications.
    return [
      'pitcher'=>['Dzbanki filtrujące','dzbanek filtrujący do przygotowywania wody w codziennym użytkowaniu.','Poręczne rozwiązanie do kuchni, które współpracuje z wymiennym wkładem filtrującym.','Dobierz wkład właściwy dla modelu dzbanka i przestrzegaj instrukcji jego wymiany.'],
      'chemistry'=>['Sól i środki eksploatacyjne','materiał eksploatacyjny do obsługi systemów uzdatniania wody.','Uzupełnienie wyposażenia potrzebnego przy eksploatacji lub konserwacji instalacji.','Sprawdź przeznaczenie środka, dawkowanie i instrukcję producenta urządzenia.'],
      'softener'=>['Zmiękczacze wody','urządzenie przeznaczone do zmiękczania wody w instalacji.','Rozwiązanie do instalacji, w której należy ograniczyć twardość wody.','Dobór urządzenia oprzyj na badaniu wody, zapotrzebowaniu i warunkach przyłączenia.'],
      'iron'=>['Odżelaziacze i odmanganiacze','stacja uzdatniania do instalacji wymagających poprawy parametrów wody.','Rodzina urządzeń przeznaczona do instalacji z problemem żelaza lub manganu.','Rodzaj i wielkość stacji dobierz do wyniku analizy wody oraz dostępnego przepływu.'],
      'multimix'=>['Stacje wielofunkcyjne','stacja do wielofunkcyjnego uzdatniania wody.','Przeznaczona do zastosowań, w których dobiera się kilka funkcji uzdatniania w jednym układzie.','Zakres działania konkretnej wersji potwierdź na podstawie dokumentacji i badania wody.'],
      'carbon'=>['Filtry węglowe','filtr z rodziny urządzeń do uzdatniania wody na złożu węglowym.','Element instalacji, w której przewidziano etap filtracji węglowej.','Sprawdź rodzaj głowicy, wielkość złoża i wymagania eksploatacyjne wybranej wersji.'],
      'media'=>['Złoża filtracyjne','materiał do wypełnienia odpowiednio dobranej kolumny lub układu uzdatniania wody.','Zastosowanie zależy od rodzaju złoża i celu, do którego projektowana jest instalacja.','Potwierdź przeznaczenie konkretnego złoża, ilość zasypu oraz wymagania płukania lub regeneracji.'],
      'housing'=>['Korpusy filtrów','obudowa lub korpus do budowy układu filtracji wody.','Stanowi miejsce montażu wkładu dobranego do konkretnej obudowy i warunków instalacji.','Zweryfikuj rozmiar wkładu, przyłącza i dopuszczalne warunki pracy w dokumentacji.'],
      'mechanical'=>['Filtry mechaniczne','filtr do mechanicznego oczyszczania wody w instalacji.','Może stanowić etap filtracji wstępnej przed kolejnymi elementami systemu.','Sprawdź przyłącza, rodzaj elementu filtracyjnego i wymagania dotyczące czyszczenia.'],
      'sleeve'=>['Wkłady Cintropur','wymienny rękaw filtracyjny do odpowiedniej wersji filtra Cintropur.','Element eksploatacyjny wymieniany podczas obsługi filtra.','Porównaj oznaczenie serii NW i dokładność filtracji z wymaganiami posiadanego urządzenia.'],
      'filter_parts'=>['Części do filtrów','element serwisowy do układu filtracji wody.','Przeznaczony do wymiany lub uzupełnienia wyposażenia wskazanego modelu filtra.','Przed zakupem porównaj model filtra, kod części i jej wymiary.'],
      'undersink'=>['Filtry podzlewozmywakowe','system filtracji wody przeznaczony do montażu pod zlewem.','Pozwala zaplanować oddzielny punkt poboru wody filtrowanej w kuchni.','Sprawdź dostępne miejsce, sposób podłączenia i typy wymiennych wkładów.'],
      'ro'=>['Systemy odwróconej osmozy','system filtracji wykorzystujący technologię odwróconej osmozy.','Rozwiązanie do instalacji, w której przewidziano membranowy etap oczyszczania wody.','Potwierdź wymagane ciśnienie, sposób odprowadzania koncentratu i warunki montażu konkretnego modelu.'],
      'membrane'=>['Membrany osmotyczne','wymienna membrana do odpowiednio dobranego systemu odwróconej osmozy.','Część eksploatacyjna przeznaczona do serwisowania układu RO.','Dobierz model membrany, rozmiar obudowy i parametry pracy zgodnie z dokumentacją systemu.'],
      'portable'=>['Filtry turystyczne','filtr z rodziny urządzeń przeznaczonych do użytkowania terenowego.','Rozwiązanie do zastosowań mobilnych zgodnych z instrukcją producenta.','Sprawdź ograniczenia dotyczące wody zasilającej i sposób konserwacji; nazwa produktu nie zastępuje instrukcji.'],
      'uv'=>['Sterylizatory UV','urządzenie UV przeznaczone do odpowiednio zaprojektowanego układu uzdatniania wody.','Instalowane jako etap systemu, którego dobór uwzględnia jakość i przepływ wody.','Potwierdź dobór modelu, wymagane przygotowanie wody i harmonogram obsługi w dokumentacji.'],
      'uv_replacement'=>['Promienniki i osłony UV','element wymienny do określonej wersji urządzenia UV.','Służy do obsługi serwisowej lampy zgodnie z oznaczeniem modelu.','Zweryfikuj, czy zamawiasz promiennik czy osłonę kwarcową, oraz porównaj kod i wymiary części.'],
      'uv_parts'=>['Akcesoria do lamp UV','część lub akcesorium serwisowe do układu UV.','Umożliwia uzupełnienie lub wymianę wskazanego elementu urządzenia.','Sprawdź zgodność z serią lampy, oznaczenie części i wymagania montażowe.'],
      'pitcher_cartridge'=>['Wkłady do dzbanków','wymienny wkład filtrujący do odpowiedniego modelu dzbanka.','Element przeznaczony do okresowej wymiany w ramach codziennej obsługi dzbanka.','Sprawdź zgodność wkładu i liczbę sztuk wskazaną w nazwie oferty.'],
      'mineralizer'=>['Mineralizatory','element do odpowiednio zaprojektowanego etapu mineralizacji wody.','Stosowany jako część kompatybilnego systemu filtracyjnego.','Sprawdź typ przyłączy, miejsce montażu i zgodność z posiadanym systemem.'],
      'cartridge'=>['Wkłady filtrujące','wymienny element filtracyjny do kompatybilnego systemu uzdatniania wody.','Przeznaczony do serwisowania układu zgodnie z oznaczeniem konkretnego wkładu.','Porównaj model, rozmiar i rodzaj połączeń; podobne oznaczenia nie gwarantują zamienności.'],
      'tap'=>['Baterie i wylewki','bateria lub wylewka do punktu poboru wody.','Element wyposażenia kuchennego punktu czerpalnego lub instalacji filtracyjnej.','Sprawdź liczbę obiegów, rodzaj połączeń i wykończenie wskazane dla wybranego modelu.'],
      'pipe'=>['Rury PE','rura PE do wykonania odpowiednio dobranej instalacji.','Element przewodu dobierany według średnicy i warunków projektowanej instalacji.','Zweryfikuj średnicę, grubość ścianki i jednostkę sprzedaży podaną dla produktu.'],
      'pe_fitting'=>['Złączki PE','element połączeniowy do instalacji z rurami PE.','Umożliwia wykonanie połączenia lub zmianę kierunku zgodnie z typem kształtki.','Sprawdź średnice rur oraz rozmiar i rodzaj gwintu wymienione w oznaczeniu.'],
      'hose'=>['Przyłącza elastyczne','przyłącze elastyczne do połączenia elementów instalacji.','Przeznaczone do montażu w miejscu wymagającym połączenia o wskazanej długości i średnicy.','Porównaj długość, rozmiary końcówek oraz dopuszczalne warunki pracy.'],
      'tools'=>['Narzędzia i sprzęt serwisowy','wyposażenie do prac instalacyjnych lub serwisowych.','Zastosowanie zależy od rodzaju narzędzia lub urządzenia wskazanego w nazwie.','Sprawdź przeznaczenie, wymagane zasilanie i zgodność z obsługiwanym elementem.'],
      'pressure_tank'=>['Butle ciśnieniowe','zbiornik lub butla do odpowiednio dobranej instalacji filtracyjnej.','Może stanowić obudowę złoża w zaprojektowanym układzie uzdatniania wody.','Zweryfikuj wymiary, otwory przyłączeniowe i dopuszczalne warunki pracy.'],
      'tank_cover'=>['Pokrowce zbiorników','osłona do zbiornika o odpowiednim oznaczeniu i wymiarach.','Akcesorium do uzupełnienia wyposażenia zgodnego zbiornika.','Porównaj rozmiar zbiornika oraz kolor wskazany w nazwie produktu.'],
      'hydrophore'=>['Zbiorniki hydroforowe','zbiornik do kompatybilnego układu zaopatrzenia w wodę.','Element instalacji dobierany do sposobu jej pracy i potrzeb użytkownika.','Sprawdź wersję, orientację montażu, przyłącze i parametry zbiornika.'],
      'brine_tank'=>['Zbiorniki solanki','zbiornik przeznaczony do układu przygotowywania solanki.','Element instalacji wymagającej zapasu soli lub roztworu regeneracyjnego.','Dobierz pojemność i wyposażenie zbiornika do wymagań konkretnego urządzenia.'],
      'head'=>['Głowice sterujące','głowica do sterowania pracą odpowiedniej kolumny uzdatniania wody.','Element urządzenia, którego wersja musi odpowiadać zastosowanemu złożu i procesowi pracy.','Porównaj dokładne oznaczenie głowicy, przyłącza i sposób sterowania.'],
      'head_parts'=>['Części do głowic','część serwisowa lub przyłączeniowa do głowicy układu uzdatniania.','Przeznaczona do naprawy lub uzupełnienia wyposażenia kompatybilnej wersji głowicy.','Zweryfikuj kod producenta, serię głowicy i wersję części przed montażem.'],
      'softener_parts'=>['Części do zmiękczaczy','element serwisowy do zgodnego modelu zmiękczacza wody.','Umożliwia wymianę wskazanej części lub uzupełnienie wyposażenia urządzenia.','Porównaj oznaczenie modelu, kod części i wersję konstrukcyjną urządzenia.'],
      'valve'=>['Zawory i elektrozawory','zawór do odpowiednio dobranego układu instalacyjnego.','Element przeznaczony do sterowania lub odcinania przepływu zgodnie z dokumentacją.','Sprawdź przyłącza, sposób pracy oraz wymagane napięcie, jeśli dotyczy elektrozaworu.'],
      'ro_parts'=>['Złączki i akcesoria RO','element połączeniowy lub osprzęt do układu filtracji wody.','Przeznaczony do wykonania połączenia odpowiadającego rodzajowi i rozmiarowi wskazanemu w nazwie.','Porównaj średnice wężyka, rodzaj gwintu i typ szybkozłączki z instalacją.'],
      'seals'=>['Uszczelki instalacyjne','element uszczelniający do kompatybilnego połączenia lub urządzenia.','Część serwisowa dobierana na podstawie dokładnego oznaczenia.','Porównaj kod uszczelki, jej wymiary i wymagania materiałowe konkretnego zastosowania.'],
    ];
  }
  public static function path(string $kind): array {
    $branch = match ($kind) {
      'pitcher', 'pitcher_cartridge', 'undersink', 'ro', 'mineralizer', 'tap' => ['Dom i ogród', 'Wyposażenie kuchni'],
      'portable' => ['Sport i turystyka', 'Turystyka i biwak'],
      'tools' => ['Narzędzia', 'Pomiary i warsztat'],
      'pipe', 'pe_fitting', 'hose', 'hydrophore', 'valve', 'seals' => ['Budowa i remont', 'Instalacje hydrauliczne'],
      default => ['Budowa i remont', 'Uzdatnianie wody'],
    };
    return [...$branch, self::types()[$kind][0]];
  }
  public static function description(string $title,string $sku,string $kind): array {
    [, $intro,$use,$check]=self::types()[$kind];$escape=static fn($s)=>\Drupal\Component\Utility\Html::escape($s);
    return ['short'=>mb_substr($title.' — '.$intro,0,500),'body'=>'<h2>'.$escape($title).'</h2><p><strong>'.$escape($title).'</strong> — '.$escape($intro).'</p><h3>Zastosowanie</h3><p>'.$escape($use).'</p><h3>Dobór produktu</h3><p>'.$escape($check).'</p><ul><li>Oznaczenie: '.$escape($title).'</li><li>Kod towaru dostawcy: '.$escape($sku).'</li></ul>'];
  }
}
