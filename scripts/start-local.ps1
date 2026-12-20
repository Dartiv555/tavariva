param([int]$Port = 8080, [switch]$Foreground)
. "$PSScriptRoot/common.ps1"
if (!(Test-Path $Php)) { throw 'Run scripts/setup-local.ps1 first.' }
$webRoot = Join-Path $DrupalRoot 'web'
$router = Join-Path $webRoot '.ht.router.php'
$address = "127.0.0.1:$Port"
$pidFile = Join-Path $LocalRoot 'server.json'
if (Test-Path $pidFile) {
    $saved = Get-Content $pidFile -Raw | ConvertFrom-Json
    $running = Get-Process -Id $saved.pid -ErrorAction SilentlyContinue
    if (Test-SavedServerProcess $running $saved $Php) {
        Write-Output "Drupal is already running: http://127.0.0.1:$($saved.port)"
        if ($DrupalRoot -eq (Join-Path $ProjectRoot 'drupal')) { & "$PSScriptRoot/supplier-worker.ps1" -Action Start }
        return
    }
}
if ($Foreground) {
    & $Php -S $address -t $webRoot $router
    return
}
$serverArgs = @('-S', $address, '-t', ('"' + $webRoot + '"'), ('"' + $router + '"'))
$process = Start-Process -FilePath $Php -ArgumentList $serverArgs -WorkingDirectory $DrupalRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $LocalRoot 'server.stdout.log') -RedirectStandardError (Join-Path $LocalRoot 'server.stderr.log')
Start-Sleep -Seconds 2
if ($process.HasExited) { throw 'PHP server stopped. See .local/server.stderr.log.' }
@{ pid = $process.Id; port = $Port; startedTicks = $process.StartTime.ToUniversalTime().Ticks } | ConvertTo-Json | Set-Content $pidFile
Write-Output "Drupal: http://$address"
if ($DrupalRoot -eq (Join-Path $ProjectRoot 'drupal')) { & "$PSScriptRoot/supplier-worker.ps1" -Action Start }
