<?php

namespace Drupal\tv_catalog\Plugin\Validation\Constraint;

use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

#[Constraint(id: 'TvGtin', label: new TranslatableMarkup('Poprawny EAN / GTIN'), type: 'string')]
final class GtinConstraint extends SymfonyConstraint {
  public string $message = 'Kod EAN / GTIN musi mieć 8, 12, 13 lub 14 cyfr oraz poprawną cyfrę kontrolną.';
}
