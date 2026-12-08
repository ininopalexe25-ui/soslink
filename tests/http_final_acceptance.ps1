# SOSLINK - final acceptance test
# Verifies the production-style login flow, registration, demo data, safe CRUD,
# and removal of internal implementation wording from operational pages.
# Requires PHP server on 127.0.0.1:8000, MariaDB, and a running SOSLINK DB.

$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8000/index.php'
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$seedFile = 'C:/Users/Hp/SOSLINK/database/demo_seed.sql'
$stamp = [DateTime]::UtcNow.ToString('yyyyMMddHHmmss')
$registeredEmail = "uji.final.$stamp@soslink.local"
$demoServiceName = "UJI FINAL Layanan $stamp"

function Get-Uri([string]$route) {
    return $base + '?route=' + $route.Replace('/', '%2F')
}

function Get-Page([object]$session, [string]$route) {
    return Invoke-WebRequest -Uri (Get-Uri $route) -UseBasicParsing -WebSession $session -TimeoutSec 15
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

function Sql([string]$query) {
    return ((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e $query) | Select-Object -First 1)
}

function SqlExec([string]$query) {
    & $mysql -u root -h 127.0.0.1 -P 3306 -e $query | Out-Null
}

function Run-Seed() {
    & $mysql -u root -h 127.0.0.1 -P 3306 -e "SOURCE $seedFile" 2>&1 | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'Demo seed failed to run.' }
}

function Assert-Ok([bool]$condition, [string]$message) {
    if (-not $condition) { throw "FAILED: $message" }
    Write-Output "[OK] $message"
}

function Get-VisibleText([string]$html) {
    $clean = [regex]::Replace($html, '(?is)<script.*?</script>|<style.*?</style>', ' ')
    $clean = [regex]::Replace($clean, '<[^>]+>', ' ')
    return [System.Net.WebUtility]::HtmlDecode($clean)
}

$baselineLogId = [int](Sql "SELECT COALESCE(MAX(id),0) FROM soslink.activity_logs;")

Write-Output '=== 1. Login page offers two clear access choices ==='
$guest = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$login = Get-Page $guest 'login'
Assert-Ok ($login.Content -match 'Login sebagai User') 'User login choice is visible'
Assert-Ok ($login.Content -match 'Login sebagai Admin') 'Admin login choice is visible'
Assert-Ok ($login.Content -notmatch 'admin123|user123') 'No demo password is present in login HTML'
$adminLogin = Get-Page $guest 'login/admin'
Assert-Ok ($adminLogin.Content -match 'Masuk sebagai Admin') 'Admin form has a clear heading'
Assert-Ok ($adminLogin.Content -notmatch 'name="email"') 'Admin form asks for password only'

Write-Output '=== 2. Wrong password messages ==='
$wrongUser = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $wrongUser 'login'
Post-Quiet $wrongUser 'login/store' @{ route='login/store'; csrf_token=$token; email='user@soslink.local'; password='kata-salah' }
$wrongUserPage = Get-Page $wrongUser 'login'
Assert-Ok ($wrongUserPage.Content -match 'Email atau password salah') 'User wrong-password message is clear'

$wrongAdmin = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $wrongAdmin 'login/admin'
Post-Quiet $wrongAdmin 'login/admin/store' @{ route='login/admin/store'; csrf_token=$token; password='kata-salah' }
$wrongAdminPage = Get-Page $wrongAdmin 'login/admin'
Assert-Ok ($wrongAdminPage.Content -match 'Password admin salah') 'Admin wrong-password message is clear'

Write-Output '=== 3. Login attempt limit ==='
$throttled = New-Object Microsoft.PowerShell.Commands.WebRequestSession
for ($i = 0; $i -lt 5; $i++) {
    $token = Get-Csrf $throttled 'login/admin'
    Post-Quiet $throttled 'login/admin/store' @{ route='login/admin/store'; csrf_token=$token; password='kata-salah' }
}
$lockedPage = Get-Page $throttled 'login/admin'
Assert-Ok ($lockedPage.Content -match 'Terlalu banyak percobaan masuk') 'Repeated failures trigger a lock message'
$token = Get-Csrf $throttled 'login/admin'
Post-Quiet $throttled 'login/admin/store' @{ route='login/admin/store'; csrf_token=$token; password='admin123' }
$stillLocked = Get-Page $throttled 'login/admin'
Assert-Ok ($stillLocked.Content -match 'Terlalu banyak percobaan masuk') 'Locked session rejects the correct password'

Write-Output '=== 4. Register, login, and logout ==='
$newUser = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $newUser 'register'
Post-Quiet $newUser 'register/store' @{
    route = 'register/store'
    csrf_token = $token
    name = 'UJI Final Pengguna'
    email = $registeredEmail
    phone = '0000'
    password = 'UjiFinal123!'
    password_confirmation = 'UjiFinal123!'
}
$afterRegister = Get-Page $newUser 'login'
Assert-Ok ($afterRegister.Content -match 'Pendaftaran berhasil') 'Registration succeeds with a clear message'
$token = Get-Csrf $newUser 'login'
Post-Quiet $newUser 'login/store' @{ route='login/store'; csrf_token=$token; email=$registeredEmail; password='UjiFinal123!' }
$newDash = Get-Page $newUser 'user/dashboard'
Assert-Ok ($newDash.Content -match 'Halo, UJI Final Pengguna') 'New user is redirected to User Dashboard'
$token = Get-Csrf $newUser 'user/dashboard'
Post-Quiet $newUser 'logout' @{ route='logout'; csrf_token=$token }
$afterLogout = Get-Page $newUser 'login'
Assert-Ok ($afterLogout.Content -match 'Anda telah keluar') 'Logout shows a clear message'

Write-Output '=== 5. Demo data is stored, linked, and idempotent ==='
$demoCounts = @{
    categories = [int](Sql "SELECT COUNT(*) FROM soslink.categories WHERE slug LIKE 'demo-%' OR name LIKE 'DEMO%';")
    regions = [int](Sql "SELECT COUNT(*) FROM soslink.regions WHERE code LIKE 'DEMO-%' OR name LIKE 'DEMO%';")
    locations = [int](Sql "SELECT COUNT(*) FROM soslink.locations WHERE name LIKE 'DEMO%';")
    services = [int](Sql "SELECT COUNT(*) FROM soslink.emergency_services WHERE name LIKE 'DEMO%';")
    users = [int](Sql "SELECT COUNT(*) FROM soslink.users WHERE email LIKE '%.demo@soslink.local';")
    reports = [int](Sql "SELECT COUNT(*) FROM soslink.reports WHERE code LIKE 'DEMO-%';")
    history = [int](Sql "SELECT COUNT(*) FROM soslink.report_status_history WHERE note LIKE '[DEMO]%';")
    logs = [int](Sql "SELECT COUNT(*) FROM soslink.activity_logs WHERE note LIKE '[DEMO]%';")
}
$demoQueue = [int](Sql "SELECT COUNT(*) FROM soslink.report_queue q JOIN soslink.reports rp ON rp.id=q.report_id WHERE rp.is_demo=1;")
Assert-Ok ($demoQueue -eq 0) 'Demo reports are excluded from the operational queue'
foreach ($key in $demoCounts.Keys) {
    Assert-Ok ($demoCounts[$key] -gt 0) "Demo data present: $key"
}
$flaggedDemo = @{
    users = [int](Sql "SELECT COUNT(*) FROM soslink.users WHERE is_demo=1;")
    categories = [int](Sql "SELECT COUNT(*) FROM soslink.categories WHERE is_demo=1;")
    regions = [int](Sql "SELECT COUNT(*) FROM soslink.regions WHERE is_demo=1;")
    locations = [int](Sql "SELECT COUNT(*) FROM soslink.locations WHERE is_demo=1;")
    services = [int](Sql "SELECT COUNT(*) FROM soslink.emergency_services WHERE is_demo=1;")
    logs = [int](Sql "SELECT COUNT(*) FROM soslink.activity_logs WHERE is_demo=1;")
}
foreach ($key in $flaggedDemo.Keys) {
    Assert-Ok ($flaggedDemo[$key] -gt 0) "Demo $key rows are flagged and separated from operational data"
}
$orphans = [int](Sql "SELECT COUNT(*) FROM soslink.emergency_services s LEFT JOIN soslink.categories c ON c.id=s.category_id LEFT JOIN soslink.regions r ON r.id=s.region_id WHERE c.id IS NULL OR r.id IS NULL;")
Assert-Ok ($orphans -eq 0) 'Demo services have valid category and region links'
$countSignature = Sql "SELECT CONCAT((SELECT COUNT(*) FROM soslink.categories),'-',(SELECT COUNT(*) FROM soslink.regions),'-',(SELECT COUNT(*) FROM soslink.locations),'-',(SELECT COUNT(*) FROM soslink.emergency_services),'-',(SELECT COUNT(*) FROM soslink.users),'-',(SELECT COUNT(*) FROM soslink.reports),'-',(SELECT COUNT(*) FROM soslink.report_queue),'-',(SELECT COUNT(*) FROM soslink.activity_logs));"
Run-Seed
Run-Seed
$countSignatureAfter = Sql "SELECT CONCAT((SELECT COUNT(*) FROM soslink.categories),'-',(SELECT COUNT(*) FROM soslink.regions),'-',(SELECT COUNT(*) FROM soslink.locations),'-',(SELECT COUNT(*) FROM soslink.emergency_services),'-',(SELECT COUNT(*) FROM soslink.users),'-',(SELECT COUNT(*) FROM soslink.reports),'-',(SELECT COUNT(*) FROM soslink.report_queue),'-',(SELECT COUNT(*) FROM soslink.activity_logs));"
Assert-Ok ($countSignature -eq $countSignatureAfter) 'Running the demo seed twice creates no duplicates'

Write-Output '=== 6. Admin login, demo pages, and safe demo CRUD ==='
$admin = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $admin 'login/admin'
Post-Quiet $admin 'login/admin/store' @{ route='login/admin/store'; csrf_token=$token; password='admin123' }
$adminDash = Get-Page $admin 'admin/overview'
Assert-Ok ($adminDash.Content -match 'Ringkasan SOSLINK') 'Admin login reaches the calm admin overview'
$adminReports = Get-Page $admin 'admin/reports'
Assert-Ok ($adminReports.Content -notmatch 'DEMO-2026') 'Demo reports are absent from admin report management'
$adminIncoming = Get-Page $admin 'admin/incoming'
Assert-Ok ($adminIncoming.Content -notmatch 'DEMO-\d{4}|\bData DEMO\b|\[DEMO\]') 'Laporan Masuk contains no demonstration reports'
$realReportCount = [int](Sql "SELECT COUNT(*) FROM soslink.reports WHERE is_demo=0;")
if ($realReportCount -eq 0) {
    Assert-Ok ($adminIncoming.Content -match 'Belum ada laporan masuk') 'Laporan Masuk shows a clean empty state when no real reports exist'
} else {
    Assert-Ok ($adminIncoming.Content -match 'SOS-') 'Laporan Masuk shows real user report codes'
}
Assert-Ok ($adminDash.Content -match 'status=queued') 'Dashboard cards link to filtered report lists'
Assert-Ok ($adminDash.Content -match 'role=user') 'Dashboard user card links to User management'
$userSearch = Get-Page $admin 'admin/users&role=user&q=UJI%20Final'
Assert-Ok ($userSearch.Content -match 'uji.final') 'User management search filters by name or email'
Assert-Ok ($userSearch.Content -notmatch 'maya.demo@soslink.local') 'Demo accounts are hidden from user management'
Assert-Ok ($userSearch.Content -notmatch 'miegoyeng777@gmail.com') 'User management search excludes non-matching accounts'

$categoryId = Sql "SELECT id FROM soslink.categories WHERE slug='demo-layanan-medis-darurat' LIMIT 1;"
$regionId = Sql "SELECT id FROM soslink.regions WHERE code='JB-BDG' LIMIT 1;"
$token = Get-Csrf $admin 'admin/services'
Post-Quiet $admin 'admin/service/store' @{
    route = 'admin/service/store'
    csrf_token = $token
    name = $demoServiceName
    phone = '000-FINAL'
    category_id = $categoryId
    region_id = $regionId
    description = 'Data UJI FINAL yang dihapus setelah pengujian.'
    source_note = 'UJI FINAL - bukan nomor resmi.'
}
$servicePage = Get-Page $admin 'admin/services'
Assert-Ok ($servicePage.Content -match [regex]::Escape($demoServiceName)) 'Admin can create service data'
$newServiceId = Sql "SELECT id FROM soslink.emergency_services WHERE name='$demoServiceName' LIMIT 1;"
$token = Get-Csrf $admin 'admin/services'
Post-Quiet $admin 'admin/service/delete' @{ route='admin/service/delete'; csrf_token=$token; id=$newServiceId }
$servicePageAfter = Get-Page $admin 'admin/services'
Assert-Ok ($servicePageAfter.Content -notmatch [regex]::Escape($demoServiceName)) 'Admin can delete service data'

$originalSlogan = Sql "SELECT setting_value FROM soslink.settings WHERE setting_key='slogan';"
$token = Get-Csrf $admin 'admin/settings'
Post-Quiet $admin 'admin/settings/store' @{ route='admin/settings/store'; csrf_token=$token; setting_key='slogan'; setting_value='UJI FINAL Slogan'; setting_group='umum' }
Assert-Ok ((Sql "SELECT setting_value FROM soslink.settings WHERE setting_key='slogan';") -eq 'UJI FINAL Slogan') 'Admin can update existing demo setting'
$token = Get-Csrf $admin 'admin/settings'
Post-Quiet $admin 'admin/settings/store' @{ route='admin/settings/store'; csrf_token=$token; setting_key='slogan'; setting_value=$originalSlogan; setting_group='umum' }
Assert-Ok ((Sql "SELECT setting_value FROM soslink.settings WHERE setting_key='slogan';") -eq $originalSlogan) 'Demo setting restored'

Write-Output '=== 7. Map and location data are usable ==='
$user = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $user 'login'
Post-Quiet $user 'login/store' @{ route='login/store'; csrf_token=$token; email='user@soslink.local'; password='user123' }
$mapPage = Get-Page $user 'map'
Assert-Ok ($mapPage.Content -notmatch 'DEMO|\(contoh\)|Alamat simulasi') 'Demo locations are absent from the user map'
Assert-Ok ($mapPage.Content -match 'Belum ada titik lokasi|Jarak terpendek') 'User map shows a clean route panel or verified locations only'
$locationsPage = Get-Page $admin 'admin/locations'
Assert-Ok ($locationsPage.Content -notmatch 'DEMO|\(contoh\)|Alamat simulasi') 'Admin location page contains no demo material'
Assert-Ok ($locationsPage.Content -notmatch 'Kelola wilayah, titik lokasi, dan jalur') 'Lokasi & Wilayah subtext is removed'

Write-Output '=== 8. Operational pages contain no implementation wording ==='
$homePage = Get-Page $guest 'home'
Assert-Ok (([regex]::Matches($homePage.Content, 'app-sidebar-trigger')).Count -eq 1) 'Guest header has exactly one menu button'
Assert-Ok ($homePage.Content -notmatch 'navbar-toggler') 'Guest header has no right-side hamburger'
Assert-Ok ($adminDash.Content -notmatch 'data-sidebar-collapse|navbar-toggler') 'App header has no second hamburger or icon-only control'
Assert-Ok (([regex]::Matches($adminDash.Content, 'data-sidebar-toggle')).Count -eq 1) 'Admin header has exactly one sidebar toggle'
Assert-Ok ($adminDash.Content -match 'SOS / Emergency Call') 'Admin header keeps the SOS action'
Assert-Ok ($adminDash.Content -match 'Logout') 'Admin header keeps account logout'
$userDash = Get-Page $user 'user/dashboard'
Assert-Ok (([regex]::Matches($userDash.Content, 'data-sidebar-toggle')).Count -eq 1) 'User header keeps exactly one sidebar toggle'
$pages = @(
    @{ session=$guest; route='home'; label='Landing' },
    @{ session=$guest; route='about'; label='About' },
    @{ session=$guest; route='services'; label='Services' },
    @{ session=$user; route='map'; label='User map' },
    @{ session=$user; route='user/dashboard'; label='User dashboard' },
    @{ session=$admin; route='admin/overview'; label='Admin overview' },
    @{ session=$admin; route='admin/queue'; label='Admin queue' },
    @{ session=$admin; route='admin/activity'; label='Admin activity' },
    @{ session=$admin; route='admin/route'; label='Admin route' },
    @{ session=$admin; route='admin/locations'; label='Admin locations' },
    @{ session=$admin; route='admin/services'; label='Admin services' },
    @{ session=$admin; route='admin/settings'; label='Admin settings' },
    @{ session=$admin; route='admin/users'; label='Admin users' },
    @{ session=$admin; route='admin/reports'; label='Admin reports' }
)
$technical = '\b(?:Struktur data|Stack|Queue|Linked List|Tree|Rekursi|Graph|Dijkstra|BFS|FIFO|LIFO|Queue::dequeue|in_progress|database|algoritma|pembelajaran)\b|critical\s*=\s*P1'
$demoWording = '\bDEMO\b|\bdemo\b|Data demo|demonstrasi|simulasi|\(contoh\)'
foreach ($page in $pages) {
    $response = Get-Page $page.session $page.route
    $visible = Get-VisibleText $response.Content
    Assert-Ok ($visible -notmatch $technical) "$($page.label) has no technical implementation wording"
    Assert-Ok ($visible -notmatch $demoWording) "$($page.label) has no demonstration wording"
}

Write-Output '=== 9. Clean up test artifacts ==='
SqlExec "DELETE FROM soslink.users WHERE email='$registeredEmail';"
SqlExec "DELETE FROM soslink.emergency_services WHERE name='$demoServiceName';"
SqlExec "DELETE FROM soslink.activity_logs WHERE id > $baselineLogId;"
Write-Output '[OK] Test artifacts removed'

Write-Output 'ALL FINAL ACCEPTANCE TESTS PASSED'
