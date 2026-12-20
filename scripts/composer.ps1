. "$PSScriptRoot/common.ps1"
Push-Location $DrupalRoot
try {
    & $Php $Composer @args
    if ($LASTEXITCODE -ne 0) { throw "Composer failed (exit $LASTEXITCODE)." }
} finally { Pop-Location }
