<?php

namespace Drupal\tv_content;

use Drupal\Component\Serialization\Yaml;
use Drupal\editor\Entity\Editor;
use Drupal\filter\Entity\FilterFormat;

/** Restore the standard format referenced by native information pages. */
final class TextFormatSetup {
  public static function install(): void {
    $directory = DRUPAL_ROOT . '/core/recipes/basic_html_format_editor/config/';
    if (!FilterFormat::load('basic_html')) {
      $format = Yaml::decode(file_get_contents($directory . 'filter.format.basic_html.yml'));
      $format['name'] = 'Podstawowy HTML';
      $format['langcode'] = 'pl';
      FilterFormat::create($format)->save();
    }
    if (!Editor::load('basic_html')) {
      $editor = Yaml::decode(file_get_contents($directory . 'editor.editor.basic_html.yml'));
      Editor::create($editor)->save();
    }
  }
}
