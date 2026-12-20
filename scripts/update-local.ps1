. "$PSScriptRoot/common.ps1"
& "$PSScriptRoot/composer.ps1" install --no-interaction --prefer-dist
Invoke-LocalDrush updatedb -y
Invoke-LocalDrush config:import -y
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-commerce-tools.php')
Invoke-LocalDrush search-api:index tv_products
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'index-catalog-facets.php')
Invoke-LocalDrush cache:rebuild
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'check-extensions.php')
