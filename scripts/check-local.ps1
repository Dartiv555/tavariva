. "$PSScriptRoot/common.ps1"
$base = $SiteUri

function Get-FormFields([string]$Html, [string]$Id) {
    $form = [regex]::Match($Html, '(?s)<form\b[^>]*\bid="' + [regex]::Escape($Id) + '"[^>]*>.*?</form>')
    if (!$form.Success) { throw "Form not found: $Id" }
    $fields = @{}
    foreach ($inputTag in [regex]::Matches($form.Value, '<input\b[^>]*>')) {
        $name = [regex]::Match($inputTag.Value, '\bname="([^"]*)"')
        if (!$name.Success) { continue }
        $value = [regex]::Match($inputTag.Value, '\bvalue="([^"]*)"')
        $fields[[Net.WebUtility]::HtmlDecode($name.Groups[1].Value)] = [Net.WebUtility]::HtmlDecode($value.Groups[1].Value)
    }
    return $fields
}

$guest = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
foreach ($path in @('/', '/katalog', '/product/1', '/cart', '/user/login', '/user/register', '/user/password')) {
    $page = Invoke-WebRequest "$base$path" -WebSession $guest
    if ($page.StatusCode -ne 200) { throw "HTTP check failed: $path" }
    Write-Output "OK $path"
}
$catalog = Invoke-WebRequest "$base/katalog" -WebSession $guest
if (!$catalog.Content.Contains('TV-TEST') -and !$catalog.Content.Contains('Słuchawki bezprzewodowe')) { throw 'Sample products missing.' }
$product = Invoke-WebRequest "$base/product/2" -WebSession $guest
$fields = Get-FormFields $product.Content 'commerce-order-item-add-to-cart-form-commerce-product-2'
$null = Invoke-WebRequest "$base/product/2" -Method Post -Body $fields -WebSession $guest
$cart = Invoke-WebRequest "$base/cart" -WebSession $guest
if (!$cart.Content.Contains('Ekspres do kawy')) { throw 'Product did not appear in the cart.' }
$cart.Content | Set-Content (Join-Path $LocalRoot 'cart-check.html')
Write-Output 'OK add to cart (guest)'
$cartForm = [regex]::Match($cart.Content, '<form[^>]*\bid="(views-form-commerce-cart-form-[^"]+)"')
$fields = Get-FormFields $cart.Content $cartForm.Groups[1].Value
foreach ($key in @($fields.Keys)) {
    if ($key -like 'delete-order-item-*') { $fields.Remove($key) }
}
$fields['op'] = 'Checkout'
$checkout = Invoke-WebRequest "$base/cart" -Method Post -Body $fields -WebSession $guest
if (!$checkout.Content.Contains('commerce-checkout-flow')) { throw 'Checkout form did not open.' }
$checkout.Content | Set-Content (Join-Path $LocalRoot 'checkout-check.html')
Write-Output 'OK guest checkout form'

$adminSession = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
$login = Invoke-WebRequest "$base/user/login" -WebSession $adminSession
$fields = Get-FormFields $login.Content 'user-login-form'
$credentials = Get-Content (Join-Path $LocalRoot 'admin.json') -Raw | ConvertFrom-Json
$fields['name'] = $credentials.username
$fields['pass'] = $credentials.password
$null = Invoke-WebRequest "$base/user/login" -Method Post -Body $fields -WebSession $adminSession
foreach ($path in @('/admin', '/admin/commerce/products', '/admin/commerce/variants', '/admin/commerce/orders', '/admin/modules')) {
    $page = Invoke-WebRequest "$base$path" -WebSession $adminSession
    if (!$page.Content.Contains('class="ta-shell"')) { throw "Admin theme missing: $path" }
    Write-Output "OK authenticated $path"
}
$catalog = Invoke-WebRequest "$base/katalog" -WebSession $guest
foreach ($match in [regex]::Matches($catalog.Content, '(?:src|href)="([^"?]+\.(?:css|js|jpg|png|svg|webp)(?:\?[^"]*)?)"')) {
    $asset = [Net.WebUtility]::HtmlDecode($match.Groups[1].Value)
    if (!$asset.StartsWith('/')) { continue }
    $null = Invoke-WebRequest "$base$asset" -WebSession $guest
}
Write-Output 'OK local CSS, JavaScript and image assets'
