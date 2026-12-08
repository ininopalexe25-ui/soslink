# SOSLINK - Admin CRUD integration test (PowerShell)
# Requires PHP server on 127.0.0.1:8000 and MariaDB running.
# Creates clearly labeled UJI data, verifies each action, then restores/cleans everything.

$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8000/index.php'
$mysql = 'C:\xampp\mysql\bin\mysql.exe'

function Get-Token([object]$session, [string]$route) {
    $uri = $base + '?route=' + $route
    $page = Invoke-WebRequest -Uri $uri -UseBasicParsing -WebSession $session -TimeoutSec 15
    $match = [regex]::Match($page.Content, 'name="csrf_token" value="([a-f0-9]+)"')
    if (-not $match.Success) { throw "CSRF token not found on $route" }
    return $match.Groups[1].Value
}

function Post-Quiet([object]$session, [string]$route, [hashtable]$body) {
    $uri = $base + '?route=' + $route
    # 302 is expected for successful POST actions; ignored deliberately.
    Invoke-WebRequest -Uri $uri -Method Post -Body $body -UseBasicParsing -WebSession $session -TimeoutSec 15 -MaximumRedirection 0 -ErrorAction SilentlyContinue | Out-Null
}

function Sql([string]$query) {
    $out = & $mysql -u root -h 127.0.0.1 -P 3306 -N -e $query
    return ($out | Select-Object -First 1)
}

function SqlExec([string]$query) {
    & $mysql -u root -h 127.0.0.1 -P 3306 -e $query | Out-Null
}

function Get-Page([object]$session, [string]$route) {
    return Invoke-WebRequest -Uri ($base + '?route=' + $route.Replace('/', '%2F')) -UseBasicParsing -WebSession $session -TimeoutSec 15
}

# --- Remove possible leftovers from an earlier interrupted run ---
SqlExec "DELETE FROM soslink.graph_edges WHERE from_location_id IN (SELECT id FROM soslink.locations WHERE name LIKE 'UJI Lokasi%') OR to_location_id IN (SELECT id FROM soslink.locations WHERE name LIKE 'UJI Lokasi%');"
SqlExec "DELETE FROM soslink.locations WHERE name LIKE 'UJI Lokasi%';"
SqlExec "DELETE FROM soslink.categories WHERE slug LIKE 'uji-kategori%';"
SqlExec "DELETE FROM soslink.regions WHERE code='UJI';"
SqlExec "UPDATE soslink.settings SET setting_value='Help Is Just One Tap Away.' WHERE setting_key='slogan';"
SqlExec "UPDATE soslink.users SET role_id=1, is_active=1 WHERE id=2;"
$baselineLogId = [int]((Sql "SELECT COALESCE(MAX(id),0) FROM soslink.activity_logs;"))

Write-Output '=== 0. Admin login ==='
$admin = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Token $admin 'login/admin'
Post-Quiet $admin 'login/admin/store' @{ route='login/admin/store'; csrf_token=$token; password='admin123' }
$dash = Get-Page $admin 'admin/overview'
if ($dash.Content -notmatch 'Ringkasan SOSLINK') { throw 'Admin login failed.' }
$token = Get-Token $admin 'admin/overview'
Write-Output '[OK] Login admin'

Write-Output '=== 1. Category Tree: create parent + child, delete child then parent ==='
Post-Quiet $admin 'admin/category/store' @{ route='admin/category/store'; csrf_token=$token; name='UJI Kategori Induk'; slug='uji-kategori-induk'; parent_id=''; sort_order='0' }
$parentId = Sql "SELECT id FROM soslink.categories WHERE slug='uji-kategori-induk'"
if (-not $parentId) { throw 'Parent category was not created.' }
Post-Quiet $admin 'admin/category/store' @{ route='admin/category/store'; csrf_token=$token; name='UJI Kategori Anak'; slug='uji-kategori-anak'; parent_id=$parentId; sort_order='0' }
$childId = Sql "SELECT id FROM soslink.categories WHERE slug='uji-kategori-anak'"
if (-not $childId) { throw 'Child category was not created.' }
$page = Get-Page $admin 'admin/services'
if ($page.Content -notmatch 'UJI Kategori Anak') { throw 'Child category not visible in tree.' }
# Parent cannot be deleted before its child (recursion guard).
Post-Quiet $admin 'admin/category/delete' @{ route='admin/category/delete'; csrf_token=$token; id=$parentId }
$stillThere = Sql "SELECT COUNT(*) FROM soslink.categories WHERE id=$parentId"
if ([int]$stillThere -ne 1) { throw 'Parent category deleted before child.' }
Post-Quiet $admin 'admin/category/delete' @{ route='admin/category/delete'; csrf_token=$token; id=$childId }
Post-Quiet $admin 'admin/category/delete' @{ route='admin/category/delete'; csrf_token=$token; id=$parentId }
$left = Sql "SELECT COUNT(*) FROM soslink.categories WHERE slug LIKE 'uji-kategori%'"
if ([int]$left -ne 0) { throw 'Category cleanup failed.' }
Write-Output '[OK] Category create/delete + recursion guard'

Write-Output '=== 2. Region Tree: create + delete ==='
Post-Quiet $admin 'admin/region/store' @{ route='admin/region/store'; csrf_token=$token; name='UJI Wilayah Kecamatan'; level='kecamatan'; parent_id='2'; code='UJI'; sort_order='0' }
$regionId = Sql "SELECT id FROM soslink.regions WHERE code='UJI'"
if (-not $regionId) { throw 'Region was not created.' }
$page = Get-Page $admin 'admin/locations'
if ($page.Content -notmatch 'UJI Wilayah Kecamatan') { throw 'Region not visible in tree.' }
Post-Quiet $admin 'admin/region/delete' @{ route='admin/region/delete'; csrf_token=$token; id=$regionId }
$left = Sql "SELECT COUNT(*) FROM soslink.regions WHERE code='UJI'"
if ([int]$left -ne 0) { throw 'Region cleanup failed.' }
Write-Output '[OK] Region create/delete'

Write-Output '=== 3. Location + Graph edge: create, verify, cleanup ==='
Post-Quiet $admin 'admin/location/store' @{ route='admin/location/store'; csrf_token=$token; region_id='2'; name='UJI Lokasi A'; address='Jl. Uji'; latitude='-6.9100000'; longitude='107.6100000' }
Post-Quiet $admin 'admin/location/store' @{ route='admin/location/store'; csrf_token=$token; region_id='2'; name='UJI Lokasi B'; address='Jl. Uji'; latitude='-6.9200000'; longitude='107.6200000' }
$locA = Sql "SELECT id FROM soslink.locations WHERE name='UJI Lokasi A'"
$locB = Sql "SELECT id FROM soslink.locations WHERE name='UJI Lokasi B'"
if (-not $locA -or -not $locB) { throw 'Test locations were not created.' }
Post-Quiet $admin 'admin/edge/store' @{ route='admin/edge/store'; csrf_token=$token; from_location_id=$locA; to_location_id=$locB; distance_km='1.25'; travel_minutes='5' }
$edges = [int](Sql "SELECT COUNT(*) FROM soslink.graph_edges WHERE from_location_id=$locA AND to_location_id=$locB")
if ($edges -lt 1) { throw 'Graph edge was not stored (Dijkstra data).' }
$page = Get-Page $admin 'admin/route'
if ($page.Content -notmatch 'UJI Lokasi A') { throw 'New location not visible on route page.' }
SqlExec "DELETE FROM soslink.graph_edges WHERE from_location_id IN ($locA,$locB) OR to_location_id IN ($locA,$locB); DELETE FROM soslink.locations WHERE id IN ($locA,$locB);"
Write-Output '[OK] Location + graph edge saved'

Write-Output '=== 4. User role + active toggle (restored afterwards) ==='
$origRole = Sql "SELECT role_id FROM soslink.users WHERE id=2"
$origActive = Sql "SELECT is_active FROM soslink.users WHERE id=2"
Post-Quiet $admin 'admin/user/role' @{ route='admin/user/role'; csrf_token=$token; id='2'; role_id='2' }
if ([int](Sql "SELECT role_id FROM soslink.users WHERE id=2") -ne 2) { throw 'Role change failed.' }
Post-Quiet $admin 'admin/user/active' @{ route='admin/user/active'; csrf_token=$token; id='2'; active='0' }
if ([int](Sql "SELECT is_active FROM soslink.users WHERE id=2") -ne 0) { throw 'Deactivation failed.' }
Post-Quiet $admin 'admin/user/role' @{ route='admin/user/role'; csrf_token=$token; id='2'; role_id=$origRole }
Post-Quiet $admin 'admin/user/active' @{ route='admin/user/active'; csrf_token=$token; id='2'; active=$origActive }
if ([int](Sql "SELECT role_id FROM soslink.users WHERE id=2") -ne [int]$origRole) { throw 'Role restore failed.' }
if ([int](Sql "SELECT is_active FROM soslink.users WHERE id=2") -ne [int]$origActive) { throw 'Active restore failed.' }
Write-Output '[OK] Role + active toggle and restore'

Write-Output '=== 5. Settings update + restore ==='
Post-Quiet $admin 'admin/settings/store' @{ route='admin/settings/store'; csrf_token=$token; setting_key='slogan'; setting_value='UJI Slogan Sementara'; setting_group='umum' }
if ((Sql "SELECT setting_value FROM soslink.settings WHERE setting_key='slogan'") -ne 'UJI Slogan Sementara') { throw 'Settings update failed.' }
Post-Quiet $admin 'admin/settings/store' @{ route='admin/settings/store'; csrf_token=$token; setting_key='slogan'; setting_value='Help Is Just One Tap Away.'; setting_group='umum' }
if ((Sql "SELECT setting_value FROM soslink.settings WHERE setting_key='slogan'") -ne 'Help Is Just One Tap Away.') { throw 'Settings restore failed.' }
Write-Output '[OK] Settings update and restore'

Write-Output '=== 6. Final cleanup ==='
SqlExec "DELETE FROM soslink.activity_logs WHERE id > $baselineLogId;"
SqlExec "DELETE FROM soslink.reports WHERE title='LAPORAN UJI COBA SISTEM';"
Write-Output '[OK] Cleanup complete'
Write-Output 'ALL ADMIN CRUD TESTS PASSED'
