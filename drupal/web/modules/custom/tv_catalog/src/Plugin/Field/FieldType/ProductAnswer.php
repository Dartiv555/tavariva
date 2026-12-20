<?php
namespace Drupal\tv_catalog\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

#[FieldType(id: 'tv_product_answer', label: new TranslatableMarkup('Pytanie klienta i odpowiedź'), default_widget: 'tv_product_answer', default_formatter: 'tv_product_answer')]
final class ProductAnswer extends FieldItemBase {
  public static function mainPropertyName(): string { return 'answer'; }
  public static function propertyDefinitions(FieldStorageDefinitionInterface $definition): array {
    return ['question' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Pytanie'))->setRequired(TRUE)->addConstraint('NotBlank', ['normalizer' => 'trim'])->addConstraint('Length', ['max' => 255]), 'answer' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Odpowiedź'))->setRequired(TRUE)->addConstraint('NotBlank', ['normalizer' => 'trim'])->addConstraint('Length', ['max' => 6000])];
  }
  public static function schema(FieldStorageDefinitionInterface $definition): array { return ['columns' => ['question' => ['type' => 'varchar', 'length' => 255], 'answer' => ['type' => 'text', 'size' => 'big']]]; }
  public function isEmpty(): bool { return trim((string) $this->get('question')->getValue()) === '' && trim((string) $this->get('answer')->getValue()) === ''; }
}
