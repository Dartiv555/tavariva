$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
$workspace = Split-Path $PSScriptRoot -Parent
$preview = Join-Path $workspace '.local/drupal12-lab'
$runtime = Join-Path $workspace '.local/php85'
$php85 = Join-Path $runtime 'php.exe'
$composerPhar = Join-Path $workspace '.local/composer.phar'
if (!(Test-Path $composerPhar)) { throw 'Set up the Drupal 11 workspace first.' }
New-Item -ItemType Directory -Force $preview, $runtime | Out-Null
if (!(Test-Path $php85)) {
    $releases = Invoke-RestMethod https://windows.php.net/downloads/releases/releases.json
    $archive = $releases.'8.5'.'nts-vs17-x64'.zip
    $download = Join-Path $workspace '.local/downloads/php85.zip'
    Invoke-WebRequest ('https://windows.php.net/downloads/releases/' + $archive.path) -OutFile $download
    if ((Get-FileHash $download -Algorithm SHA256).Hash -ne $archive.sha256) { throw 'PHP 8.5 checksum mismatch.' }
    Expand-Archive $download -DestinationPath $runtime -Force
}
$oldRuntime = (Join-Path $workspace '.local/php').Replace('\', '/')
$newRuntime = $runtime.Replace('\', '/')
(Get-Content (Join-Path $workspace '.local/php/php.ini') -Raw).Replace($oldRuntime, $newRuntime).Replace('php-errors.log', 'php85-errors.log').Replace('zend_extension=opcache', '; OPcache is built into PHP 8.5') | Set-Content (Join-Path $runtime 'php.ini')
$previousEnvironment = @{}
foreach ($key in @('TAVARIVA_DRUPAL_ROOT','TAVARIVA_PHP','TAVARIVA_TEST_URL')) { $previousEnvironment[$key] = [Environment]::GetEnvironmentVariable($key) }
try {
    $env:TAVARIVA_DRUPAL_ROOT = $preview
    $env:TAVARIVA_PHP = $php85
    $env:TAVARIVA_TEST_URL = 'http://127.0.0.1:8081'
    . "$PSScriptRoot/common.ps1"
    foreach ($filename in @('composer.json','composer.lock')) {
        $target = Join-Path $preview $filename
        Copy-Item (Join-Path $workspace "compatibility/drupal12/$filename") $target -Force
    }
    & "$PSScriptRoot/composer.ps1" install --no-interaction --no-progress --prefer-dist
    New-Item -ItemType Directory -Force "$preview/web/modules/custom", "$preview/web/themes/custom", "$preview/config/sync", "$preview/private", "$preview/tmp", "$preview/web/sites/default" | Out-Null
    foreach ($module in @('tv_auth','tv_menu','tv_admin_menu','tv_catalog','tv_site','tv_support','tv_checkout')) { Copy-Item -LiteralPath (Join-Path $workspace "drupal/web/modules/custom/$module") -Destination "$preview/web/modules/custom" -Recurse -Force }
    Get-ChildItem (Join-Path $workspace 'drupal/web/themes/custom') -Directory | ForEach-Object { Copy-Item -LiteralPath $_.FullName -Destination "$preview/web/themes/custom" -Recurse -Force }
    Copy-Item (Join-Path $workspace 'compatibility/drupal12/settings.php') "$preview/web/sites/default/settings.php" -Force
    # The dynamic route supplies environment-specific indexing rules.
    if (Test-Path "$preview/web/robots.txt") { Remove-Item -LiteralPath "$preview/web/robots.txt" }
    if (!(Test-Path "$preview/hash-salt.txt")) { [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)) | Set-Content "$preview/hash-salt.txt" }
    if (!(Test-Path "$preview/site.sqlite")) {
        & $php85 (Join-Path $PSScriptRoot 'clone-preview-database.php')
        if ($LASTEXITCODE -ne 0) { throw 'Preview database copy failed.' }
        Copy-Item (Join-Path $workspace 'drupal/config/sync/*') "$preview/config/sync" -Force
        Copy-Item (Join-Path $workspace 'drupal/web/sites/default/files') "$preview/web/sites/default" -Recurse
        Copy-Item "$preview/site.sqlite" "$preview/before-upgrade.sqlite"
    }
    Invoke-LocalDrush updatedb -y
    Invoke-LocalDrush php:eval '\Drupal::service("theme_installer")->install(["default_admin"]);'
    Invoke-LocalDrush en tv_site tv_support tv_checkout -y
    Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-site.php')
    Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-services.php')
    Invoke-LocalDrush en inline_form_errors -y
    Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-checkout.php')
    Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-product-structure.php')
    Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-storefront-header.php')
    Invoke-LocalDrush cache:rebuild
    Invoke-LocalDrush search-api:index tv_products
    Write-Output 'Preview prepared. Run scripts/drupal12-preview.ps1 Start, then scripts/drupal12-preview.ps1 Test.'
} finally {
    foreach ($entry in $previousEnvironment.GetEnumerator()) { [Environment]::SetEnvironmentVariable($entry.Key, $entry.Value) }
}
