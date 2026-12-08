# SOSLINK - HTTP access flow test
# Verifies: public landing as first page, public nav, guest SOS access,
# auth-required middleware, role redirects, role isolation, and logout.
# Requires PHP server on 127.0.0.1:8000 and MariaDB running.

$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8000/index.php'

function Get-Uri([string]$route) {
    return $base + '?route=' + $route.Replace('/', '%2F')
}

function Get-Page([object]$session, [string]$route) {
    return Invoke-WebRequest -Uri (Get-Uri $route) -UseBasicParsing -WebSession $session -TimeoutSec 15
}

function Get-Raw([object]$session, [string]$route) {
    # MaximumRedirection 0 lets us inspect 302 (auth redirect) and 403 (role denied).
    # 302 is returned as a response object; 403 arrives as a WebException with a Response.
    try {
        return Invoke-WebRequest -Uri (Get-Uri $route) -UseBasicParsing -WebSession $session -TimeoutSec 15 -MaximumRedirection 0 -ErrorAction SilentlyContinue
    } catch {
        if ($_.Exception.Response) { return $_.Exception.Response }
        throw
    }
}

function Get-Csrf([object]$session, [string]$route) {
    $page = Get-Page $session $route
    $match = [regex]::Match($page.Content, 'name="csrf_token" value="([a-f0-9]+)"')
    if (-not $match.Success) { throw "CSRF token not found on $route" }
    return $match.Groups[1].Value
}

function Post-Quiet([object]$session, [string]$route, [hashtable]$body) {
    Invoke-WebRequest -Uri (Get-Uri $route) -Method Post -Body $body -UseBasicParsing -WebSession $session -TimeoutSec 15 -MaximumRedirection 0 -ErrorAction SilentlyContinue | Out-Null
}

function Assert-Ok([bool]$condition, [string]$message) {
    if (-not $condition) { throw "FAILED: $message" }
    Write-Output "[OK] $message"
}

function Get-Location($response) {
    try { return [string]$response.Headers['Location'] } catch { return '' }
}

function Get-Status($response) {
    try { return [int]$response.StatusCode } catch { return 0 }
}

Write-Output '=== 1. Landing page is the public first page ==='
$guest = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$landing = Get-Page $guest 'home'
Assert-Ok ($landing.StatusCode -eq 200) 'Guest can open landing page'
Assert-Ok ($landing.Content -match 'class="hero-brand"') 'Hero shows SOSLINK wordmark'
Assert-Ok ($landing.Content -match 'Help Is Just One Tap Away\.') 'Hero shows the slogan'
Assert-Ok ($landing.Content -match 'id="about"') 'Landing has About section'
Assert-Ok ($landing.Content -match 'Tujuan kami') 'Landing states the purpose'
Assert-Ok ($landing.Content -match 'Permasalahan yang ingin diselesaikan') 'Landing states the problems'
Assert-Ok ($landing.Content -notmatch 'id="features"|id="sdgs"|id="how-it-works"|id="nomor-darurat"') 'Redundant landing sections are removed'
Assert-Ok ($landing.Content -notmatch 'Akses cepat|Panduan penggunaan|Sustainable Cities and Communities') 'No repeated quick-access, guide, or SDG content'

Write-Output '=== 2. Landing navigation ==='
foreach ($label in @('Home', 'About', 'Login')) {
    Assert-Ok ($landing.Content -match ('>' + [regex]::Escape($label) + '</a>')) "Nav item: $label"
}
Assert-Ok ($landing.Content -match 'SOS / Emergency Call') 'Nav item: SOS / Emergency Call'
Assert-Ok ($landing.Content -match '>Register</a>') 'Nav item: Register'
Assert-Ok ($landing.Content -match 'href="index.php\?route=login"') 'Login link points to login'
Assert-Ok ($landing.Content -match 'href="index.php\?route=register"') 'Register link points to register'
Assert-Ok ($landing.Content -match 'Get Started') 'Get Started button is present'
Assert-Ok ($landing.Content -notmatch 'href="index.php\?route=how"|#features|#sdgs') 'No Features, How It Works, or SDGs navigation'
Assert-Ok ($landing.Content -notmatch '>Features</a>|>How It Works</a>|>SDGs</a>') 'No redundant public nav labels'
Assert-Ok ($landing.Content -notmatch 'route=admin%2Foverview') 'No admin menu in public nav'
Assert-Ok ($landing.Content -notmatch 'route=user%2Fdashboard') 'No user dashboard menu in public nav'

Write-Output '=== 3. Public emergency call without login ==='
Assert-Ok ($landing.Content -match 'id="sosEmergencyModal"') 'SOS modal is available to guests'
Assert-Ok ($landing.Content -match 'tel:119') 'SOS modal offers ambulance number'
Assert-Ok ($landing.Content -match 'tel:110') 'SOS modal offers police number'
Assert-Ok ($landing.Content -match 'verifikasi ke sumber resmi setempat') 'SOS modal keeps verification note'
foreach ($route in @('about', 'how', 'services')) {
    $page = Get-Page $guest $route
    Assert-Ok ($page.StatusCode -eq 200) "Guest can open public page: $route"
}

Write-Output '=== 4. Guest is blocked from protected routes ==='
foreach ($route in @('map', 'report', 'report/track', 'user/dashboard', 'user/reports', 'user/profile', 'admin/overview', 'admin/queue')) {
    $response = Get-Raw $guest $route
    Assert-Ok ((Get-Location $response) -match 'route=login') "Guest redirected from $route to login"
}
$loginPage = Get-Page $guest 'login'
Assert-Ok ($loginPage.Content -match 'Autentikasi diperlukan') 'Login page explains authentication is required'
Assert-Ok ($loginPage.Content -match 'Login sebagai User') 'Login page offers User access'
Assert-Ok ($loginPage.Content -match 'Login sebagai Admin') 'Login page offers Admin access'
Assert-Ok ($loginPage.Content -notmatch 'admin123|user123') 'Login page does not expose passwords'

Write-Output '=== 5. User login, role isolation, logout ==='
$user = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $user 'login'
Post-Quiet $user 'login/store' @{ route='login/store'; csrf_token=$token; email='user@soslink.local'; password='user123' }
$userDash = Get-Page $user 'user/dashboard'
Assert-Ok ($userDash.Content -match 'Halo,') 'User lands on User Dashboard'
Assert-Ok ($userDash.Content -match 'data-toast-delay="5000"') 'Flash messages render as 5-second toasts'
Assert-Ok ($userDash.Content -match 'sos-toast--success') 'Success flash uses success toast style'
Assert-Ok ($userDash.Content -match 'data-app-shell') 'User area uses the app sidebar shell'
Assert-Ok ($userDash.Content -notmatch '<li class="nav-item"><a class="nav-link" href="index.php\?route=user%2Freports"') 'User header has no duplicated sidebar links'
$denied = Get-Raw $user 'admin/overview'
Assert-Ok ((Get-Status $denied) -eq 403) 'User cannot open Admin Dashboard'
$token = Get-Csrf $user 'user/dashboard'
Post-Quiet $user 'logout' @{ route='logout'; csrf_token=$token }
$afterLogout = Get-Raw $user 'user/dashboard'
Assert-Ok ((Get-Location $afterLogout) -match 'route=login') 'Logout invalidates the session'

Write-Output '=== 6. Admin login and role isolation ==='
$admin = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$adminLoginPage = Get-Page $admin 'login/admin'
Assert-Ok ($adminLoginPage.Content -match 'Masuk sebagai Admin') 'Admin login shows password-only form'
Assert-Ok ($adminLoginPage.Content -notmatch 'name="email"') 'Admin login does not ask for email'
$token = Get-Csrf $admin 'login/admin'
Post-Quiet $admin 'login/admin/store' @{ route='login/admin/store'; csrf_token=$token; password='admin123' }
$adminDash = Get-Page $admin 'admin/overview'
Assert-Ok ($adminDash.Content -match 'Ringkasan SOSLINK') 'Admin lands on Admin Dashboard'
Assert-Ok ($adminDash.Content -match 'data-app-shell') 'Admin area uses the app sidebar shell'
Assert-Ok ($adminDash.Content -notmatch 'btn-soslink-outline" href="index.php\?route=admin%2Fincoming"') 'Admin header has no duplicated Laporan Masuk action'
Assert-Ok ($adminDash.Content -notmatch 'btn-soslink" href="index.php\?route=admin%2Fqueue"') 'Admin header has no duplicated Proses Laporan action'
$denied = Get-Raw $admin 'user/dashboard'
Assert-Ok ((Get-Status $denied) -eq 403) 'Admin cannot open User Dashboard'

Write-Output 'ALL ACCESS FLOW TESTS PASSED'
