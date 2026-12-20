param([ValidateSet('Run','Start','Stop','Status','Loop')][string]$Action = 'Run')
. "$PSScriptRoot/common.ps1"
$supplierPidFile = Join-Path $LocalRoot 'supplier-worker.json'
$supplierStopFile = Join-Path $LocalRoot 'supplier-worker.stop'
$supplierShell = (Get-Process -Id $PID).Path
function Get-SupplierWorker {
    if (!(Test-Path $supplierPidFile)) { return $null }
    $supplierSaved = Get-Content $supplierPidFile -Raw | ConvertFrom-Json
    $supplierRunning = Get-Process -Id $supplierSaved.pid -ErrorAction SilentlyContinue
    if (Test-SavedServerProcess $supplierRunning $supplierSaved $supplierSaved.executable) { return $supplierRunning }
    return $null
}
switch ($Action) {
    'Run' { Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'supplier-worker.php') }
    'Start' {
        if (Get-SupplierWorker) { Write-Output 'Supplier worker is already running.'; return }
        if (Test-Path $supplierStopFile) { Remove-Item -LiteralPath $supplierStopFile }
        $supplierProcess = Start-Process -FilePath $supplierShell -ArgumentList @('-NoProfile','-File', ('"' + $PSCommandPath + '"'), '-Action','Loop') -WorkingDirectory $ProjectRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $LocalRoot 'supplier-worker.stdout.log') -RedirectStandardError (Join-Path $LocalRoot 'supplier-worker.stderr.log')
        @{pid=$supplierProcess.Id; startedTicks=$supplierProcess.StartTime.ToUniversalTime().Ticks; executable=$supplierShell} | ConvertTo-Json | Set-Content $supplierPidFile
        Write-Output 'Supplier worker started. Logs: .local/supplier-worker.stdout.log'
    }
    'Stop' { Set-Content -LiteralPath $supplierStopFile -Value 'Stop after the current checkpoint.'; Write-Output 'Stop requested; the worker will finish its current operation and exit.' }
    'Status' { if (Get-SupplierWorker) { if (Test-Path $supplierStopFile) { 'Stopping' } else { 'Running' } } else { 'Stopped' } }
    'Loop' {
        while (!(Test-Path $supplierStopFile)) {
            try { Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'supplier-worker.php') } catch { Write-Output 'Supplier worker cycle failed. Check the job page and extension configuration.' }
            for ($supplierPause = 0; $supplierPause -lt 30 -and !(Test-Path $supplierStopFile); $supplierPause++) { Start-Sleep -Seconds 1 }
        }
    }
}
