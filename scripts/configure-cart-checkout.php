<?php

\Drupal\tv_checkout\CartSetup::install();
require __DIR__ . '/configure-checkout.php';
echo "Compact cart items and native add-to-cart selectors configured.\n";
