$ErrorActionPreference = 'Stop'
$releaseRoot = Split-Path $PSScriptRoot -Parent
$releaseOut = Join-Path $releaseRoot 'releases'
$releaseStage = Join-Path $releaseRoot ('.local/release-commerce-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Force $releaseOut, "$releaseStage/drupal/web/modules/custom", "$releaseStage/drupal/web/themes/custom", "$releaseStage/drupal/config/sync", "$releaseStage/scripts" | Out-Null
Get-ChildItem "$releaseRoot/drupal/web/modules/custom" -Directory | ForEach-Object { Copy-Item -LiteralPath $_.FullName -Destination "$releaseStage/drupal/web/modules/custom" -Recurse }
Get-ChildItem "$releaseRoot/drupal/web/themes/custom" -Directory | ForEach-Object { Copy-Item -LiteralPath $_.FullName -Destination "$releaseStage/drupal/web/themes/custom" -Recurse }
Copy-Item "$releaseRoot/drupal/config/sync/*" "$releaseStage/drupal/config/sync" -Recurse
foreach ($releaseFile in @('composer.json','composer.lock','settings.local.template.php','services.local.yml')) { if (Test-Path "$releaseRoot/drupal/$releaseFile") { Copy-Item -LiteralPath "$releaseRoot/drupal/$releaseFile" -Destination "$releaseStage/drupal" } }
Get-ChildItem "$releaseRoot/scripts" -File | Where-Object Extension -In '.ps1','.php','.cjs' | ForEach-Object { Copy-Item -LiteralPath $_.FullName -Destination "$releaseStage/scripts" }
Get-ChildItem $releaseRoot -Filter '*.md' -File | ForEach-Object { Copy-Item -LiteralPath $_.FullName -Destination $releaseStage }
Copy-Item -LiteralPath "$releaseRoot/.gitignore" -Destination $releaseStage
Compress-Archive -Path "$releaseStage/*" -DestinationPath "$releaseOut/tavariva-drupal11-commerce-tools.zip" -Force
Get-FileHash "$releaseOut/tavariva-drupal11-commerce-tools.zip" -Algorithm SHA256 | ForEach-Object { "$($_.Hash.ToLowerInvariant())  tavariva-drupal11-commerce-tools.zip" } | Set-Content "$releaseOut/tavariva-drupal11-commerce-tools.sha256" -Encoding ascii
foreach ($releaseModule in @('tv_inventory','tv_content','tv_supplier_import','tv_service_forms','tv_profitability','tv_marketplace','tv_allegro','tv_erli','tv_amazon','tv_admin_menu','tv_auth','tv_catalog','tv_catalog_facets','tv_merchandising','hs_slider','tv_menu')) {
    $releaseInfo = Get-Content "$releaseRoot/drupal/web/modules/custom/$releaseModule/$releaseModule.info.yml" -Raw
    $releaseVersion = [regex]::Match($releaseInfo, '(?m)^version:\s*(\S+)').Groups[1].Value
    Compress-Archive -LiteralPath "$releaseRoot/drupal/web/modules/custom/$releaseModule" -DestinationPath "$releaseOut/$releaseModule-$releaseVersion.zip" -Force
}
Write-Output 'Built Drupal 11 commerce tools bundle and separate custom module archives. No runtime, database, uploads or credentials included.'
$previewStage = Join-Path $releaseRoot ('.local/release-preview-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Force $previewStage | Out-Null
foreach ($previewModule in @('tv_auth','tv_menu','tv_admin_menu','tv_catalog','tv_site','tv_support','tv_checkout')) { Copy-Item -LiteralPath "$releaseRoot/drupal/web/modules/custom/$previewModule" -Destination $previewStage -Recurse }
Get-ChildItem "$releaseRoot/drupal/web/themes/custom" -Directory | ForEach-Object { Copy-Item -LiteralPath $_.FullName -Destination $previewStage -Recurse }
Copy-Item -LiteralPath "$releaseRoot/DRUPAL12.md" -Destination $previewStage
Copy-Item "$releaseRoot/compatibility/drupal12/composer.*" -Destination $previewStage
Compress-Archive -Path "$previewStage/*" -DestinationPath "$releaseOut/tavariva-drupal12-preview.zip" -Force
Write-Output 'Updated isolated Drupal 12 preview archive with seven shared modules and two themes; new incompatible contrib-dependent tools excluded.'
