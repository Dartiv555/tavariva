<?php

namespace Drupal\hs_units;

use Drupal\commerce_product\Entity\ProductVariationInterface;

final readonly class Rule {

  public function __construct(
    public string $unit,
    public int $min = 1,
    public int $step = 1,
    public int $max = 0,
    public int $pack = 1,
  ) {}

  public static function forVariation($v): ?self {
    if (!$v instanceof ProductVariationInterface) {
      return NULL;
    }
    $code = $v->hs_unit->value ?: 'pcs';
    $units = \Drupal::config('hs_units.settings')->get('units');
    return new self($units[$code] ?? $code, (int) $v->hs_min->value ?: 1,
      (int) $v->hs_step->value ?: 1, (int) $v->hs_max->value,
      (int) $v->hs_pack_size->value ?: 1);
  }

  public function valid($quantity): bool {
    return preg_match('/^\d+(?:\.0+)?$/D', (string) $quantity)
      && $quantity >= $this->min && (!$this->max || $quantity <= $this->max)
      && ((int) $quantity - $this->min) % $this->step === 0;
  }

  public function hint(): string {
    return "Minimum $this->min $this->unit, krok $this->step $this->unit"
      . ($this->max ? ", maksimum $this->max $this->unit" : '') . '.';
  }

  public static function check(array $items): array {
    $totals = $errors = [];
    foreach ($items as $item) {
      $v = $item->getPurchasedEntity();
      if ($r = self::forVariation($v)) {
        $q = $item->getQuantity();
        $id = $v->id();
        $totals[$id] = ($totals[$id] ?? 0) + (int) $q;
        if (!$r->valid($q) || ($r->max && $totals[$id] > $r->max)) {
          $errors[$id] = $v->getSku() . ' — ' . $r->hint();
        }
      }
    }
    return $errors;
  }

}
