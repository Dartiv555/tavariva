<?php

namespace Drupal\hs_views_table_rotate\Plugin\views\style;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\views\Plugin\views\field\EntityField;
use Drupal\views\Plugin\views\style\StylePluginBase;

/**
 * Displays result entities as columns and their nonempty fields as rows.
 *
 * @ViewsStyle(
 *   id = "hs_views_table_rotate",
 *   title = @Translation("HS — Tabela obrócona (transpozycja)"),
 *   help = @Translation("Wyświetla produkty lub warianty w kolumnach i ukrywa puste pola."),
 *   theme = "hs_views_table_rotate_table",
 *   display_types = {"normal"}
 * )
 */
class HsViewsTableRotate extends StylePluginBase {

  /**
   * {@inheritdoc}
   */
  protected $usesFields = TRUE;

  /**
   * {@inheritdoc}
   */
  public function render() {
    if (empty($this->view->result)) {
      return [];
    }

    // Use Views rendering so relationships, tokens and rewrites are respected.
    $this->renderFields($this->view->result);
    $cache = new CacheableMetadata();
    foreach ($this->view->result as $result) {
      $entity = $result->_entity ?? NULL;
      if ($entity) {
        $cache->addCacheableDependency($entity);
      }
    }

    $rows = [];
    foreach ($this->view->field as $field_id => $field) {
      if (!empty($field->options['exclude'])) {
        continue;
      }

      $cells = [['data' => $field->label()]];
      $has_value = FALSE;
      foreach ($this->view->result as $index => $result) {
        $applicable = TRUE;
        // getEntity() follows this field's relationship, including a product
        // reached from a variation. Bundle-specific absent fields are skipped.
        if ($field instanceof EntityField) {
          $entity = $field->getEntity($result);
          $field_name = $field->definition['field_name'] ?? $field->field;
          if ($entity) {
            $cache->addCacheableDependency($entity);
            $applicable = $entity->hasField($field_name)
              && !$entity->get($field_name)->isEmpty();
          }
          else {
            $applicable = FALSE;
          }
        }

        $value = $applicable ? $this->getField($index, $field_id) : '';
        $visible = $this->hasVisibleValue((string) $value);
        $cells[] = ['data' => $visible ? $value : ''];
        $has_value = $has_value || $visible;
      }

      if ($has_value) {
        $rows[] = $cells;
      }
    }

    $build = [
      '#theme' => 'hs_views_table_rotate_table',
      '#rows' => $rows,
      '#attributes' => ['class' => ['views-table', 'hs-views-table-rotate']],
      '#attached' => ['library' => ['hs_views_table_rotate/table']],
    ];
    $cache->applyTo($build);
    return $build;
  }

  /**
   * Recognizes text (including zero) and media, but ignores empty HTML wrappers.
   */
  protected function hasVisibleValue(string $value): bool {
    if (preg_match('/<(?:img|svg|video|audio|iframe|canvas|object|embed|input)\b/i', $value)) {
      return TRUE;
    }
    $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', '', $text) !== '';
  }

}
