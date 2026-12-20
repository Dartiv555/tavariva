<?php

/** Local development settings. Copied to web/sites/default/settings.php. */
$project_root = dirname(__DIR__, 4);
$local_root = $project_root . '/.local';
$databases['default']['default'] = [
  'driver' => 'sqlite',
  'database' => $local_root . '/site.sqlite',
  'prefix' => '',
  'namespace' => 'Drupal\\sqlite\\Driver\\Database\\sqlite',
  'autoload' => 'core/modules/sqlite/src/Driver/Database/sqlite/',
];
$settings['hash_salt'] = trim(file_get_contents($local_root . '/hash-salt.txt'));
$settings['config_sync_directory'] = $project_root . '/drupal/config/sync';
$settings['file_private_path'] = $local_root . '/private';
$settings['file_temp_path'] = $local_root . '/tmp';
$settings['trusted_host_patterns'] = ['^127\\.0\\.0\\.1$', '^localhost$'];
$settings['update_free_access'] = FALSE;
$settings['rebuild_access'] = FALSE;
$settings['skip_permissions_hardening'] = TRUE;
$runtime_file = $local_root . '/runtime-mode.txt';
$development = is_file($runtime_file) && trim(file_get_contents($runtime_file)) === 'development';
$settings['tv_site.indexable'] = FALSE;
if ($development) {
  $settings['container_yamls'][] = $project_root . '/drupal/services.local.yml';
  foreach (['render', 'page', 'dynamic_page_cache'] as $bin) { $settings['cache']['bins'][$bin] = 'cache.backend.null'; }
  $config['system.performance']['css']['preprocess'] = FALSE;
  $config['system.performance']['js']['preprocess'] = FALSE;
}

// Test emails stay in the local database; no messages leave this installation.
$config['system.mail']['interface']['default'] = 'test_mail_collector';
$config['automated_cron.settings']['interval'] = 0;
