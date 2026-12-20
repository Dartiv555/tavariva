<?php

/** Include from the environment settings; keep actual keys outside Git. */
$settings['tv_przelewy24']['tavariva_przelewy24'] = [
  'api_key' => getenv('TAVARIVA_P24_API_KEY') ?: '',
  'crc' => getenv('TAVARIVA_P24_CRC') ?: '',
];
$settings['tv_gus_api_key'] = getenv('TAVARIVA_GUS_API_KEY') ?: '';
// Set merchant/POS IDs and sandbox/live mode in the payment gateway UI.
// InPost and DPD API credentials are not consumed by flat-rate shipping methods.
