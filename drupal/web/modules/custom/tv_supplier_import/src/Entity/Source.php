<?php
namespace Drupal\tv_supplier_import\Entity;
use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\StringTranslation\TranslatableMarkup;

#[ConfigEntityType(id: 'tv_supplier_source', label: new TranslatableMarkup('Źródło dostawcy'), config_prefix: 'source', admin_permission: 'administer supplier imports', entity_keys: ['id' => 'id', 'label' => 'label'], config_export: ['id', 'label', 'settings'])]
final class Source extends ConfigEntityBase {
  protected $id;
  protected $label;
  public array $settings = [];
  public function options(): array { return $this->settings + self::defaults(); }
  public static function defaults(): array {
    return ['url' => '', 'format' => 'csv', 'auth' => 'bearer', 'key_id' => '', 'auth_name' => 'X-API-Key', 'enabled' => FALSE, 'interval' => 0, 'delimiter' => ';', 'encoding' => 'UTF-8', 'xml_item' => 'product', 'json_pointer' => '', 'pagination' => FALSE, 'page_parameter' => 'page', 'size_parameter' => 'limit', 'page_size' => 500, 'max_pages' => 10000, 'max_mb' => 2048, 'batch_size' => 50, 'currency' => 'PLN', 'purchase_basis' => '', 'publish_new' => FALSE, 'overwrite_content' => FALSE, 'download_images' => FALSE, 'store_id' => 1, 'category_id' => 0, 'mapping' => ['sku' => 'sku', 'title' => 'title', 'price' => 'price', 'stock' => 'stock'], 'technical' => []];
  }
  public function calculateDependencies() {
    parent::calculateDependencies();
    if (($id = $this->options()['key_id']) && ($key = \Drupal\key\Entity\Key::load($id))) $this->addDependency('config', $key->getConfigDependencyName());
    return $this;
  }
}

