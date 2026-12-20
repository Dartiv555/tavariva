. "$PSScriptRoot/common.ps1"
$ProgressPreference = 'SilentlyContinue'
New-Item -ItemType Directory -Force $LocalRoot, "$LocalRoot/downloads", "$LocalRoot/private", "$LocalRoot/tmp" | Out-Null
if (!(Test-Path $Php)) {
    $releases = Invoke-RestMethod https://windows.php.net/downloads/releases/releases.json
    $archive = $releases.'8.4'.'nts-vs17-x64'.zip
    $download = Join-Path $LocalRoot 'downloads/php.zip'
    Invoke-WebRequest ('https://windows.php.net/downloads/releases/' + $archive.path) -OutFile $download
    if ((Get-FileHash $download -Algorithm SHA256).Hash -ne $archive.sha256) { throw 'PHP checksum mismatch.' }
    Expand-Archive $download -DestinationPath (Split-Path $Php) -Force
}
$phpDir = (Split-Path $Php).Replace('\', '/')
$caFile = (Join-Path $LocalRoot 'cacert.pem').Replace('\', '/')
if (!(Test-Path $caFile)) { Invoke-WebRequest https://curl.se/ca/cacert.pem -OutFile $caFile }
@"
extension_dir="$phpDir/ext"
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_sqlite
extension=sqlite3
extension=soap
extension=zip
memory_limit=512M
zend_extension=opcache
opcache.enable=1
opcache.enable_cli=1
opcache.memory_consumption=192
opcache.max_accelerated_files=30000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
max_execution_time=120
date.timezone=Europe/Warsaw
display_errors=On
log_errors=On
error_log="$($LocalRoot.Replace('\', '/'))/php-errors.log"
curl.cainfo="$caFile"
openssl.cafile="$caFile"
"@ | Set-Content (Join-Path (Split-Path $Php) 'php.ini') -Encoding utf8
if (!(Test-Path $Composer)) {
    $installer = Join-Path $LocalRoot 'downloads/composer-setup.php'
    Invoke-WebRequest https://getcomposer.org/installer -OutFile $installer
    $response = Invoke-WebRequest https://composer.github.io/installer.sig
    $signature = if ($response.Content -is [byte[]]) { [Text.Encoding]::UTF8.GetString($response.Content).Trim() } else { $response.Content.Trim() }
    if ((Get-FileHash $installer -Algorithm SHA384).Hash -ne $signature) { throw 'Composer checksum mismatch.' }
    & $Php $installer "--install-dir=$LocalRoot" --filename=composer.phar
    if ($LASTEXITCODE -ne 0) { throw 'Composer installation failed.' }
}
& "$PSScriptRoot/composer.ps1" install --no-interaction --prefer-dist --no-progress
if (Test-Path (Join-Path $DrupalRoot 'web/robots.txt')) { Remove-Item -LiteralPath (Join-Path $DrupalRoot 'web/robots.txt') }
$settingsFile = Join-Path $DrupalRoot 'web/sites/default/settings.php'
$databaseFile = Join-Path $LocalRoot 'site.sqlite'
$freshInstall = !(Test-Path $databaseFile)
$credentialsFile = Join-Path $LocalRoot 'admin.json'
if (!(Test-Path "$LocalRoot/hash-salt.txt")) {
    [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)) | Set-Content "$LocalRoot/hash-salt.txt"
}
if (!(Test-Path $settingsFile)) {
    Copy-Item (Join-Path $DrupalRoot 'settings.local.template.php') $settingsFile
}
if (!(Test-Path $credentialsFile)) {
    @{ username = 'admin'; password = [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(18)); url = 'http://127.0.0.1:8080' } | ConvertTo-Json | Set-Content $credentialsFile
}
if (!(Test-Path $databaseFile)) {
    $credentials = Get-Content $credentialsFile -Raw | ConvertFrom-Json
    $installArgs = @('site:install', 'standard', '-y', '--site-name=Tavariva — testy lokalne', '--site-mail=sklep@tavariva.local', '--account-name=admin', '--account-mail=admin@tavariva.local', "--account-pass=$($credentials.password)")
    if (Test-Path (Join-Path $DrupalRoot 'config/sync/core.extension.yml')) { $installArgs += '--existing-config' }
    Invoke-LocalDrush @installArgs
} else {
    Invoke-LocalDrush status '--fields=bootstrap,db-status'
}
Invoke-LocalDrush en commerce_product commerce_cart commerce_checkout commerce_payment commerce_payment_example commerce_promotion commerce_tax commerce_log commerce_number_pattern language locale content_translation config_translation media media_library tv_auth tv_menu tv_admin_menu tv_catalog tv_site tv_support tv_checkout tv_catalog_facets -y
Invoke-LocalDrush en key paragraphs commerce_stock commerce_stock_local commerce_stock_field commerce_stock_ui commerce_stock_enforcement queue_ui hs_stock_csv hs_units hs_views_table_rotate webform webform_ui tv_inventory tv_content tv_supplier_import tv_service_forms tv_profitability tv_marketplace tv_allegro tv_erli tv_amazon -y
Invoke-LocalDrush theme:enable default_admin -y
Invoke-LocalDrush theme:enable tavariva_them tavariva_admin -y
Invoke-LocalDrush config:set system.theme default tavariva_them -y
Invoke-LocalDrush config:set system.theme admin tavariva_admin -y
$translationFile = Join-Path $LocalRoot 'drupal.pl.po'
if (!(Test-Path $translationFile)) {
    try {
        $coreVersion = (& $Php -r "require '$($DrupalRoot.Replace('\', '/'))/web/core/lib/Drupal.php'; echo Drupal::VERSION;")
        Invoke-WebRequest "https://ftp.drupal.org/files/translations/all/drupal/drupal-$coreVersion.pl.po" -OutFile $translationFile
    } catch { Write-Warning 'Polish core translation unavailable; bundled Tavariva translations will be used.' }
}
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'seed-local.php')
if ($freshInstall) { Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'seed-products.php') }
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-site.php')
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-services.php')
Invoke-LocalDrush en inline_form_errors -y
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-checkout.php')
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-product-structure.php')
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-storefront-header.php')
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-catalog-facets.php')
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'configure-commerce-tools.php')
Invoke-LocalDrush search-api:index tv_products
Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'index-catalog-facets.php')
Invoke-LocalDrush cache:rebuild
Write-Output 'Ready. Start with scripts/start-local.ps1. Admin credentials: .local/admin.json'

