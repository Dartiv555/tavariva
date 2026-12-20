param([ValidateSet('performance','development')][string]$Mode = 'performance')
. "$PSScriptRoot/common.ps1"
$Mode | Set-Content (Join-Path $LocalRoot 'runtime-mode.txt')
Invoke-LocalDrush cache:rebuild
Write-Output "Runtime mode: $Mode. Rebuild Drupal 12 caches too if its preview is running."
