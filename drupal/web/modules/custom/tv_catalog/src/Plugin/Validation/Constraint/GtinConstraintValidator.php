<?php

namespace Drupal\tv_catalog\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

final class GtinConstraintValidator extends ConstraintValidator {
  public function validate($items, Constraint $constraint): void {
    foreach ($items as $delta => $item) {
      $value = $item->value;
      if ($value === NULL || $value === '') { continue; }
      $valid = (bool) preg_match('/^(?:[0-9]{8}|[0-9]{12,14})$/D', $value);
      if ($valid) {
        $sum = 0;
        for ($i = strlen($value) - 2, $weight = 3; $i >= 0; $i--, $weight = 4 - $weight) {
          $sum += (int) $value[$i] * $weight;
        }
        $valid = ((10 - $sum % 10) % 10) === (int) substr($value, -1);
      }
      if (!$valid) { $this->context->buildViolation($constraint->message)->atPath($delta . '.value')->addViolation(); }
    }
  }
}
