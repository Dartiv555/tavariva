<?php

namespace Drupal\hs_slider\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\hs_slider\MediaLibrary\SliderMediaLibraryOpener;
use Drupal\media_library\MediaLibraryState;
use Drupal\media_library\Plugin\Field\FieldWidget\MediaLibraryWidget;

/**
 * Configurable hero slider; each placement has independent settings.
 */
#[Block(id: 'hs_slider', admin_label: new TranslatableMarkup('Tavariva — slider produktowy'), category: new TranslatableMarkup('Tavariva'))]
class HsSliderBlock extends BlockBase {

  private const MAX_SLIDES = 20;

  private const FONTS = [
    'system' => 'system-ui, sans-serif',
    'Arial' => 'Arial, sans-serif',
    'Verdana' => 'Verdana, sans-serif',
    'Tahoma' => 'Tahoma, sans-serif',
    'Georgia' => 'Georgia, serif',
    'Trebuchet MS' => '"Trebuchet MS", sans-serif',
    'Times New Roman' => '"Times New Roman", serif',
  ];

  private const STYLE_GROUPS = [
    'badge' => 'Etykieta',
    'title' => 'Tytuł',
    'highlight' => 'Wyróżniony wiersz',
    'description' => 'Opis',
    'primary' => 'Pierwszy przycisk',
    'secondary' => 'Drugi przycisk',
  ];

  public function defaultConfiguration(): array {
    return ['slides' => [], 'autoplay' => FALSE, 'interval' => 6000, 'heading_tag' => 'p', 'effect' => 'fade', 'duration' => 600, 'gradient' => ['enabled' => TRUE, 'start_color' => '#14253d', 'end_color' => '#14253d', 'start_opacity' => 91, 'end_opacity' => 12, 'mobile_end_opacity' => 65, 'angle' => 90]] + parent::defaultConfiguration();
  }

  public function blockForm($form, FormStateInterface $form_state): array {
    $form['autoplay'] = ['#type' => 'checkbox', '#title' => $this->t('Automatyczne przewijanie'), '#default_value' => $this->configuration['autoplay']];
    $form['interval'] = ['#type' => 'number', '#title' => $this->t('Czas slajdu (milisekundy)'), '#min' => 3000, '#max' => 30000, '#step' => 500, '#default_value' => $this->configuration['interval']];
    $form['heading_tag'] = ['#type' => 'select', '#title' => $this->t('Znacznik tytułu'), '#options' => ['p' => 'P (akapit)', 'h1' => 'H1'], '#default_value' => $this->configuration['heading_tag'] === 'h1' ? 'h1' : 'p', '#description' => $this->t('H1 wybierz tylko, jeśli strona nie ma już głównego nagłówka.')];
    $saved_slides = array_values($this->configuration['slides']);
    $slide_ids = $form_state->get('hs_slider_slide_ids') ?? array_keys($saved_slides);
    $form_state->set('hs_slider_slide_ids', $slide_ids);
    $form_state->set('hs_slider_next_slide_id', $form_state->get('hs_slider_next_slide_id') ?? count($saved_slides));
    $wrapper_id = $form_state->get('hs_slider_wrapper_id') ?? Html::getUniqueId('hs-slider-slide-list');
    $form_state->set('hs_slider_wrapper_id', $wrapper_id);
    $form['slides'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#attributes' => ['id' => $wrapper_id, 'data-hs-slider-order' => TRUE],
      '#attached' => ['library' => ['hs_slider/slide_order']],
      '#after_build' => [[self::class, 'orderSlideElements']],
    ];
    $form['slides']['summary'] = [
      '#markup' => $this->t('Przeciągnij slajdy lub użyj strzałek. Limit: @max slajdów. Zmiany zatwierdza zapis bloku.', ['@max' => self::MAX_SLIDES]),
      '#weight' => -100,
    ];
    $slide_action = [
      '#type' => 'submit',
      '#submit' => [[self::class, 'changeSlideList']],
      '#limit_validation_errors' => [],
      '#attributes' => ['formnovalidate' => 'formnovalidate'],
    ];
    $gradient = ($this->configuration['gradient'] ?? []) + $this->defaultConfiguration()['gradient'];
    $form['gradient'] = ['#type' => 'details', '#title' => $this->t('Gradient tła'), '#tree' => TRUE];
    $form['gradient']['enabled'] = ['#type' => 'checkbox', '#title' => $this->t('Włącz gradient'), '#default_value' => $gradient['enabled']];
    foreach (['start_color' => 'Kolor początku', 'end_color' => 'Kolor końca'] as $key => $label) {
      $form['gradient'][$key] = ['#type' => 'color', '#title' => $this->t($label), '#default_value' => $gradient[$key]];
    }
    foreach (['start_opacity' => 'Krycie początku (%)', 'end_opacity' => 'Krycie końca (%)', 'mobile_end_opacity' => 'Krycie końca na telefonie (%)'] as $key => $label) {
      $form['gradient'][$key] = ['#type' => 'number', '#title' => $this->t($label), '#min' => 0, '#max' => 100, '#step' => 1, '#default_value' => $gradient[$key], '#description' => $this->t('0 = przezroczysty, 100 = nieprzezroczysty.')];
    }
    $form['gradient']['angle'] = ['#type' => 'number', '#title' => $this->t('Kierunek gradientu (stopnie)'), '#min' => 0, '#max' => 360, '#step' => 1, '#default_value' => $gradient['angle'], '#description' => $this->t('90: od lewej do prawej; 180: od góry do dołu; 270: od prawej do lewej.')];
    $form['effect'] = ['#type' => 'select', '#title' => $this->t('Efekt przejścia'), '#options' => ['none' => $this->t('Bez animacji'), 'fade' => $this->t('Zanikanie'), 'slide' => $this->t('Przesunięcie poziome'), 'vertical' => $this->t('Przesunięcie pionowe'), 'zoom' => $this->t('Delikatne przybliżenie')], '#default_value' => $this->configuration['effect'] ?? 'fade'];
    $form['duration'] = ['#type' => 'number', '#title' => $this->t('Czas przejścia (milisekundy)'), '#min' => 100, '#max' => 2000, '#step' => 50, '#default_value' => $this->configuration['duration'] ?? 600, '#description' => $this->t('Np. 600 oznacza 0,6 sekundy. Preferencja ograniczenia ruchu wyłącza animacje.')];
    $image_bundles = [];
    foreach (MediaType::loadMultiple() as $type) {
      if ($type->getSource()->getPluginId() === 'image') {
        $image_bundles[] = $type->id();
      }
    }
    if (!$image_bundles) {
      $form['media_notice'] = ['#markup' => $this->t('Najpierw utwórz typ Media ze źródłem Obraz w Struktura → Typy mediów.')];
    }
    foreach ($slide_ids as $i) {
      $slide = $saved_slides[$i] ?? [];
      $field = [
        '#type' => 'details',
        '#title' => empty($slide['title'])
          ? $this->t('Slajd bez tytułu')
          : $this->t('@title', ['@title' => $slide['title']]),
        '#attributes' => ['data-hs-slider-row' => TRUE],
        '#open' => $i === $form_state->get('hs_slider_open_slide'),
        '#after_build' => [[self::class, 'refreshMediaPreviews']],
      ];
      $field['enabled'] = ['#type' => 'checkbox', '#title' => $this->t('Wyświetlaj slajd'), '#default_value' => $slide['enabled'] ?? FALSE];
      if (\Drupal::moduleHandler()->moduleExists('tv_merchandising')) {
        $selected_product = \Drupal\tv_merchandising\Products::load($slide['product_uuid'] ?? '');
        if (empty($slide['title']) && $selected_product) $field['#title'] = $selected_product->label();
        $field['product_id'] = ['#type' => 'entity_autocomplete', '#target_type' => 'commerce_product', '#title' => $this->t('Produkt (opcjonalny)'), '#default_value' => $selected_product, '#weight' => -20, '#description' => $this->t('Wpisz nazwę produktu. Puste pola tytułu, opisu i zdjęcia pobierzemy z produktu. Baner ukryje się, gdy produkt będzie niedostępny. Zapisz blok, aby zobaczyć podgląd na stronie.')];
        $field['product_link'] = ['#type' => 'checkbox', '#title' => $this->t('Przycisk prowadzi do wybranego produktu'), '#default_value' => $slide['product_link'] ?? TRUE, '#weight' => -19, '#description' => $this->t('Odznacz, aby użyć własnego adresu pierwszego przycisku.')];
      }
      // Keep input paths stable while grouping the existing controls visually.
      $field['enabled']['#prefix'] = '<div class="hs-editor-columns"><div class="hs-editor-content">';
      foreach (['image_media' => 'Zdjęcie tła — Media', 'mobile_image_media' => 'Zdjęcie na telefon — Media (opcjonalne)'] as $key => $label) {
        // SubformState parents may not exist during the initial block form build.
        // Form API restores submitted hidden values during element processing.
        $mid = (int) ($slide[$key] ?? 0);
        $media = $mid ? Media::load($mid) : NULL;
        if (!$image_bundles) {
          $field[$key] = ['#type' => 'value', '#value' => (int) ($slide[$key] ?? 0)];
          $field[$key . '_notice'] = ['#markup' => $this->t('Najpierw utwórz typ Media ze źródłem Obraz.')];
          continue;
        }
        // Keep the target stable when the outer block form rebuilds for AJAX.
        $ids = $form_state->get('hs_slider_media_ids') ?? [];
        $slot = $i . '_' . $key;
        $input_id = $ids[$slot] ?? Html::getUniqueId('hs-slider-media-' . $i . '-' . str_replace('_', '-', $key));
        $ids[$slot] = $input_id;
        $form_state->set('hs_slider_media_ids', $ids);
        $state = MediaLibraryState::create('hs_slider.media_library_opener', $image_bundles, reset($image_bundles), 1, [
          'input_id' => $input_id,
          'slot' => $slot,
          // Opener parameters must retain their types after a query-string round trip.
          // MediaLibraryState hashes serialized parameters; HTTP returns strings.
          'uid' => (string) \Drupal::currentUser()->id(),
        ]);
        $field[$key] = [
          '#type' => 'hidden',
          '#default_value' => $mid,
          '#id' => $input_id,
          '#attributes' => ['id' => $input_id, 'data-hs-media-slot' => $slot],
        ];
        $field[$key . '_widget'] = [
          '#type' => 'fieldset',
          '#title' => $this->t($label),
          '#description' => $key === 'image_media'
            ? $this->t('1920 × 800 px, WebP lub JPG, 200–400 KB. Zostaw miejsce na tekst po lewej.')
            : $this->t('800 × 1200 px, WebP lub JPG, 100–200 KB. Przy pustym polu telefon użyje zdjęcia z komputera.'),
          '#attributes' => ['class' => ['hs-slider-media-picker'], 'data-selection-id' => $input_id, 'data-media-slot' => $slot],
          '#attached' => ['library' => ['hs_slider/media_picker']],
          'preview' => [
            '#type' => 'container',
            '#attributes' => ['id' => $input_id . '-preview', 'class' => ['hs-slider-media-preview'], 'data-hs-media-preview' => $slot, 'aria-live' => 'polite'],
            'media' => SliderMediaLibraryOpener::preview($media),
          ],
          'open' => [
            '#type' => 'button',
            '#value' => $this->t('Wybierz lub dodaj zdjęcie'),
            '#name' => 'hs_slider_media_open_' . $slot,
            '#attributes' => ['data-hs-media-open' => 'true'],
            '#limit_validation_errors' => [],
            '#media_library_state' => $state,
            '#ajax' => ['callback' => [MediaLibraryWidget::class, 'openMediaLibrary'], 'event' => 'click'],
          ],
          'remove' => [
            '#type' => 'html_tag',
            '#tag' => 'button',
            '#value' => $this->t('Usuń wybór'),
            '#attributes' => ['type' => 'button', 'class' => ['button'], 'data-hs-media-remove' => 'true'],
          ],
        ];
      }
      $field['position'] = ['#type' => 'select', '#title' => $this->t('Pozycja zdjęcia'), '#options' => ['center' => $this->t('Środek'), 'left' => $this->t('Lewa strona'), 'right' => $this->t('Prawa strona')], '#default_value' => $slide['position'] ?? 'center', '#description' => $this->t('Określa, którą część zdjęcia zachować podczas przycinania. Wymiary są zaleceniem; sprawdź kadr na komputerze i telefonie. Napisy i przyciski dodawaj w polach slajdu, a nie na zdjęciu.')];
      $field['position']['#prefix'] = '<div class="hs-editor-pair">';
      foreach (['badge' => 'Etykieta nad tytułem', 'title' => 'Tytuł', 'highlight' => 'Wyróżniony wiersz tytułu', 'description' => 'Opis', 'primary_label' => 'Tekst pierwszego przycisku', 'primary_url' => 'Adres pierwszego przycisku', 'secondary_label' => 'Tekst drugiego przycisku', 'secondary_url' => 'Adres drugiego przycisku'] as $key => $label) {
        $field[$key] = ['#type' => $key === 'description' ? 'textarea' : 'textfield', '#title' => $this->t($label), '#default_value' => $slide[$key] ?? '', '#maxlength' => $key === 'description' ? 1000 : 255];
        if (str_ends_with($key, '_url')) {
          $field[$key]['#description'] = $this->t('Ścieżka od / (np. /sklep), https://…, mailto:… lub tel:…. Puste pole ukrywa przycisk.');
        }
      }

      if ($image_bundles) {
        $field['image_media_widget']['#prefix'] = '<div class="hs-editor-pair hs-editor-images">';
        $field['mobile_image_media_widget']['#suffix'] = '</div>';
      }
      $field['badge']['#suffix'] = '</div>';
      $field['description']['#rows'] = 3;
      $field['title']['#prefix'] = '<div class="hs-editor-pair">';
      $field['highlight']['#suffix'] = '</div>';
      foreach (['primary', 'secondary'] as $button) {
        $field[$button . '_label']['#prefix'] = '<div class="hs-editor-pair">';
        $field[$button . '_url']['#suffix'] = '</div>';
      }
      $field['secondary_url']['#suffix'] .= '</div>';
      $slide_gradient = ($slide['gradient'] ?? []) + $gradient;
      $field['gradient'] = $form['gradient'];
      $field['gradient']['#prefix'] = '<div class="hs-editor-appearance">';
      $field['gradient']['#title'] = $this->t('Gradient tła slajdu');
      $field['gradient']['#open'] = !empty($slide['gradient']['override']);
      $field['gradient']['#description'] = $this->t('Zaznacz własny gradient, aby używać poniższych ustawień. Bez zaznaczenia slajd korzysta z gradientu bloku.');
      $field['gradient']['override'] = ['#type' => 'checkbox', '#title' => $this->t('Użyj własnego gradientu dla tego slajdu'), '#default_value' => $slide['gradient']['override'] ?? FALSE, '#weight' => -10];
      foreach ($gradient as $key => $value) {
        $field['gradient'][$key]['#default_value'] = $slide_gradient[$key];
      }
      $field['styles'] = $this->styleForm($slide['styles'] ?? []);
      $field['styles']['#open'] = TRUE;
      $field['styles']['#suffix'] = '</div></div>';
      $field['removed'] = [
        '#type' => 'hidden',
        '#default_value' => '0',
        '#attributes' => ['data-hs-slider-removed' => TRUE],
      ];
      $field['remove_slide'] = [
        '#type' => 'html_tag',
        '#tag' => 'button',
        '#value' => $this->t('Usuń slajd'),
        '#attributes' => ['type' => 'button', 'class' => ['button', 'hs-slider-remove-slide'], 'data-hs-slider-remove-slide' => TRUE],
      ];
      $form['slides'][$i] = $field;
    }
    $form['slides']['add_slide'] = $slide_action + [
      '#name' => 'hs_slider_add_slide',
      '#value' => $this->t('Dodaj slajd'),
      '#weight' => 100,
    ];
    $form['slides']['add_slide']['#attributes']['data-hs-slider-add-slide'] = self::MAX_SLIDES;
    if (count($slide_ids) >= self::MAX_SLIDES) {
      $form['slides']['add_slide']['#attributes']['hidden'] = TRUE;
    }
    return $form;
  }

  private function styleForm(array $styles): array {
    $form = [
      '#type' => 'details',
      '#title' => $this->t('Czcionki i kolory przycisków'),
      '#tree' => TRUE,
      '#description' => $this->t('Puste pola przywracają styl domyślny. Na telefonie własny rozmiar zmniejsza się o 20%, do minimum 10 px.'),
    ];
    $fonts = array_keys(self::FONTS);
    $options = ['' => $this->t('Domyślna')] + array_combine($fonts, $fonts);
    $options['system'] = $this->t('Systemowa');
    foreach (self::STYLE_GROUPS as $key => $label) {
      $group = [
        '#type' => 'fieldset',
        '#title' => $this->t($label),
        '#attributes' => ['class' => ['hs-editor-style']],
      ];
      $group['font'] = [
        '#type' => 'select',
        '#title' => $this->t('Czcionka'),
        '#options' => $options,
        '#default_value' => $styles[$key]['font'] ?? '',
      ];
      $group['size'] = [
        '#type' => 'number',
        '#title' => $this->t('Rozmiar (px)'),
        '#min' => 10,
        '#max' => 96,
        '#step' => 1,
        '#default_value' => $styles[$key]['size'] ?? '',
        '#placeholder' => $this->t('Auto'),
      ];
      $colors = ['color' => 'Tekst'];
      if (in_array($key, ['primary', 'secondary'], TRUE)) {
        $colors += ['background' => 'Tło', 'border' => 'Obramowanie', 'hover' => 'Tło po najechaniu'];
      }
      foreach ($colors as $property => $title) {
        $group[$property] = [
          '#type' => 'textfield',
          '#title' => $this->t($title),
          '#default_value' => $styles[$key][$property] ?? '',
          '#maxlength' => 7,
          '#size' => 8,
          '#placeholder' => '#RRGGBB',
          '#attributes' => ['data-hs-color' => $this->t($title)],
        ];
      }
      $form[$key] = $group;
    }
    return $form;
  }

  /**
   * Builds only allowlisted CSS variables from saved slide settings.
   */
  private function slideStyle(array $styles): string {
    $css = '';
    foreach (self::STYLE_GROUPS as $key => $label) {
      $group = $styles[$key] ?? [];
      $font = self::FONTS[$group['font'] ?? ''] ?? NULL;
      if ($font) {
        $css .= "--hs-$key-font:$font;";
      }
      $size = (int) ($group['size'] ?? 0);
      if ($size >= 10 && $size <= 96) {
        $css .= "--hs-$key-size:{$size}px;";
        $mobile = max(10, (int) round($size * 0.8));
        $css .= "--hs-$key-mobile:{$mobile}px;";
      }
      foreach (['color', 'background', 'border', 'hover'] as $property) {
        $value = $group[$property] ?? '';
        if (preg_match('/^#[0-9a-f]{6}$/iD', $value)) {
          $css .= "--hs-$key-$property:$value;";
        }
      }
    }
    return $css;
  }

  /**
   * Rebuilds the draft list without saving block configuration.
   */
  public static function changeSlideList(array &$form, FormStateInterface $form_state): void {
    $button = $form_state->getTriggeringElement();
    $slide_parents = array_slice($button['#parents'], 0, -1);
    $slide_ids = self::orderedSlideIds($slide_parents, $form_state);
    $form_state->set('hs_slider_open_slide', NULL);
    if (count($slide_ids) < self::MAX_SLIDES) {
      $id = $form_state->get('hs_slider_next_slide_id');
      $slide_ids[] = $id;
      $form_state->set('hs_slider_next_slide_id', $id + 1);
      $form_state->set('hs_slider_open_slide', $id);
    }
    $form_state->set('hs_slider_slide_ids', $slide_ids);
    $form_state->setRebuild();
  }

  /**
   * Restores the posted DOM order when Drupal rebuilds the form.
   */
  public static function orderSlideElements(array $element, FormStateInterface $form_state): array {
    foreach (self::orderedSlideIds($element['#parents'], $form_state) as $position => $id) {
      $element[$id]['#weight'] = $position;
    }
    return $element;
  }

  /**
   * Reads the order of known slide keys without trusting raw slide values.
   */
  private static function orderedSlideIds(array $parents, FormStateInterface $form_state): array {
    $known_ids = $form_state->get('hs_slider_slide_ids') ?? [];
    $input = NestedArray::getValue($form_state->getUserInput(), $parents);
    $posted_ids = array_intersect(array_keys((array) $input), $known_ids);
    $ordered_ids = array_merge($posted_ids, array_diff($known_ids, $posted_ids));
    return array_values(array_filter($ordered_ids, static fn ($id) => ($input[$id]['removed'] ?? '0') !== '1'));
  }

  /**
   * Uses processed Media input to restore previews after a slide-list rebuild.
   */
  public static function refreshMediaPreviews(array $element, FormStateInterface $form_state): array {
    foreach (['image_media', 'mobile_image_media'] as $key) {
      if (isset($element[$key . '_widget']) && (int) $element[$key]['#value'] !== $element[$key]['#default_value']) {
        $mid = (int) $element[$key]['#value'];
        $element[$key . '_widget']['preview']['media'] = SliderMediaLibraryOpener::preview($mid ? Media::load($mid) : NULL);
      }
    }
    return $element;
  }

  public function blockValidate($form, FormStateInterface $form_state): void {
    $slides = $this->submittedSlides($form_state);
    if (count($slides) > self::MAX_SLIDES) {
      $form_state->setError($form['slides'], $this->t('Slider może mieć maksymalnie @max slajdów.', ['@max' => self::MAX_SLIDES]));
    }
    foreach (['start_color', 'end_color'] as $key) {
      if (!preg_match('/^#[0-9a-f]{6}$/iD', (string) $form_state->getValue(['gradient', $key]))) {
        $form_state->setError($form['gradient'][$key], $this->t('Wybierz poprawny kolor w formacie #RRGGBB.'));
      }
    }
    foreach ($this->configuration['slides'] as $legacy_slide) {
      if (!empty($legacy_slide['image']) || !empty($legacy_slide['mobile_image'])) {
        $form_state->setError($form['slides'], $this->t('Przed edycją starego bloku uruchom aktualizację bazy (/update.php lub drush updb), aby przenieść zdjęcia do Media.'));
        break;
      }
    }
    foreach ($slides as $i => $slide) {
      foreach ($slide['styles'] ?? [] as $group => $styles) {
        foreach (['color', 'background', 'border', 'hover'] as $property) {
          $value = $styles[$property] ?? '';
          if ($value !== '' && !preg_match('/^#[0-9a-f]{6}$/iD', $value)) {
            $form_state->setError($form['slides'][$i]['styles'][$group][$property], $this->t('Wpisz kolor w formacie #RRGGBB lub wyczyść pole.'));
          }
        }
      }
      if (!empty($slide['gradient']['override'])) {
        foreach (['start_color', 'end_color'] as $key) {
          if (!preg_match('/^#[0-9a-f]{6}$/iD', (string) ($slide['gradient'][$key] ?? ''))) {
            $form_state->setError($form['slides'][$i]['gradient'][$key], $this->t('Wybierz poprawny kolor w formacie #RRGGBB.'));
          }
        }
      }
      if (!empty($slide['enabled']) && trim($slide['title']) === '' && empty($slide['product_id'])) {
        $form_state->setError($form['slides'][$i]['title'], $this->t('Aktywny slajd wymaga tytułu.'));
      }
      if (!empty($slide['product_id']) && \Drupal::moduleHandler()->moduleExists('tv_merchandising')) {
        $product = \Drupal\commerce_product\Entity\Product::load((int) $slide['product_id']);
        if (!$product) $form_state->setError($form['slides'][$i]['product_id'], $this->t('Wybierz istniejący produkt. Baner pojawi się po publikacji, dodaniu publicznego zdjęcia i przy dodatnim stanie magazynowym.'));
      }
      foreach (['image_media', 'mobile_image_media'] as $key) {
        if (!empty($slide[$key])) {
          $media = Media::load((int) $slide[$key]);
          if (!$media || $media->getSource()->getPluginId() !== 'image' || !$media->access('view')) {
            $form_state->setError($form['slides'][$i][$key], $this->t('Wybierz dostępny element Media typu Obraz.'));
          }
          elseif (\Drupal::moduleHandler()->moduleExists('tv_merchandising') && !\Drupal\tv_merchandising\Products::media((int) $slide[$key], new CacheableMetadata())) {
            $form_state->setError($form['slides'][$i][$key], $this->t('Baner wymaga opublikowanego obrazu z publicznym plikiem.'));
          }
        }
      }
      foreach (['primary_url', 'secondary_url'] as $key) {
        $value = trim($slide[$key]);
        if ($value !== '' && !$this->validLink($value)) {
          $form_state->setError($form['slides'][$i][$key], $this->t('Podaj ścieżkę zaczynającą się od pojedynczego / lub poprawny adres https, http, mailto albo tel.'));
        }
      }
    }
  }

  private function submittedSlides(FormStateInterface $form_state): array {
    $slides = array_intersect_key($form_state->getValue('slides', []), array_flip($form_state->get('hs_slider_slide_ids') ?? []));
    return array_filter($slides, static fn (array $slide) => ($slide['removed'] ?? '0') !== '1');
  }

  private function validLink(string $value): bool {
    if (preg_match('/[\x00-\x20\\\\]/', $value)) {
      return FALSE;
    }
    if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
      return TRUE;
    }
    if (preg_match('/^https?:\/\//i', $value)) {
      return filter_var($value, FILTER_VALIDATE_URL) !== FALSE;
    }
    if (str_starts_with(strtolower($value), 'mailto:')) {
      return filter_var(substr($value, 7), FILTER_VALIDATE_EMAIL) !== FALSE;
    }
    return (bool) preg_match('/^tel:[+0-9][0-9().-]*$/i', $value);
  }

  public function blockSubmit($form, FormStateInterface $form_state): void {
    foreach (['autoplay', 'interval', 'heading_tag', 'effect', 'duration'] as $key) {
      $this->configuration[$key] = $form_state->getValue($key);
    }
    $this->configuration['interval'] = (int) $this->configuration['interval'];
    $this->configuration['autoplay'] = (bool) $this->configuration['autoplay'];
    $this->configuration['duration'] = (int) $this->configuration['duration'];
    $gradient = $form_state->getValue('gradient');
    $gradient['enabled'] = (bool) $gradient['enabled'];
    foreach (['start_opacity', 'end_opacity', 'mobile_end_opacity', 'angle'] as $key) {
      $gradient[$key] = (int) $gradient[$key];
    }
    $this->configuration['gradient'] = $gradient;
    $slides = $this->submittedSlides($form_state);
    $ordered_slides = [];
    foreach (self::orderedSlideIds($form['slides']['#parents'] ?? ['slides'], $form_state) as $id) {
      if (!isset($slides[$id])) {
        continue;
      }
      $slide = $slides[$id];
      if (array_key_exists('product_id', $slide)) {
        $product = !empty($slide['product_id']) ? \Drupal\commerce_product\Entity\Product::load((int) $slide['product_id']) : NULL;
        $slide['product_uuid'] = $product?->uuid() ?? '';
        $slide['product_link'] = (bool) ($slide['product_link'] ?? FALSE);
        unset($slide['product_id']);
      }
      unset($slide['removed']);
      foreach ($slide['styles'] ?? [] as $key => $group) {
        $group = array_filter($group, static fn ($value) => $value !== '' && $value !== NULL);
        if (isset($group['size'])) {
          $group['size'] = (int) $group['size'];
        }
        if ($group) {
          $slide['styles'][$key] = $group;
        }
        else {
          unset($slide['styles'][$key]);
        }
      }
      if (empty($slide['styles'])) {
        unset($slide['styles']);
      }
      if (isset($slide['gradient'])) {
        $slide['gradient']['override'] = (bool) ($slide['gradient']['override'] ?? FALSE);
        $slide['gradient']['enabled'] = (bool) ($slide['gradient']['enabled'] ?? FALSE);
        foreach (['start_opacity', 'end_opacity', 'mobile_end_opacity', 'angle'] as $key) {
          $slide['gradient'][$key] = (int) $slide['gradient'][$key];
        }
      }
      $slide['enabled'] = (bool) $slide['enabled'];
      foreach (['image_media', 'mobile_image_media'] as $key) {
        $slide[$key] = (int) ($slide[$key] ?? 0);
        unset($slide[$key . '_notice'], $slide[$key . '_widget']);
      }
      foreach (['primary_url', 'secondary_url'] as $key) {
        $slide[$key] = trim($slide[$key]);
      }
      $ordered_slides[] = $slide;
    }
    $this->configuration['slides'] = $ordered_slides;
  }

  public function build(): array {
    $slides = [];
    $cache = new CacheableMetadata();
    $generator = \Drupal::service('file_url_generator');
    foreach ($this->configuration['slides'] as $slide) {
      $product_image = FALSE;
      if (\Drupal::moduleHandler()->moduleExists('tv_merchandising')) {
        $cache->addCacheContexts(['url.site', 'languages:language_interface']);
        if (!empty($slide['product_uuid'])) {
          $product = \Drupal\tv_merchandising\Products::data(\Drupal\tv_merchandising\Products::load($slide['product_uuid']), $cache);
          if (!$product) continue;
          foreach (['title', 'description'] as $key) if (trim($slide[$key] ?? '') === '') $slide[$key] = $product[$key];
          if (empty($slide['image_media'])) { $slide['image_media'] = $product['media_id']; $product_image = TRUE; }
          if (!empty($slide['product_link'])) $slide['primary_url'] = $product['url'];
          if (empty($slide['primary_label'])) $slide['primary_label'] = 'Zobacz produkt';
        }
        foreach (['image_media', 'mobile_image_media'] as $media_key) {
          if (!empty($slide[$media_key]) && !\Drupal\tv_merchandising\Products::media((int) $slide[$media_key], $cache)) $slide[$media_key] = 0;
        }
        // Legacy file IDs are never used by product banners.
        unset($slide['image'], $slide['mobile_image']);
      }
      if (empty($slide['enabled']) || empty($slide['title'])) {
        continue;
      }
      foreach (['image', 'mobile_image'] as $key) {
        $file = NULL;
        $mid = $slide[$key . '_media'] ?? 0;
        if ($mid) {
          $media = Media::load($mid);
          if ($media) {
            $cache->addCacheableDependency($media);
            $access = $media->access('view', NULL, TRUE);
            $cache->addCacheableDependency($access);
            if ($access->isAllowed() && $media->getSource()->getPluginId() === 'image') {
              $source_field = $media->getSource()->getSourceFieldDefinition(MediaType::load($media->bundle()))->getName();
              $file = $media->get($source_field)->entity;
            }
          }
          else {
            $cache->addCacheTags(['media_list']);
          }
        }
        elseif (!empty($slide[$key])) {
          // Preserve previously uploaded backgrounds until database updates run.
          $file = File::load($slide[$key]);
        }
        $slide[$key . '_src'] = $file ? $generator->generateString($file->getFileUri()) : '';
        if ($file && \Drupal::moduleHandler()->moduleExists('tv_merchandising')) {
          $public_image = \Drupal\tv_merchandising\Products::media((int) $mid, $cache);
          $slide[$key . '_src'] = $public_image['url'] ?? '';
        }
        if ($file) {
          $cache->addCacheableDependency($file);
        }
      }
      foreach (['primary', 'secondary'] as $key) {
        $value = $slide[$key . '_url'] ?? '';
        $slide[$key . '_link'] = $value !== '' && $this->validLink($value) ? [
          '#type' => 'link',
          '#title' => $slide[$key . '_label'] ?? '',
          '#url' => Url::fromUri(str_starts_with($value, '/') ? 'internal:' . $value : $value),
          '#attributes' => ['class' => ['hs-slider__button', 'hs-slider__button--' . $key]],
        ] : NULL;
      }
      $slide['position'] = in_array($slide['position'] ?? '', ['left', 'center', 'right'], TRUE) ? $slide['position'] : 'center';
      $slide['product_image'] = $product_image;
      $slide['gradient_style'] = !empty($slide['gradient']['override']) ? $this->gradientStyle($slide['gradient']) : '';
      $slide['gradient_style'] .= $this->slideStyle($slide['styles'] ?? []);
      $slides[] = $slide;
    }
    $libraries = $slides ? [count($slides) > 1 ? 'hs_slider/slider' : 'hs_slider/appearance'] : [];
    $build = ['#theme' => 'hs_slider', '#slides' => $slides, '#autoplay' => (bool) $this->configuration['autoplay'], '#interval' => max(3000, (int) $this->configuration['interval']), '#heading_tag' => $this->configuration['heading_tag'] === 'h1' ? 'h1' : 'p', '#gradient_style' => $this->gradientStyle(), '#attached' => ['library' => $libraries]];
    $cache->applyTo($build);
    $effect = $this->configuration['effect'] ?? 'fade';
    $build['#effect'] = in_array($effect, ['none', 'fade', 'slide', 'vertical', 'zoom'], TRUE) ? $effect : 'fade';
    $build['#duration'] = max(100, min(2000, (int) ($this->configuration['duration'] ?? 600)));
    return $build;
  }

  private function gradientStyle(?array $settings = NULL): string {
    $defaults = $this->defaultConfiguration()['gradient'];
    $gradient = ($settings ?? ($this->configuration['gradient'] ?? [])) + $defaults;
    if (!$gradient['enabled']) {
      return '--hs-gradient:none;--hs-gradient-mobile:none;';
    }
    $colors = [];
    foreach (['start_color', 'end_color'] as $key) {
      $hex = preg_match('/^#[0-9a-f]{6}$/iD', (string) $gradient[$key]) ? $gradient[$key] : $defaults[$key];
      $colors[$key] = implode(',', [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))]);
    }
    $angle = max(0, min(360, (int) $gradient['angle']));
    $start = max(0, min(100, (int) $gradient['start_opacity'])) / 100;
    $end = max(0, min(100, (int) $gradient['end_opacity'])) / 100;
    $mobile = max(0, min(100, (int) $gradient['mobile_end_opacity'])) / 100;
    // Only validated colors and bounded numbers enter CSS; no user CSS is accepted.
    return '--hs-gradient:linear-gradient(' . $angle . 'deg,rgba(' . $colors['start_color'] . ',' . $start . '),rgba(' . $colors['end_color'] . ',' . $end . '));--hs-gradient-mobile:linear-gradient(' . $angle . 'deg,rgba(' . $colors['start_color'] . ',' . $start . '),rgba(' . $colors['end_color'] . ',' . $mobile . '));';
  }

  public function calculateDependencies(): array {
    $dependencies = parent::calculateDependencies();
    foreach ($this->configuration['slides'] as $slide) {
      if (!empty($slide['product_uuid']) && \Drupal::moduleHandler()->moduleExists('tv_merchandising')) {
        $dependencies['module'][] = 'tv_merchandising';
        if ($product = \Drupal\tv_merchandising\Products::load($slide['product_uuid'])) $dependencies['content'][] = $product->getConfigDependencyName();
      }
      foreach (['image_media', 'mobile_image_media'] as $key) {
        if (!empty($slide[$key]) && ($media = Media::load($slide[$key]))) {
          $dependencies['content'][] = $media->getConfigDependencyName();
        }
      }
    }
    if (isset($dependencies['content'])) {
      $dependencies['content'] = array_values(array_unique($dependencies['content']));
    }
    return $dependencies;
  }

}
