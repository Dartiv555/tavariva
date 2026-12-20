<?php
namespace Drupal\tv_catalog_facets\Plugin\search_api\backend;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\search_api\Attribute\SearchApiBackend;
use Drupal\search_api\Entity\Index;
use Drupal\search_api\Query\ConditionGroupInterface;
use Drupal\search_api\Query\QueryInterface;
use Drupal\search_api\SearchApiException;
use Drupal\search_api_db\Plugin\search_api\backend\Database;

/** Native DB backend with SQL subqueries preserving per-variant correlation. */
#[SearchApiBackend(id: 'tv_variant_database', label: new TranslatableMarkup('Tavariva — baza Search API z wariantami'), description: new TranslatableMarkup('One product result; all selected technical values must match one published variant.'))]
final class VariantDatabase extends Database {
  private function variantQuery(QueryInterface $source): QueryInterface {
    $index = Index::load('tv_variant_filters');
    if (!$index) { throw new SearchApiException('Variant index is missing.'); }
    $query = $index->query();
    $query->keys($source->getKeys());
    $query->setLanguages($source->getLanguages());
    $query->setFulltextFields($source->getFulltextFields());
    $query->addConditionGroup($this->copyGroup($source->getConditionGroup(), $query));
    return $query;
  }
  private function copyGroup(ConditionGroupInterface $source, QueryInterface $query): ConditionGroupInterface {
    $group = $query->createConditionGroup($source->getConjunction(), $source->getTags());
    foreach ($source->getConditions() as $condition) {
      if ($condition instanceof ConditionGroupInterface) { $group->addConditionGroup($this->copyGroup($condition, $query)); }
      else {
        $field = $condition->getField(); $value = $condition->getValue();
        if ($field === 'search_api_datasource') { $value = is_array($value) ? array_fill(0, count($value), 'entity:commerce_product_variation') : 'entity:commerce_product_variation'; }
        if ($field === 'search_api_id') $field = 'parent_key';
        $group->addCondition($field, $value, $condition->getOperator());
      }
    }
    return $group;
  }
  private function column(array $field, $query): string {
    if (isset($field['table'])) { return $this->getTableAlias($field, $query) . '.value'; }
    return 't.' . $field['column'];
  }
  private function variantSql(QueryInterface $source): array {
    $query = $this->variantQuery($source);
    $fields = $this->getFieldInfo($query->getIndex());
    $fields['search_api_id'] = ['column' => 'item_id'];
    return [parent::createDbQuery($query, $fields), $fields];
  }
  protected function createDbQuery(QueryInterface $query, array $fields) {
    $sql = parent::createDbQuery($query, $fields);
    if ($query->getIndex()->id() !== 'tv_faceted_products') return $sql;
    [$variants, $variantFields] = $this->variantSql($query);
    $matches = $this->database->select($variants, 't');
    $parent = $this->column($variantFields['parent_key'], $matches);
    [$alias, $column] = explode('.', $parent, 2);
    $matches->addField($alias, $column, 'parent_key');
    $sql->condition('t.item_id', $matches, 'IN');
    return $sql;
  }
  protected function getFacets(QueryInterface $query, $db_query, $result_count = NULL) {
    if ($query->getIndex()->id() !== 'tv_faceted_products') return parent::getFacets($query, $db_query, $result_count);
    $result = [];
    foreach ($query->getOption('search_api_facets') as $key => $facet) {
      $source = clone $query;
      if (($facet['operator'] ?? 'and') === 'or') $this->removeTagFromConditionGroup($source->getConditionGroup(), 'facet:' . $facet['field']);
      [$variants, $fields] = $this->variantSql($source);
      if (!isset($fields[$facet['field']])) continue;
      $select = $this->database->select($variants, 't');
      $parent = $this->column($fields['parent_key'], $select);
      $value = $this->column($fields[$facet['field']], $select);
      // Respect the full product result set as well as the correlated variant.
      $products = $this->createDbQuery($source, $this->getFieldInfo($query->getIndex()) + ['search_api_id' => ['column' => 'item_id']]);
      $products = $this->database->select($products, 't')->fields('t', ['item_id']);
      $select->condition($parent, $products, 'IN')->isNotNull($value);
      [$alias, $column] = explode('.', $value, 2);
      $select->addField($alias, $column, 'value');
      $select->addExpression('COUNT(DISTINCT ' . $parent . ')', 'num');
      $select->groupBy($value)->orderBy('num', 'DESC')->orderBy('value');
      if (($facet['min_count'] ?? 1) > 1) $select->having('COUNT(DISTINCT ' . $parent . ') >= :tv_min', [':tv_min' => $facet['min_count']]);
      if (!empty($facet['limit'])) $select->range(0, (int) $facet['limit']);
      $terms = [];
      foreach ($select->execute() as $row) $terms[] = ['count' => (int) $row->num, 'filter' => '"' . $row->value . '"'];
      $result[$key] = $terms;
    }
    return $result;
  }
  public function search(QueryInterface $query) {
    parent::search($query);
    if ($query->getIndex()->id() !== 'tv_faceted_products' || !$items = $query->getResults()->getResultItems()) return;
    [$variants, $fields] = $this->variantSql($query);
    $select = $this->database->select($variants, 't');
    $parent = $this->column($fields['parent_key'], $select);
    $id = $this->column($fields['variation_id'], $select);
    $select->condition($parent, array_keys($items), 'IN');
    [$alias, $column] = explode('.', $parent, 2);
    $select->addField($alias, $column, 'parent_key');
    $select->addExpression('MIN(' . $id . ')', 'variant_id');
    $select->groupBy($parent);
    $matches = [];
    foreach ($select->execute() as $row) $matches[$row->parent_key] = (int) $row->variant_id;
    foreach ($items as $itemId => $item) { if (isset($matches[$itemId])) $item->setExtraData('tv_matching_variation', $matches[$itemId]); }
    $query->getResults()->setExtraData('tv_variant_matches', $matches);
  }
}
