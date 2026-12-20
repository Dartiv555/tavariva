. "$PSScriptRoot/common.ps1"
if ($DrupalRoot -eq (Join-Path $ProjectRoot 'drupal')) { & "$PSScriptRoot/supplier-worker.ps1" -Action Stop }
$pidFile = Join-Path $LocalRoot 'server.json'
if (!(Test-Path $pidFile)) { Write-Output 'No saved Drupal server process.'; return }
$saved = Get-Content $pidFile -Raw | ConvertFrom-Json
$process = Get-Process -Id $saved.pid -ErrorAction SilentlyContinue
if (Test-SavedServerProcess $process $saved $Php) {
    Stop-Process -Id $process.Id
    Write-Output 'Drupal stopped.'
}
Remove-Item -LiteralPath $pidFile
