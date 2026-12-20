<?php
namespace Drupal\tv_supplier_import;
use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_price\Price;
use Drupal\taxonomy\Entity\Term;
use Drupal\tv_inventory\Stock;

final class RecordImporter {
  public static ?string $savingTitle = NULL;
  private static function text(mixed $value, int $max = 1048576): ?string {
    if ($value === NULL || $value === '') return NULL;
    if (!is_scalar($value)) throw new ImportException('Mapowane pole nie jest pojedynczą wartością.');
    $value = trim((string) $value);
    if (mb_strlen($value) > $max) throw new ImportException('Wartość pola przekracza dozwoloną długość.');
    return $value === '' ? NULL : $value;
  }
  private static function number(?string $value, bool $price = FALSE): ?string {
    if ($value === NULL) return NULL;
    $value = preg_replace('/[\s\x{00a0}]/u', '', $value);
    if (str_contains($value, ',') && str_contains($value, '.')) $value = str_replace('.', '', $value);
    $value = str_replace(',', '.', $value);
    if (!preg_match('/^-?\d{1,10}(?:\.\d{1,6})?$/D', $value)) throw new ImportException('Nieprawidłowa liczba lub cena.');
    if ($price && (float) $value <= 0) throw new ImportException('Cena sprzedaży musi być większa od zera.');
    return $value;
  }
  public static function import(array $row, array $job): string {
    $s = $job['options']; $sourceId = $job['source_id'];
    $data = [];
    foreach ($s['mapping'] as $name => $path) $data[$name] = self::text(Normalizer::value($row, $path), in_array($name, ['description']) ? 1048576 : 2048);
    $sku = self::text($data['sku'] ?? NULL, 128);
    if ($sku === NULL || preg_match('/[\x00-\x1f\x7f]/u', $sku)) throw new ImportException('Brak prawidłowego SKU dostawcy.');
    $key = hash('sha256', $sku);
    $data['product_id'] = self::text($data['product_id'] ?? $sku, 128);
    $data['title'] = self::text(isset($data['title']) ? strip_tags($data['title']) : NULL, 255);
    $data['price'] = self::number($data['price'] ?? NULL, TRUE);
    $data['purchase_price'] = self::number($data['purchase_price'] ?? NULL);
    $data['purchase_currency'] = strtoupper(self::text($data['purchase_currency'] ?? NULL, 3) ?? '');
    if ($data['purchase_currency'] !== '' && !preg_match('/^[A-Z]{3}$/D', $data['purchase_currency'])) throw new ImportException('Nieprawidłowa waluta zakupu.');
    $data['purchase_basis'] = $s['purchase_basis'] ?? '';
    $quantity = self::number($data['stock'] ?? NULL);
    $data['stock'] = $quantity === NULL ? NULL : max(0, (int) floor((float) $quantity));
    $data['currency'] = strtoupper($data['currency'] ?? $s['currency']);
    $currency = \Drupal\commerce_price\Entity\Currency::load($data['currency']);
    if (!$currency || !$currency->status()) throw new ImportException('Waluta źródła nie jest aktywna w sklepie.');
    foreach (['ean' => 14, 'mpn' => 128, 'brand' => 128, 'category' => 1000] as $field => $max) $data[$field] = self::text($data[$field] ?? NULL, $max);
    $data['delivery_days'] = self::number($data['delivery_days'] ?? NULL);
    if ($data['delivery_days'] !== NULL && ((float) $data['delivery_days'] < 0 || (float) $data['delivery_days'] > 365)) throw new ImportException('Czas wysyłki poza zakresem 0–365 dni.');
    if (!empty($data['image_url'])) Transport::validateUrl($data['image_url']);
    $facts = [];
    foreach ($s['technical'] as $rule) {
      $value = self::text(Normalizer::value($row, $rule['path']), 512);
      if ($value !== NULL) $facts[] = ['label' => $rule['label'], 'value' => $value, 'unit' => $rule['unit']];
    }
    $data['technical'] = $facts;
    $checksum = hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $db = \Drupal::database();
    $map = $db->select('tv_supplier_item', 'i')->fields('i')->condition('source_id', $sourceId)->condition('external_key', $key)->execute()->fetchAssoc();
    $variant = $map ? ProductVariation::load($map['variation_id']) : NULL;
    if ($variant && $map['checksum'] === $checksum) {
      $db->update('tv_supplier_item')->fields(['last_seen' => time()])->condition('source_id', $sourceId)->condition('external_key', $key)->execute();
      self::media($variant, $data, $map, $job, $checksum);
      return 'unchanged_count';
    }
    $isNew = !$variant;
    $productKey = hash('sha256', $data['product_id']);
    if ($variant && $map['product_key'] !== $productKey) throw new ImportException('Zmiana przypisania istniejącego wariantu do innego produktu wymaga ręcznej weryfikacji.');
    $product = $variant?->getProduct();
    if (!$product) {
      $group = $db->select('tv_supplier_item', 'i')->fields('i', ['product_id'])->condition('source_id', $sourceId)->condition('product_key', $productKey)->range(0, 1)->execute()->fetchField();
      $product = $group ? Product::load($group) : NULL;
    }
    $newProduct = !$product;
    if (!$product) {
      if (!$data['title'] || !$data['price']) throw new ImportException('Nowy produkt wymaga nazwy i ceny sprzedaży.');
      $product = Product::create(['type' => 'default', 'title' => $data['title'], 'stores' => [$s['store_id']], 'status' => (bool) $s['publish_new'], 'uid' => 1, 'langcode' => 'pl']);
    }
    if ($newProduct || $s['overwrite_content']) {
      if ($data['title']) $product->setTitle($data['title']);
      if (!empty($data['description'])) $product->set('body', ['value' => $data['description'], 'format' => 'basic_html']);
      if ($data['brand']) $product->set('field_brand', self::term('tv_brands', $data['brand']));
      if ($data['category']) $product->set('field_categories', self::category($data['category']));
      elseif ($sourceId === 'hydrostrefa' && ($newProduct || $product->get('field_categories')->isEmpty()) && ($kind = HydrostrefaContent::classify($data['title'] ?: $product->label()))) {
        $product->set('field_categories', array_reverse(self::category(implode(' > ', HydrostrefaContent::path($kind)))));
      }
      elseif ($s['category_id'] && ($sourceId !== 'hydrostrefa' || $product->get('field_categories')->isEmpty())) $product->set('field_categories', $s['category_id']);
    }
    if ($newProduct) {
      $source = \Drupal\tv_supplier_import\Entity\Source::load($sourceId);
      $product->set('field_supplier', mb_substr($source?->label() ?? $sourceId, 0, 255));
      $product->save();
    }
    if (!$variant) {
      if (!$data['price']) throw new ImportException('Nowy wariant wymaga ceny sprzedaży.');
      $variant = ProductVariation::create(['type' => 'default', 'product_id' => $product->id(), 'sku' => $sourceId . '-' . $sku, 'title' => $data['title'] ?: $sku, 'status' => TRUE, 'langcode' => 'pl']);
    }
    if ($data['price'] !== NULL) $variant->setPrice(new Price($data['price'], $data['currency']));
    $variant->set('field_supplier_sku', $sku);
    foreach (['ean' => 'field_ean', 'mpn' => 'field_mpn'] as $name => $field) if ($data[$name] !== NULL) $variant->set($field, $data[$name]);
    if ($data['delivery_days'] !== NULL) $variant->set('field_delivery_days', (int) $data['delivery_days']);
    if ($facts) $variant->set('field_variant_facts', $facts);
    // The CLI queue runs without a browser session. Reference validation must
    // permit the private draft parent just created by this trusted importer.
    $switcher = \Drupal::service('account_switcher');
    $switcher->switchTo(\Drupal\user\Entity\User::load(1));
    try { $violations = $variant->validate(); } finally { $switcher->switchBack(); }
    if (count($violations)) throw new ImportException('Nieprawidłowe dane wariantu: ' . mb_substr((string) $violations[0]->getMessage(), 0, 350));
    self::$savingTitle = mb_substr($product->label() . ' — ' . $sku, 0, 255);
    try { $variant->save(); } finally { self::$savingTitle = NULL; }
    if ($isNew) $product->addVariation($variant);
    if ($newProduct || $isNew || $s['overwrite_content']) $product->save();
    // An unchanged upstream quantity must not replenish units sold locally.
    if ($data['stock'] !== NULL && ($isNew || $map['remote_stock'] === NULL || (int) $map['remote_stock'] !== $data['stock'])) Stock::setLevel($variant, $data['stock'], 'Import dostawcy ' . $sourceId . ', zadanie ' . $job['id']);
    elseif ($isNew) Stock::setLevel($variant, 0, 'Nowy wariant bez deklarowanego stanu');
    $db->merge('tv_supplier_item')->keys(['source_id' => $sourceId, 'external_key' => $key])->fields(['external_id' => $sku, 'product_key' => $productKey, 'variation_id' => $variant->id(), 'product_id' => $product->id(), 'checksum' => $checksum, 'remote_stock' => $data['stock'] ?? ($map['remote_stock'] ?? NULL), 'purchase_price' => $data['purchase_price'] ?? ($map['purchase_price'] ?? ''), 'purchase_currency' => $data['purchase_currency'] ?: ($map['purchase_currency'] ?? ''), 'purchase_basis' => $data['purchase_basis'] ?: ($map['purchase_basis'] ?? ''), 'image_hash' => $map['image_hash'] ?? '', 'last_seen' => time()])->execute();
    self::media($variant, $data, $map ?: [], $job, $checksum);
    return $isNew ? 'created_count' : 'updated_count';
  }
  private static function media($variant, array $data, array $map, array $job, string $checksum): void {
    if (!$job['options']['download_images'] || empty($data['image_url'])) return;
    if (!$variant->get('field_variant_image')->isEmpty() && (!$job['options']['overwrite_content'] || ($map['image_hash'] ?? '') === hash('sha256', $data['image_url']))) return;
    \Drupal::queue('tv_supplier_media')->createItem(['variant_id' => (int) $variant->id(), 'source_id' => $job['source_id'], 'url' => $data['image_url'], 'checksum' => $checksum, 'job_id' => (int) $job['id'], 'overwrite' => $job['options']['overwrite_content'], 'attempt' => 0]);
  }
  private static function term(string $vocabulary, string $name, int $parent = 0): int {
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    $ids = $storage->getQuery()->accessCheck(FALSE)->condition('vid', $vocabulary)->condition('name', $name)->condition('parent', $parent)->range(0, 1)->execute();
    if ($ids) return (int) reset($ids);
    $term = Term::create(['vid' => $vocabulary, 'name' => $name, 'parent' => $parent, 'langcode' => 'pl']); $term->save();
    return (int) $term->id();
  }
  private static function category(string $path): array {
    $parts = array_filter(array_map('trim', explode('>', $path)));
    if (count($parts) > 10) throw new ImportException('Kategoria ma więcej niż 10 poziomów.');
    $ids = []; $parent = 0;
    foreach ($parts as $name) { if (mb_strlen($name) > 128) throw new ImportException('Nazwa kategorii jest zbyt długa.'); $parent = self::term('tv_categories', $name, $parent); $ids[] = ['target_id' => $parent]; }
    return $ids;
  }
}

