# SOSLINK - UI revision regression test
# Verifies the two-group header, simplified sidebar, clean page headings,
# and the compact report form without a separate map panel.
# Requires PHP server on 127.0.0.1:8000 and a running SOSLINK DB.

$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8000/index.php'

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

function Assert-Ok([bool]$condition, [string]$message) {
    if (-not $condition) { throw "FAILED: $message" }
    Write-Output "[OK] $message"
}

Write-Output '=== 1. Header has two clear groups ==='
$guest = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$landing = Get-Page $guest 'home'
Assert-Ok ((($landing.Content -split 'sos-nav-left').Count - 1) -eq 1) 'Left header group is present once'
Assert-Ok ($landing.Content -match 'class="container-fluid soslink-nav-container"') 'Header uses full-width flex container'
Assert-Ok (([regex]::Matches($landing.Content, 'app-sidebar-trigger')).Count -eq 1) 'Header has exactly one hamburger'
Assert-Ok ($landing.Content -notmatch 'navbar-toggler|app-navbar-label') 'No second hamburger or middle label'
$leftAt = $landing.Content.IndexOf('sos-nav-left')
$rightAt = $landing.Content.IndexOf('sos-header-actions')
Assert-Ok ($leftAt -ge 0 -and $rightAt -gt $leftAt) 'Left group precedes right group in markup'
Assert-Ok ($landing.Content -notmatch 'class="navbar-brand[^"]*"[^>]*>\s*<span class="brand-mark"[\s\S]{0,80}app-sidebar-trigger') 'Logo is not detached from hamburger'

Write-Output '=== 2. User sidebar and headings ==='
$user = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $user 'login'
Post-Quiet $user 'login/store' @{ route='login/store'; csrf_token=$token; email='user@soslink.local'; password='user123' }
$dashboard = Get-Page $user 'user/dashboard'
Assert-Ok ($dashboard.Content -match 'Halo,') 'User dashboard opens'
Assert-Ok ($dashboard.Content -notmatch 'user/favorites|Layanan Favorit') 'Favorite Services menu and link are removed'
Assert-Ok (([regex]::Matches($dashboard.Content, 'data-sidebar-toggle')).Count -eq 1) 'User header has exactly one sidebar toggle'
Assert-Ok ($dashboard.Content -match 'sos-emergency-btn') 'User header keeps SOS action'
Assert-Ok ($dashboard.Content -match '>Logout</button>') 'User header keeps Logout action'
Assert-Ok ($dashboard.Content -notmatch 'class="lead-muted[^"]*"') 'User headings have no grey descriptive subtitle'
Assert-Ok ($dashboard.Content -notmatch '<a[^>]*title="[^"]+"') 'User sidebar links have no native tooltip title'
Assert-Ok ($dashboard.Content -notmatch 'data-bs-toggle="tooltip"|tooltip\(') 'No Bootstrap Tooltip or JS tooltip on user pages'
foreach ($route in @('user/reports', 'user/contacts', 'user/saved', 'user/profile')) {
    $page = Get-Page $user $route
    Assert-Ok ($page.Content -notmatch 'class="lead-muted[^"]*"') "No grey heading subtitle on $route"
}

Write-Output '=== 3. Compact report form with side map ==='
$report = Get-Page $user 'report'
$formContent = $report.Content
foreach ($label in @('Judul Kejadian', 'Tingkat Keparahan', 'Kategori', 'Nama Pelapor', 'Telepon Pelapor', 'Alamat Lengkap / Detail Alamat', 'Deskripsi Kejadian')) {
    Assert-Ok ($formContent -match [regex]::Escape($label)) "Form section present: $label"
}
Assert-Ok ($formContent -match 'data-locate') 'Live Location button is present'
Assert-Ok ($formContent -match 'data-locate-status') 'Live Location status is present'
Assert-Ok ($formContent -match 'id="report_latitude"[^>]*type="hidden"|type="hidden"[^>]*id="report_latitude"') 'Latitude is stored in a hidden field'
Assert-Ok ($formContent -match 'id="report_longitude"[^>]*type="hidden"|type="hidden"[^>]*id="report_longitude"') 'Longitude is stored in a hidden field'
Assert-Ok ($formContent -match 'name="region_id"') 'Region is kept as a hidden field for storage'
Assert-Ok ($formContent -match 'id="soslink-map"') 'Leaflet map panel is restored beside the form'
Assert-Ok ($formContent -match 'window\.SOSLINK_MAP') 'Map configuration is passed to the page'
Assert-Ok ($formContent -match '"clickToSet":true') 'Map click-to-set location is enabled'
Assert-Ok ($formContent -match 'class="col-lg-7"[\s\S]*id="soslink-map"') 'Form column comes before map column'
Assert-Ok ($formContent -notmatch 'Koordinat opsional|Lintang \(opsional\)|Bujur \(opsional\)|Privasi &amp; kejelasan') 'No obsolete coordinate or privacy panel remains'
Assert-Ok ($formContent -notmatch 'id="region_id"') 'No visible region selector remains'
Assert-Ok ($formContent -notmatch 'class="lead-muted[^"]*"') 'Report heading has no grey subtitle'
Assert-Ok ($formContent -match 'value="' + [regex]::Escape('Akun Pengguna') + '"') 'Reporter name is prefilled from the account'

Write-Output '=== 4. Admin sidebar and headings ==='
$admin = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $admin 'login/admin'
Post-Quiet $admin 'login/admin/store' @{ route='login/admin/store'; csrf_token=$token; password='admin123' }
$overview = Get-Page $admin 'admin/overview'
Assert-Ok ($overview.Content -match 'Ringkasan SOSLINK') 'Admin dashboard opens'
Assert-Ok (([regex]::Matches($overview.Content, 'data-sidebar-toggle')).Count -eq 1) 'Admin header has exactly one sidebar toggle'
Assert-Ok ($overview.Content -notmatch 'class="lead-muted[^"]*"') 'Admin headings have no grey descriptive subtitle'
Assert-Ok ($overview.Content -notmatch '<a[^>]*title="[^"]+"') 'Admin sidebar links have no native tooltip title'
Assert-Ok ($overview.Content -notmatch 'data-bs-toggle="tooltip"|tooltip\(') 'No Bootstrap Tooltip or JS tooltip on admin pages'
foreach ($route in @('admin/incoming', 'admin/reports', 'admin/services', 'admin/users', 'admin/settings', 'admin/route')) {
    $page = Get-Page $admin $route
    Assert-Ok ($page.Content -notmatch 'class="lead-muted[^"]*"') "No grey heading subtitle on $route"
}

Write-Output '=== 5. Manual address and coordinates are stored on submit ==='
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$stamp = [DateTime]::UtcNow.ToString('yyyyMMddHHmmss')
$testTitle = "UJI UI LAPORAN $stamp"
$baselineLogId = [int]((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e 'SELECT COALESCE(MAX(id),0) FROM soslink.activity_logs;') | Select-Object -First 1)
$token = Get-Csrf $user 'report'
$regionMatch = [regex]::Match($report.Content, 'name="region_id" value="(\d+)"')
Assert-Ok $regionMatch.Success 'Hidden region has a usable default value'
Post-Quiet $user 'report/store' @{
    route = 'report/store'
    csrf_token = $token
    category_id = '1'
    region_id = $regionMatch.Groups[1].Value
    title = $testTitle
    description = 'Laporan uji antarmuka untuk memverifikasi alamat manual dan koordinat.'
    severity = 'medium'
    reporter_name = 'Uji UI'
    reporter_phone = '0800000000'
    address_text = 'Jl. Uji Manual No. 7, dekat pos ronda'
    latitude = '-6.9345678'
    longitude = '107.6543210'
}
$stored = (& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT CONCAT(code,'|',address_text,'|',latitude,'|',longitude) FROM soslink.reports WHERE title='$testTitle';") | Select-Object -First 1
Assert-Ok ($stored -match '\|Jl\. Uji Manual No\. 7, dekat pos ronda\|-6\.9345678\|107\.6543210$') 'Manual address and hidden coordinates are saved with the report'
$storedCode = ($stored -split '\|')[0]
& $mysql -u root -h 127.0.0.1 -P 3306 -e "DELETE FROM soslink.report_queue WHERE report_id IN (SELECT id FROM soslink.reports WHERE code='$storedCode'); DELETE FROM soslink.report_status_history WHERE report_id IN (SELECT id FROM soslink.reports WHERE code='$storedCode'); DELETE FROM soslink.reports WHERE code='$storedCode'; DELETE FROM soslink.activity_logs WHERE id > $baselineLogId;" | Out-Null
Write-Output '[OK] Test report cleaned up'

Write-Output 'ALL UI REVISION TESTS PASSED'
