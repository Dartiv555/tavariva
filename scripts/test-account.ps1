. "$PSScriptRoot/common.ps1"
$createdFixture = $false
Push-Location (Split-Path $PSScriptRoot -Parent)
try {
    Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'account-test-fixture.php')
    $createdFixture = $true
    & node (Join-Path $PSScriptRoot 'check-account.cjs')
    if ($LASTEXITCODE -ne 0) { throw 'Account checks failed.' }
} finally {
    $previousCleanup = $env:TAVARIVA_ACCOUNT_TEST_CLEANUP
    try {
        if ($createdFixture) {
            $env:TAVARIVA_ACCOUNT_TEST_CLEANUP = '1'
            Invoke-LocalDrush php:script (Join-Path $PSScriptRoot 'account-test-fixture.php')
        }
    } finally { $env:TAVARIVA_ACCOUNT_TEST_CLEANUP = $previousCleanup; Pop-Location }
}
