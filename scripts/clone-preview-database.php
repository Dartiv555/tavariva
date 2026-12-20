<?php

/** Copy the local database once, then discard only the copy's code caches. */
$workspace = str_replace('\\', '/', dirname(__DIR__));
$sourcePath = $workspace . '/.local/site.sqlite';
$destinationPath = $workspace . '/.local/drupal12-lab/site.sqlite';
if (!is_file($sourcePath) || file_exists($destinationPath)) {
  throw new RuntimeException('Source database missing or preview database already exists. Nothing overwritten.');
}
$source = new SQLite3($sourcePath, SQLITE3_OPEN_READONLY);
$extensions = unserialize($source->querySingle("SELECT data FROM config WHERE name = 'core.extension'"), ['allowed_classes' => FALSE]);
if (isset($extensions['module']['facets'])) {
  throw new RuntimeException('Fresh Drupal 12 preview cannot clone a database with Facets 3 enabled: the official Facets release supports Drupal 10/11. Use the existing isolated preview until a compatible release is available. Nothing copied.');
}
$copy = new SQLite3($destinationPath);
if (!$source->backup($copy)) { throw new RuntimeException('SQLite backup failed.'); }
$tables = $copy->query("SELECT name FROM sqlite_master WHERE type = 'table'");
while ($table = $tables->fetchArray(SQLITE3_ASSOC)) {
  if (preg_match('/^cache_[a-z0-9_]+$/D', $table['name'])) {
    $copy->exec('DELETE FROM "' . $table['name'] . '"');
  }
}
echo "Copied local database to isolated Drupal 12 preview.\n";
