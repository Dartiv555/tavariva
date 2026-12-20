$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path $PSScriptRoot -Parent
$LocalRoot = Join-Path $ProjectRoot '.local'
$DrupalRoot = Join-Path $ProjectRoot 'drupal'
$Php = Join-Path $LocalRoot 'php/php.exe'
if ($env:TAVARIVA_DRUPAL_ROOT) { $DrupalRoot = [IO.Path]::GetFullPath($env:TAVARIVA_DRUPAL_ROOT) }
if ($env:TAVARIVA_PHP) { $Php = [IO.Path]::GetFullPath($env:TAVARIVA_PHP) }
$SiteUri = if ($env:TAVARIVA_TEST_URL) { $env:TAVARIVA_TEST_URL.TrimEnd('/') } else { 'http://127.0.0.1:8080' }
$Composer = Join-Path $LocalRoot 'composer.phar'
$Drush = Join-Path $DrupalRoot 'vendor/drush/drush/drush.php'
$UseCoreConsole = !(Test-Path $Drush) -and (Test-Path (Join-Path $DrupalRoot 'vendor/bin/dr'))
if ($UseCoreConsole) { $Drush = Join-Path $DrupalRoot 'vendor/bin/dr' }
$env:PATH = (Split-Path $Php) + [IO.Path]::PathSeparator + $env:PATH
foreach ($gitShellDir in @("$env:ProgramFiles/Git/bin", "$env:LOCALAPPDATA/Programs/Git/bin")) {
    if (Test-Path (Join-Path $gitShellDir 'sh.exe')) {
        $env:PATH = $gitShellDir + [IO.Path]::PathSeparator + $env:PATH
        break
    }
}
$env:COMPOSER_HOME = Join-Path $LocalRoot 'composer-home'
$env:COMPOSER_CACHE_DIR = Join-Path $LocalRoot 'composer-cache'

function Test-SavedServerProcess($Process, $Saved, [string]$Executable) {
    if (!$Process -or $Process.Path -ne [IO.Path]::GetFullPath($Executable)) { return $false }
    $expectedTicks = if ($Saved.startedTicks) { [long]$Saved.startedTicks } else { ([datetime]$Saved.started).ToUniversalTime().Ticks }
    return $Process.StartTime.ToUniversalTime().Ticks -eq $expectedTicks
}

function Invoke-LocalDrush {
    if ($UseCoreConsole) {
        $consoleArgs = @($args | ForEach-Object { if ($_ -eq '-y') { '--no-interaction' } else { $_ } })
        if ($consoleArgs[0] -in @('en', 'ex:install', 'extension:install') -and '-y' -in $args) { $consoleArgs += '--yes' }
        if ($consoleArgs[0] -in @('en', 'ex:install', 'extension:install')) {
            $extensions = @($consoleArgs | Select-Object -Skip 1 | Where-Object { !$_.StartsWith('-') })
            $options = @($consoleArgs | Select-Object -Skip 1 | Where-Object { $_.StartsWith('-') })
            $consoleArgs = @($consoleArgs[0], ($extensions -join ',')) + $options
        }
        if ($consoleArgs[0] -eq 'status') { $consoleArgs[0] = 'system:status' }
        if ($consoleArgs[0] -eq 'search-api:index') {
            $indexId = [string]$consoleArgs[1]
            if ($indexId -notmatch '^[a-z0-9_]+$') { throw 'Invalid Search API index ID.' }
            $indexCode = '$index = \Drupal\search_api\Entity\Index::load("' + $indexId + '"); if (!$index) { throw new \RuntimeException("Index missing"); } $index->indexItems(); echo "Index updated", PHP_EOL;'
            $consoleArgs = @('php:eval', $indexCode)
        }
        & $Php $Drush "--url=$SiteUri" @consoleArgs
    } else {
        & $Php $Drush '--root' (Join-Path $DrupalRoot 'web') "--uri=$SiteUri" @args
    }
    if ($LASTEXITCODE -ne 0) { throw "Drush failed (exit $LASTEXITCODE)." }
}
