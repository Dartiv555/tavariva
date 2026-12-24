<?php
namespace Drupal\tv_catalog;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;

/** Groups native widgets; their field paths and submit handlers stay intact. */
final class ProductEditor {
  public static function alter(array &$form, FormStateInterface $state, bool $variant): void {
    $entity = $state->getFormObject()->getEntity();
    if ($entity->bundle() !== 'default' || !isset($form[$variant ? 'sku' : 'title'])) { return; }
    $form['#theme'] = 'tv_product_editor_form';
    $form['#attributes']['class'][] = 'tv-product-editor';
    $form['#attributes']['data-tv-product-editor'] = '';
    $form['#attached']['library'][] = 'tv_catalog/product_editor';
    $form['tv_editor_intro'] = ['#type' => 'container', '#weight' => -100, '#attributes' => ['class' => ['tv-editor-intro']],
      'type' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => $variant ? t('WARIANT PRODUKTU') : t('KARTA PRODUKTU'), '#attributes' => ['class' => ['tv-editor-eyebrow']]],
      'title' => ['#type' => 'html_tag', '#tag' => 'h2', '#value' => Html::escape($entity->isNew() ? (string) ($variant ? t('Nowy wariant') : t('Nowy produkt')) : (string) $entity->label())],
      'help' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => t('Przełączaj sekcje, a na końcu zapisz wszystkie zmiany jednym przyciskiem.')],
    ];
    $form['tv_editor_tabs'] = ['#type' => 'vertical_tabs', '#weight' => -50, '#default_tab' => 'edit-tv-description'];
    $groups = $variant ? [
      'tv_description' => [t('Opis i identyfikacja'), t('Kod SKU i identyfikatory tego wariantu.')],
      'tv_price_stock' => [t('Cena i magazyn'), t('Cena sprzedaży, stan magazynowy i czas wysyłki dotyczą wyłącznie tego wariantu.')],
      'tv_technical' => [t('Dane techniczne'), t('Wybierz cechy odróżniające wariant. Parametry wspólne są zapisane w produkcie.')],
      'tv_media' => [t('Zdjęcie wariantu'), t('Zdjęcie zastępujące główną fotografię po wybraniu tego wariantu.')],
    ] : [
      'tv_description' => [t('Opis'), t('Nazwa, opis i informacje pomagające klientowi wybrać produkt.')],
      'tv_price_stock' => [t('Cena i magazyn'), t('Ceny i stany edytujesz osobno dla każdego wariantu. Poniżej znajdziesz szybkie przejścia do ich edycji.')],
      'tv_technical' => [t('Dane techniczne'), t('Marka, model i potwierdzone parametry z jednostkami.')],
      'tv_media' => [t('Zdjęcia i pliki'), t('Galeria zdjęć i dokumenty widoczne na karcie produktu.')],
      'tv_sales' => [t('Sprzedaż i SEO'), t('Kategorie, powiązane produkty oraz ustawienia widoczności w wyszukiwarkach.')],
    ];
    $weight = 0;
    foreach ($groups as $name => [$label, $help]) {
      $form[$name] = ['#type' => 'details', '#title' => $label, '#group' => 'tv_editor_tabs', '#open' => TRUE, '#weight' => $weight++, '#attributes' => ['class' => ['tv-editor-section']]];
      $form[$name]['tv_help'] = ['#type' => 'html_tag', '#tag' => 'p', '#value' => $help, '#weight' => -100, '#attributes' => ['class' => ['tv-editor-section__help']]];
    }
    $form['tv_editor_sidebar'] = ['#type' => 'container', '#attributes' => ['class' => ['tv-editor-sidebar']]];
    $form['tv_editor_sidebar']['heading'] = ['#type' => 'html_tag', '#tag' => 'h2', '#value' => t('Publikacja i zapis'), '#weight' => -100];
    $form['tv_publication'] = ['#type' => 'details', '#title' => t('Widoczność'), '#group' => 'tv_editor_sidebar', '#open' => TRUE, '#weight' => 0];
    $form['tv_editor_labels'] = ['#type' => 'details', '#title' => t('Oznaczenia produktu'), '#group' => 'tv_editor_sidebar', '#open' => TRUE, '#weight' => 10, '#attributes' => ['class' => ['tv-editor-labels']]];
    if (!$variant) $form['tv_editor_labels']['help'] = ['#type' => 'html_tag', '#tag' => 'p', '#value' => t('Oznaczenia są widoczne na kartach produktu. Cenę i rzeczywistą obniżkę ustaw w wariancie.'), '#attributes' => ['class' => ['description']]];
    $form['tv_editor_author'] = ['#type' => 'details', '#title' => t('Autor i data'), '#group' => 'tv_editor_sidebar', '#open' => FALSE, '#weight' => 20];
    $map = $variant ? [
      'tv_description' => ['title', 'sku', 'field_ean', 'field_supplier_sku', 'body', 'field_short_description'],
      'tv_price_stock' => ['price', 'list_price', 'field_lowest_30_days', 'field_stock', 'field_stock_quantity', 'field_delivery_days', 'hs_sales', 'commerce_stock_always_in_stock'],
      'tv_technical' => ['field_mpn', 'field_variant_facts'], 'tv_media' => ['field_variant_image'],
      'tv_publication' => ['status', 'langcode'], 'tv_editor_author' => ['uid', 'created'],
    ] : [
      'tv_description' => ['title', 'field_short_description', 'body', 'field_sections', 'field_product_purpose', 'field_product_limits', 'field_product_contents', 'field_features'],
      'tv_technical' => ['field_brand', 'field_model', 'field_supplier', 'field_warranty', 'field_product_facts'],
      'tv_media' => ['field_product_images', 'field_product_documents'],
      'tv_sales' => ['field_categories', 'field_related_products', 'field_meta_tags'],
      'tv_publication' => ['status', 'langcode', 'visibility_settings'],
      'tv_editor_author' => ['uid', 'created'],
      'tv_editor_sidebar' => ['path_settings', 'simple_sitemap'],
      'tv_editor_labels' => ['field_is_new', 'field_is_promotion', 'field_is_best_price', 'field_is_limited', 'field_is_recommended'],
    ];
    foreach ($map as $group => $fields) {
      foreach ($fields as $order => $field) {
        if (isset($form[$field])) { $form[$field]['#group'] = $group; $form[$field]['#weight'] = $order; }
      }
    }
    // Keep native widget paths, access checks and submit handlers unchanged.
    foreach (['meta', 'author', 'advanced', 'footer'] as $name) if (isset($form[$name])) $form[$name]['#access'] = FALSE;
    if (isset($form['path_settings'])) { $form['path_settings']['#weight'] = 30; $form['path_settings']['#title'] = t('Adres URL'); }
    if (isset($form['simple_sitemap'])) { $form['simple_sitemap']['#weight'] = 40; $form['simple_sitemap']['#title'] = t('Mapa XML'); }
    $form['tv_editor_sidebar']['last_saved'] = ['#type' => 'item', '#title' => t('Ostatni zapis'), '#plain_text' => $entity->isNew() ? t('Jeszcze niezapisany') : \Drupal::service('date.formatter')->format($entity->getChangedTime(), 'short'), '#weight' => 50];
    if ($variant) {
      foreach (['price' => t('Cena sprzedaży'), 'list_price' => t('Cena katalogowa')] as $name => $label) {
        if (isset($form[$name]['widget'][0])) { $form[$name]['widget'][0]['#title'] = $label; }
      }
      foreach (array_keys($form) as $name) { if (str_starts_with($name, 'attribute_') && is_array($form[$name])) { $form[$name]['#group'] = 'tv_technical'; } }
      if ($product = $entity->getProduct()) {
        $form['tv_editor_labels']['help'] = ['#plain_text' => t('Oznaczenia są wspólne dla produktu i jego wariantów.')];
        foreach (['field_is_new' => t('Nowość'), 'field_is_promotion' => t('Promocja'), 'field_is_best_price' => t('Super cena'), 'field_is_limited' => t('Oferta limitowana')] as $field => $label) if ($product->hasField($field) && $product->get($field)->access('view') && $product->get($field)->value) $form['tv_editor_labels'][$field] = ['#type' => 'html_tag', '#tag' => 'span', '#value' => $label, '#attributes' => ['class' => ['tv-editor-label-chip']]];
        $edit = $product->toUrl('edit-form', ['fragment' => 'edit-tv-editor-labels']);
        if ($edit->access()) $form['tv_editor_labels']['edit'] = ['#type' => 'link', '#title' => t('Zmień oznaczenia produktu'), '#url' => $edit, '#prefix' => '<p>', '#suffix' => '</p>'];
        $form['tv_editor_address'] = ['#type' => 'details', '#title' => t('Adres URL i mapa XML'), '#group' => 'tv_editor_sidebar', '#weight' => 30, '#open' => TRUE, 'help' => ['#plain_text' => t('Wariant korzysta ze strony i ustawień mapy XML produktu.')]];
        if ($product->access('view')) $form['tv_editor_address']['url'] = ['#type' => 'link', '#title' => $product->toUrl()->toString(), '#url' => $product->toUrl(), '#prefix' => '<p>', '#suffix' => '</p>'];
        $edit = $product->toUrl('edit-form', ['fragment' => 'edit-path-settings']);
        if ($edit->access()) $form['tv_editor_address']['edit'] = ['#type' => 'link', '#title' => t('Edytuj URL i mapę XML produktu'), '#url' => $edit];
        $url = $product->toUrl('edit-form', ['fragment' => 'edit-tv-description']);
        if ($url->access()) { $form['tv_description']['parent_product'] = ['#type' => 'link', '#title' => t('Edytuj wspólny opis produktu'), '#url' => $url, '#weight' => 80, '#attributes' => ['class' => ['tv-editor-link']]]; }
        if ($facts = ProductFacts::allRows($product)) {
          $form['tv_technical']['inherited_facts'] = ['#type' => 'details', '#title' => t('Parametry wspólne produktu — podgląd'), '#weight' => 90, '#open' => FALSE, 'table' => ['#type' => 'table', '#header' => [t('Parametr'), t('Wartość')], '#rows' => array_map(static fn(array $row) => [['data' => ['#plain_text' => $row['label']]], ['data' => ['#plain_text' => trim($row['value'] . ' ' . $row['unit'])]]], $facts)]];
        }
      }
    }
    else {
      self::secondaryGroup($form, 'tv_questions', t('Pytania i odpowiedzi'), 'tv_description', ['field_product_questions'], 90);
      self::secondaryGroup($form, 'tv_legacy_specs', t('Dotychczasowa tabela specyfikacji'), 'tv_technical', ['field_specifications'], 90);
      self::variants($form, $entity);
    }
    self::additionalFields($form, $entity);
    self::fieldSettings($form, $entity, $variant);
    if (isset($form['actions']['submit'])) { $form['actions']['submit']['#value'] = $variant ? t('Zapisz wariant') : t('Zapisz produkt'); }
    if (isset($form['actions']['submit_continue'])) { $form['actions']['submit_continue']['#value'] = t('Zapisz i dodaj warianty'); }
    if (isset($form['actions'])) { $form['actions']['#attributes']['class'][] = 'tv-editor-actions'; }
  }

  /** Group new configurable widgets without changing field access or paths. */
  private static function additionalFields(array &$form, $entity): void {
    $fields = [];
    foreach ($entity->getFieldDefinitions() as $name => $definition) {
      if ($definition instanceof \Drupal\field\FieldConfigInterface && isset($form[$name]) && empty($form[$name]['#group']) && ($form[$name]['#access'] ?? TRUE) !== FALSE) $fields[] = $name;
    }
    if (!$fields) return;
    $form['tv_additional'] = ['#type' => 'details', '#title' => t('Dodatkowe pola'), '#group' => 'tv_editor_tabs', '#open' => TRUE, '#weight' => 80, '#attributes' => ['class' => ['tv-editor-section']]];
    foreach ($fields as $name) $form[$name]['#group'] = 'tv_additional';
  }

  /** Link to native Field UI configuration using its own access checks. */
  private static function fieldSettings(array &$form, $entity, bool $variant): void {
    if (!\Drupal::moduleHandler()->moduleExists('field_ui')) return;
    $type = $entity->getEntityTypeId();
    $bundleType = $entity->getEntityType()->getBundleEntityType();
    $productBundle = $variant ? ($entity->getProduct()?->bundle() ?? 'default') : $entity->bundle();
    $links = [
      'product' => [t('Pola produktu'), 'entity.commerce_product.field_ui_fields', ['commerce_product_type' => $productBundle]],
      'variation' => [t('Pola wariantu'), 'entity.commerce_product_variation.field_ui_fields', ['commerce_product_variation_type' => $variant ? $entity->bundle() : 'default']],
      'form' => [t('Układ formularza edycji'), 'entity.entity_form_display.' . $type . '.default', [$bundleType => $entity->bundle()]],
      'display' => [t('Wyświetlanie pól na stronie'), 'entity.entity_view_display.' . $type . '.default', [$bundleType => $entity->bundle()]],
    ];
    $section = ['#type' => 'details', '#title' => t('Własne pola i układ'), '#group' => 'tv_editor_sidebar', '#open' => TRUE, '#weight' => 60];
    $visible = FALSE;
    foreach ($links as $key => [$title, $route, $parameters]) {
      $url = Url::fromRoute($route, $parameters);
      if (!$url->access()) continue;
      $section[$key] = ['#type' => 'link', '#title' => $title, '#url' => $url, '#prefix' => '<p>', '#suffix' => '</p>'];
      $visible = TRUE;
    }
    if ($visible) $form['tv_editor_field_settings'] = $section;
  }

  private static function secondaryGroup(array &$form, string $name, $label, string $parent, array $fields, int $weight): void {
    $form[$name] = ['#type' => 'details', '#title' => $label, '#group' => $parent, '#open' => FALSE, '#weight' => $weight];
    foreach ($fields as $field) { if (isset($form[$field])) { $form[$field]['#group'] = $name; } }
  }

  private static function variants(array &$form, $product): void {
    if ($product->isNew()) {
      $form['tv_price_stock']['new_product_help'] = ['#markup' => '<p>' . t('Najpierw zapisz produkt. Przycisk „Zapisz i dodaj warianty” otworzy edycję ceny, kodu SKU i stanu magazynowego.') . '</p>'];
      return;
    }
    $rows = [];
    foreach ($product->getVariations() as $variation) {
      if (!$variation->access('view')) { continue; }
      $url = $variation->toUrl('edit-form');
      $link = $url->access() ? ['#type' => 'link', '#title' => t('Edytuj wariant'), '#url' => $url, '#attributes' => ['class' => ['tv-editor-link']]] : ['#plain_text' => '—'];
      $rows[] = [
        ['data' => ['#plain_text' => $variation->getSku()]],
        ['data' => $variation->get('price')->view(['label' => 'hidden'])],
        ['data' => $variation->hasField('field_stock_quantity') ? $variation->get('field_stock_quantity')->view(['label' => 'hidden', 'type' => 'number_integer']) : ['#plain_text' => '—']],
        ['data' => ['#plain_text' => $variation->isPublished() ? t('Aktywny') : t('Nieaktywny')]], ['data' => $link],
      ];
    }
    $form['tv_price_stock']['table'] = ['#type' => 'table', '#header' => ['SKU', t('Cena'), t('Stan magazynowy'), t('Status'), t('Edycja')], '#rows' => $rows, '#empty' => t('Ten produkt nie ma jeszcze wariantów.'), '#attributes' => ['class' => ['tv-editor-variants']]];
    $url = Url::fromRoute('entity.commerce_product_variation.collection', ['commerce_product' => $product->id()]);
    if ($url->access()) { $form['tv_price_stock']['manage'] = ['#type' => 'link', '#title' => t('Zarządzaj wariantami i dodaj nowy'), '#url' => $url, '#attributes' => ['class' => ['tv-editor-link']], '#weight' => 90]; }
  }
}
