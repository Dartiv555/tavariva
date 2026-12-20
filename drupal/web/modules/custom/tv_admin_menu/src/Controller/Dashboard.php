<?php
namespace Drupal\tv_admin_menu\Controller;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
final class Dashboard extends ControllerBase {
  public function page(): array {
    $build = ['#type'=>'container','#attributes'=>['class'=>['ta-dashboard']], '#cache'=>['contexts'=>['user.permissions'], 'tags'=>['config:core.extension']]];
    $build['intro']=['#type'=>'container','#attributes'=>['class'=>['ta-dashboard__welcome']], 'heading'=>['#type'=>'html_tag','#tag'=>'h2','#value'=>'Wszystko, czego potrzebujesz do obsługi sklepu'], 'text'=>['#type'=>'html_tag','#tag'=>'p','#value'=>'Zarządzaj katalogiem, zamówieniami i kanałami sprzedaży. Wybierz obszar pracy poniżej lub skorzystaj z wielopoziomowego menu.']];
    $groups=[
      'Katalog i magazyn'=>[
        ['entity.commerce_product.collection','Produkty','Opisy, zdjęcia, warianty i publikacja.'],
        ['view.tv_variants.page_1','Warianty i identyfikatory','Wyszukiwanie SKU, EAN oraz stanów.'],
        ['tv_catalog_facets.settings','Parametry i filtry','Wybierz cechy produktów widoczne w katalogu.'],
        ['hs_stock_csv.import','Import stanów i cen','Przygotuj podgląd korekt istniejących SKU.'],
      ],
      'Sprzedaż i obsługa klienta'=>[
        ['entity.commerce_order.collection','Zamówienia','Realizacja, płatności i dane dostawy.'],
        ['tv_service_forms.admin','Zwroty i reklamacje','Obsługuj zgłoszenia i aktualizuj ich statusy.'],
        ['entity.webform.collection','Formularze i wiadomości','Edytuj formularze obsługi klienta i ich wyniki.'],
        ['tv_profitability.allegro','Opłacalność Allegro','Porównaj cały katalog, ceny zakupu i potencjał sprzedaży.'],
      ],
      'Dostawcy i marketplace'=>[
        ['tv_supplier_import.dashboard','Pliki i API dostawców','CSV, XML, JSON, mapowanie i harmonogramy.'],
        ['tv_marketplace.dashboard','Kanały sprzedaży','Allegro, ERLI i Amazon — oferty i zamówienia.'],
        ['queue_ui.overview_form','Kolejki zadań','Kontroluj pobieranie, importy i zdjęcia.'],
      ],
      'Treści i ustawienia'=>[
        ['tv_merchandising.settings','Banery i produkty w menu','Edytuj slider i wybierz produkt promowany w każdym dziale.'],
        ['system.admin_content','Strony i zawartość','Regulamin, dostawa, polityki i sekcje ze zdjęciami.'],
        ['entity.menu.collection','Menu sklepu','Edytuj odnośniki i ich kolejność w stopce.'],
        ['tv_support.settings','Sprzedawca i dokumenty','Dane firmy oraz zatwierdzenie informacji sklepu.'],
        ['system.admin_config','Konfiguracja','Pozostałe ustawienia Drupala i sklepu.'],
      ],
    ];
    foreach($groups as $title=>$cards){
      $section=['#type'=>'container','#attributes'=>['class'=>['ta-dashboard__section']], 'title'=>['#type'=>'html_tag','#tag'=>'h2','#value'=>$title], 'cards'=>['#type'=>'container','#attributes'=>['class'=>['ta-dashboard__grid']]]];
      foreach($cards as [$route,$label,$description]){
        try{$url=Url::fromRoute($route);$access=$url->access(NULL,TRUE);}catch(\Symfony\Component\Routing\Exception\RouteNotFoundException){continue;}
        if(!$access->isAllowed())continue;
        $card=['#type'=>'container','#attributes'=>['class'=>['ta-dashboard__card']], 'link'=>['#type'=>'link','#title'=>$label,'#url'=>$url], 'description'=>['#type'=>'html_tag','#tag'=>'p','#value'=>$description]];
        \Drupal\Core\Cache\CacheableMetadata::createFromObject($access)->applyTo($card);
        $section['cards'][]=$card;
      }
      if(count($section['cards'])>2)$build[]=$section;
    }
    return $build;
  }
}
