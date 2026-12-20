<?php

/** Fail a maintenance / deployment check when active extensions are retired. */
$problems = [];
$checked = 0;
foreach (['module', 'theme'] as $type) {
  $enabled = \Drupal::config('core.extension')->get($type) ?? [];
  $extensions = \Drupal::service('extension.list.' . $type)->getList();
  foreach (array_keys($enabled) as $id) {
    $checked++;
    if (!isset($extensions[$id])) {
      $problems[] = "$type $id: missing files";
      continue;
    }
    $lifecycle = $extensions[$id]->info['lifecycle'] ?? 'stable';
    if (in_array($lifecycle, ['deprecated', 'obsolete'], TRUE)) {
      $problems[] = "$type $id: $lifecycle";
    }
  }
}
if ($problems) {
  throw new RuntimeException(implode(PHP_EOL, $problems));
}
echo "PASS: $checked active modules/themes; none deprecated or obsolete.\n";
