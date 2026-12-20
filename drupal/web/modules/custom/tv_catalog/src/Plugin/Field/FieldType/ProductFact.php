<?php
namespace Drupal\tv_catalog\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

#[FieldType(id: 'tv_product_fact', label: new TranslatableMarkup('Parametr produktu z jednostką'), default_widget: 'tv_product_fact', default_formatter: 'tv_product_fact')]
final class ProductFact extends FieldItemBase {
  public static function propertyDefinitions(FieldStorageDefinitionInterface $definition): array {
    return ['label' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Parametr'))->setRequired(TRUE)->addConstraint('NotBlank', ['normalizer' => 'trim'])->addConstraint('Length', ['max' => 128]), 'value' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Wartość'))->setRequired(TRUE)->addConstraint('NotBlank', ['normalizer' => 'trim'])->addConstraint('Length', ['max' => 255]), 'unit' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Jednostka'))->addConstraint('Length', ['max' => 32])];
  }
  public static function schema(FieldStorageDefinitionInterface $definition): array {
    return ['columns' => ['label' => ['type' => 'varchar', 'length' => 128], 'value' => ['type' => 'varchar', 'length' => 255], 'unit' => ['type' => 'varchar', 'length' => 32]]];
  }
  public function isEmpty(): bool { return trim((string) $this->get('label')->getValue()) === '' && trim((string) $this->get('value')->getValue()) === ''; }
}
