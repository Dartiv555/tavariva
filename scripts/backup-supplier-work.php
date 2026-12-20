<?php
$root = dirname(__DIR__);
$target = $root . '/.local/supplier-backup-' . date('Ymd-His');
if (!mkdir($target, 0700, TRUE)) throw new RuntimeException('Backup directory unavailable.');
$source = new SQLite3($root . '/.local/site.sqlite', SQLITE3_OPEN_READONLY);
$copy = new SQLite3($target . '/site.sqlite');
if (!$source->backup($copy)) throw new RuntimeException('Backup failed.');
foreach (['composer.json', 'composer.lock'] as $name) copy($root . '/drupal/' . $name, $target . '/' . $name);
echo "Database backup ready: $target\n";
