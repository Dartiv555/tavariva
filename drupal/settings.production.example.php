<?php

/**
 * Fragment to include from production settings.php AFTER configuring database,
 * hash salt, private files and environment-specific mail/payment providers.
 * Never include the local SQLite/test-mail settings on production.
 */
$settings['trusted_host_patterns'] = ['^tavariva\.pl$'];
$settings['tv_site.indexable'] = TRUE;
$config['tv_site.settings']['primary_origin'] = 'https://tavariva.pl';
$config['system.performance']['cache']['page']['max_age'] = 3600;
$config['system.performance']['css']['preprocess'] = TRUE;
$config['system.performance']['js']['preprocess'] = TRUE;
$config['automated_cron.settings']['interval'] = 0;
// Set reverse_proxy / reverse_proxy_addresses only to actual trusted proxies.
// Configure HTTPS and redirect www/http to https://tavariva.pl at the web server.
