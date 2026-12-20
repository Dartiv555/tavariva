<?php
namespace Drupal\tv_catalog;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\comment\Entity\CommentType;

final class ProductStructureSetup {
  public static function install(): void {
    $fields = [
      'field_product_purpose' => ['string_long', 'Dla kogo i do czego', 'Krótko wskaż użytkownika, zastosowanie i problem, który rozwiązuje ten model. Bez niepotwierdzonych obietnic.'],
      'field_product_limits' => ['string_long', 'Zgodność i ograniczenia', 'Wymień potwierdzoną kompatybilność i ważne ograniczenia; brak danych nie oznacza braku cechy.'],
      'field_product_contents' => ['string_long', 'Co jest w zestawie', 'Podaj rzeczywiste elementy zestawu.'],
      'field_product_facts' => ['tv_product_fact', 'Parametry — nazwa, wartość, jednostka', 'Jedno źródło parametrów dla tabeli i danych strukturalnych. Starsza tabela pozostaje zachowana jako fallback; po uzupełnieniu tego pola wyświetlane są jego wartości.'],
      'field_product_questions' => ['tv_product_answer', 'Pytania klientów i odpowiedzi', 'Pytania dotyczące tego konkretnego produktu, z wyszukiwarki sklepu, korespondencji lub Search Console. Odpowiedzi są widoczne od razu, także bez JavaScript.'],
    ];
    $repository = \Drupal::service('entity_display.repository');
    foreach ($fields as $name => [$type, $label, $description]) {
      $storage = FieldStorageConfig::loadByName('commerce_product', $name);
      if (!$storage) { $storage = FieldStorageConfig::create(['entity_type' => 'commerce_product', 'field_name' => $name, 'type' => $type, 'cardinality' => str_starts_with($type, 'tv_') ? -1 : 1]); $storage->save(); }
      if (!FieldConfig::loadByName('commerce_product', 'default', $name)) { FieldConfig::create(['field_storage' => $storage, 'bundle' => 'default', 'label' => $label, 'description' => $description, 'translatable' => TRUE])->save(); }
      $widget = str_starts_with($type, 'tv_') ? $type : 'string_textarea';
      $repository->getFormDisplay('commerce_product', 'default', 'default')->setComponent($name, ['type' => $widget, 'weight' => 35 + array_search($name, array_keys($fields))])->save();
      $repository->getViewDisplay('commerce_product', 'default', 'default')->setComponent($name, ['type' => str_starts_with($type, 'tv_') ? $type : 'basic_string', 'label' => 'hidden'])->save();
    }
    FieldConfig::loadByName('commerce_product', 'default', 'field_short_description')->setDescription('Pierwsze 1–3 zdania: co to za produkt, dla kogo i 2–3 potwierdzone cechy z jednostkami. Unikaj ogólnych sloganów.')->save();
    if (!CommentType::load('tv_product_review')) { CommentType::create(['id' => 'tv_product_review', 'label' => 'Opinia o produkcie', 'target_entity_type_id' => 'commerce_product'])->save(); }
    \Drupal::service('comment.manager')->addBodyField('tv_product_review');
    $storage = FieldStorageConfig::loadByName('commerce_product', 'field_product_reviews');
    if (!$storage) { $storage = FieldStorageConfig::create(['entity_type' => 'commerce_product', 'field_name' => 'field_product_reviews', 'type' => 'comment', 'settings' => ['comment_type' => 'tv_product_review']]); $storage->save(); }
    if (!FieldConfig::loadByName('commerce_product', 'default', 'field_product_reviews')) {
      FieldConfig::create(['field_storage' => $storage, 'bundle' => 'default', 'label' => 'Opinie klientów', 'settings' => ['default_mode' => 0, 'per_page' => 10, 'anonymous' => 0, 'form_location' => FALSE, 'preview' => 0], 'default_value' => [['status' => 1]]])->save();
    }
    $repository->getViewDisplay('commerce_product', 'default', 'default')->setComponent('field_product_reviews', ['type' => 'comment_default', 'label' => 'hidden'])->save();
    // Keep existing role permissions. The field is closed to new submissions.
  }
}
