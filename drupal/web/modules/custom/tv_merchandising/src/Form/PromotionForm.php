<?php
namespace Drupal\tv_merchandising\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\commerce_product\Entity\Product;
use Drupal\tv_merchandising\Products;

final class PromotionForm extends ConfigFormBase {
  public function getFormId() { return 'tv_merchandising_menu'; }
  protected function getEditableConfigNames() { return ['tv_merchandising.menu']; }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['intro'] = ['#markup' => '<p>Banery: wybierz produkt, a zdjęcie, tekst i odnośnik uzupełnią się automatycznie. Możesz nadpisać każde z nich. Polecenia automatyczne wybierają dostępny produkt ze zdjęciem i opisem w danym dziale; to reguły prezentacji, a nie prognoza sprzedaży.</p>'];
    $form['sliders'] = ['#type' => 'details', '#title' => 'Banery na stronie głównej', '#open' => TRUE];
    foreach (\Drupal\block\Entity\Block::loadMultiple() as $block) {
      if ($block->getPluginId() === 'hs_slider') $form['sliders'][$block->id()] = ['#type' => 'link', '#title' => 'Edytuj: ' . $block->label(), '#url' => $block->toUrl('edit-form'), '#prefix' => '<p>', '#suffix' => '</p>'];
    }
    $form['sliders']['add'] = ['#type' => 'link', '#title' => 'Dodaj kolejny slider', '#url' => Url::fromRoute('block.admin_add', ['plugin_id' => 'hs_slider', 'theme' => 'tavariva_them'])];
    $form['departments'] = ['#type' => 'container', '#tree' => TRUE];
    $tree = \Drupal::menuTree()->load('tv-catalog', (new \Drupal\Core\Menu\MenuTreeParameters())->onlyEnabledLinks()->setMaxDepth(1));
    foreach ($tree as $element) {
      $link = $element->link;
      $key = str_replace(':', '__', $link->getPluginId());
      $row = $this->config('tv_merchandising.menu')->get('departments.' . $key) ?? [];
      $form['departments'][$key] = ['#type' => 'details', '#title' => 'Menu: ' . $link->getTitle()];
      $form['departments'][$key]['mode'] = ['#type' => 'select', '#title' => 'Sposób wyboru', '#options' => ['auto' => 'Automatycznie — dostępny produkt w dziale', 'manual' => 'Wybieram produkt', 'original' => 'Oryginalny baner działu', 'off' => 'Bez banera'], '#default_value' => $row['mode'] ?? 'auto'];
      $form['departments'][$key]['product'] = ['#type' => 'entity_autocomplete', '#target_type' => 'commerce_product', '#title' => 'Promowany produkt', '#default_value' => Products::load($row['product_uuid'] ?? ''), '#description' => 'Wpisz fragment nazwy. Wykorzystywany w trybie „Wybieram produkt”. Wyświetli się po publikacji, dodaniu publicznego zdjęcia i przy dodatnim stanie magazynowym.'];
      $form['departments'][$key]['heading'] = ['#type' => 'textfield', '#title' => 'Etykieta', '#maxlength' => 80, '#default_value' => $row['heading'] ?? 'Polecamy w tym dziale'];
    }
    return parent::buildForm($form, $form_state);
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    foreach ($form_state->getValue('departments', []) as $key => $row) {
      if ($row['mode'] === 'manual') {
        if (empty($row['product']) || !Product::load((int) $row['product'])) $form_state->setError($form['departments'][$key]['product'], 'Wybierz istniejący produkt.');
      }
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $rows = [];
    foreach ($form_state->getValue('departments', []) as $key => $row) {
      $product = !empty($row['product']) ? Product::load($row['product']) : NULL;
      $rows[$key] = ['mode' => $row['mode'], 'product_uuid' => $product?->uuid() ?? '', 'heading' => trim($row['heading'])];
    }
    $this->config('tv_merchandising.menu')->set('departments', $rows)->save();
    parent::submitForm($form, $form_state);
  }
}
