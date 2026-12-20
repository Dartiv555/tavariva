param([ValidateSet('Status', 'Start', 'Stop', 'Test', 'Update')][string]$Action = 'Status')
$ErrorActionPreference = 'Stop'
$workspace = Split-Path $PSScriptRoot -Parent
$preview = Join-Path $workspace '.local/drupal12-lab'
$previewPhp = Join-Path $workspace '.local/php85/php.exe'
$pidFile = Join-Path $preview 'server.json'
$previousEnvironment = @{}
foreach ($key in @('TAVARIVA_DRUPAL_ROOT','TAVARIVA_PHP','TAVARIVA_TEST_URL','TAVARIVA_TEST_ARTIFACTS')) {
    $previousEnvironment[$key] = [Environment]::GetEnvironmentVariable($key)
}
try {
    $env:TAVARIVA_DRUPAL_ROOT = $preview
    $env:TAVARIVA_PHP = $previewPhp
    $env:TAVARIVA_TEST_URL = 'http://127.0.0.1:8081'
    $env:TAVARIVA_TEST_ARTIFACTS = Join-Path $preview 'test-results'
    . "$PSScriptRoot/common.ps1"
    if (!(Test-Path $Drush) -or !(Test-Path (Join-Path $preview 'site.sqlite'))) { throw 'Preview is not installed. Run scripts/setup-drupal12-preview.ps1.' }
    switch ($Action) {
        'Status' { Invoke-LocalDrush status }
        'Start' {
            if (Test-Path $pidFile) {
                $saved = Get-Content $pidFile -Raw | ConvertFrom-Json
                $running = Get-Process -Id $saved.pid -ErrorAction SilentlyContinue
                if (Test-SavedServerProcess $running $saved $previewPhp) {
                    Write-Output 'Preview already running: http://127.0.0.1:8081'; return
                }
            }
            $web = Join-Path $preview 'web'
            $server = Start-Process -FilePath $previewPhp -ArgumentList @('-S', '127.0.0.1:8081', '-t', ('"' + $web + '"'), ('"' + (Join-Path $web '.ht.router.php') + '"')) -WorkingDirectory $preview -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $preview 'server.stdout.log') -RedirectStandardError (Join-Path $preview 'server.stderr.log')
            Start-Sleep -Seconds 2
            $server.Refresh()
            if ($server.HasExited) { throw 'Preview server stopped. See .local/drupal12-lab/server.stderr.log.' }
            @{pid=$server.Id; startedTicks=$server.StartTime.ToUniversalTime().Ticks} | ConvertTo-Json | Set-Content $pidFile
            Write-Output 'Drupal 12 PREVIEW: http://127.0.0.1:8081'
        }
        'Stop' {
            if (Test-Path $pidFile) {
                $saved = Get-Content $pidFile -Raw | ConvertFrom-Json
                $running = Get-Process -Id $saved.pid -ErrorAction SilentlyContinue
                if (Test-SavedServerProcess $running $saved $previewPhp) { Stop-Process -Id $running.Id }
                Remove-Item -LiteralPath $pidFile
            }
        }
        'Test' {
            Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'check-extensions.php')
            Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'check-product-data.php')
            Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'check-p24.php')
            & "$PSScriptRoot/check-local.ps1"
            & node (Join-Path $PSScriptRoot 'check-products.cjs')
            if ($LASTEXITCODE -ne 0) { throw 'Preview browser checks failed.' }
            & node (Join-Path $PSScriptRoot 'check-site.cjs')
            if ($LASTEXITCODE -ne 0) { throw 'Preview SEO/navigation checks failed.' }
            & node (Join-Path $PSScriptRoot 'check-checkout-preview.cjs')
            if ($LASTEXITCODE -ne 0) { throw 'Preview checkout failed.' }
            Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'check-preview-order.php')
        }
        'Update' {
            & "$PSScriptRoot/composer.ps1" install --no-interaction --prefer-dist
            Invoke-LocalDrush updatedb -y
            Invoke-LocalDrush search-api:index tv_products
            Invoke-LocalDrush cache:rebuild
        }
    }
} finally {
    foreach ($entry in $previousEnvironment.GetEnumerator()) { [Environment]::SetEnvironmentVariable($entry.Key, $entry.Value) }
}
