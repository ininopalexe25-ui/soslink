# SOSLINK - HTTP integration test (User -> Admin)
# Run from PowerShell while PHP 8.4 server is active on 127.0.0.1:8000.
# Reporting is a protected feature, so the test logs in as the demo user first.
# Creates clearly labeled UJI test data and cleans it up at the end.

$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8000/index.php'

function Get-Csrf([object]$session, [string]$route) {
    $uri = $base + '?route=' + $route
    $page = Invoke-WebRequest -Uri $uri -UseBasicParsing -WebSession $session -TimeoutSec 15
    $match = [regex]::Match($page.Content, 'name="csrf_token" value="([a-f0-9]+)"')
    if (-not $match.Success) { throw "CSRF not found on route $route" }
    return $match.Groups[1].Value
}

function Post-Quiet([object]$session, [string]$route, [hashtable]$body) {
    $uri = $base + '?route=' + $route
    # Respons 302 diabaikan; keberhasilan diverifikasi lewat halaman berikutnya.
    Invoke-WebRequest -Uri $uri -Method Post -Body $body -UseBasicParsing -WebSession $session -TimeoutSec 15 -MaximumRedirection 0 -ErrorAction SilentlyContinue | Out-Null
}

function Assert-Ok([bool]$condition, [string]$message) {
    if (-not $condition) { throw $message }
    Write-Output "[OK] $message"
}

Write-Output '=== 1. User creates test report ==='
$user = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $user 'login'
Post-Quiet $user 'login/store' @{ route='login/store'; csrf_token=$token; email='user@soslink.local'; password='user123' }
$userDash = Invoke-WebRequest -Uri ($base + '?route=user%2Fdashboard') -UseBasicParsing -WebSession $user -TimeoutSec 15
if ($userDash.Content -notmatch 'Halo,') { throw 'User login failed.' }
$token = Get-Csrf $user 'report'
$body = @{
    route = 'report/store'
    csrf_token = $token
    category_id = '1'
    region_id = '3'
    title = 'LAPORAN UJI COBA SISTEM'
    description = 'Ini adalah laporan uji otomatis untuk memverifikasi alur aplikasi, bukan kejadian darurat nyata.'
    severity = 'high'
    reporter_name = 'Uji Otomatis'
    reporter_phone = '0000'
    address_text = 'Jl. Uji Coba'
    latitude = '-6.9000000'
    longitude = '107.6100000'
}
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$baselineLogId = [int]((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT COALESCE(MAX(id),0) FROM soslink.activity_logs;") | Select-Object -First 1)
& $mysql -u root -h 127.0.0.1 -P 3306 -e "DELETE FROM soslink.reports WHERE title='LAPORAN UJI COBA SISTEM';" | Out-Null
$baselineReports = [int]((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT COUNT(*) FROM soslink.reports WHERE is_demo=0;") | Select-Object -First 1)
$baselineWaiting = [int]((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT COUNT(*) FROM soslink.report_queue q JOIN soslink.reports rp ON rp.id=q.report_id WHERE q.status='waiting' AND rp.is_demo=0;") | Select-Object -First 1)

$invalidBody = $body.Clone()
$invalidBody['title'] = 'LAPORAN UJI KOORDINAT TIDAK VALID'
$invalidBody['latitude'] = '200'
Post-Quiet $user 'report/store' $invalidBody
$afterInvalid = [int]((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT COUNT(*) FROM soslink.reports WHERE is_demo=0;") | Select-Object -First 1)
Assert-Ok ($afterInvalid -eq $baselineReports) 'Invalid coordinates are rejected before saving the report'
$invalidForm = Invoke-WebRequest -Uri ($base + '?route=report') -UseBasicParsing -WebSession $user -TimeoutSec 15
Assert-Ok ($invalidForm.Content -match 'Koordinat di luar rentang yang valid') 'Invalid coordinate message is shown to the user'

$token = Get-Csrf $user 'report'
Post-Quiet $user 'report/store' $body
$afterReports = [int]((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT COUNT(*) FROM soslink.reports WHERE is_demo=0;") | Select-Object -First 1)
$afterWaiting = [int]((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT COUNT(*) FROM soslink.report_queue q JOIN soslink.reports rp ON rp.id=q.report_id WHERE q.status='waiting' AND rp.is_demo=0;") | Select-Object -First 1)
Assert-Ok ($afterReports -eq ($baselineReports + 1)) 'Laporan baru count increases by one after submission'
Assert-Ok ($afterWaiting -eq ($baselineWaiting + 1)) 'Menunggu diproses count increases by one after submission'
$codeOut = & $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT code FROM soslink.reports WHERE title='LAPORAN UJI COBA SISTEM' ORDER BY id DESC LIMIT 1"
$code = ($codeOut | Select-Object -First 1)
if (-not $code) { throw 'Test report was not stored in database.' }
$track = Invoke-WebRequest -Uri ($base + '?route=report%2Ftrack&code=' + $code) -UseBasicParsing -WebSession $user -TimeoutSec 15
if ($track.Content -notmatch [regex]::Escape($code)) { throw 'Tracking page does not show the code.' }
Write-Output "[OK] Test report created: $code"
$storedCoords = & $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT CONCAT(latitude,'|',longitude) FROM soslink.reports WHERE code='$code';" | Select-Object -First 1
Assert-Ok ($storedCoords -eq '-6.9000000|107.6100000') 'Validated coordinates are stored with the report'

Write-Output '=== 2. Admin login ==='
$admin = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$token = Get-Csrf $admin 'login/admin'
Post-Quiet $admin 'login/admin/store' @{ route='login/admin/store'; csrf_token=$token; password='admin123' }
$dash = Invoke-WebRequest -Uri ($base + '?route=admin%2Foverview') -UseBasicParsing -WebSession $admin -TimeoutSec 15
if ($dash.Content -notmatch 'Ringkasan SOSLINK') { throw 'Admin login failed.' }
Write-Output '[OK] Admin login successful'

Write-Output '=== 2b. Real report is visible and dashboard cards drill down ==='
$incoming = Invoke-WebRequest -Uri ($base + '?route=admin%2Fincoming') -UseBasicParsing -WebSession $admin -TimeoutSec 15
Assert-Ok ($incoming.Content -match [regex]::Escape($code)) 'User report appears on Admin Laporan Masuk'
Assert-Ok ($incoming.Content -match 'Uji Otomatis') 'Reporter identity appears on Laporan Masuk'
Assert-Ok ($incoming.Content -match 'Jl\. Uji Coba') 'Report location appears on Laporan Masuk'
Assert-Ok ($incoming.Content -match 'Ini adalah laporan uji otomatis') 'Report description appears on Laporan Masuk'
Assert-Ok ($incoming.Content -match 'Tinggi') 'Report priority appears on Laporan Masuk'
Assert-Ok ($incoming.Content -notmatch 'DEMO-2026') 'Demo reports are absent from Laporan Masuk'

Assert-Ok (((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT is_demo FROM soslink.reports WHERE code='$code';") | Select-Object -First 1) -eq '0') 'Submitted report is flagged as operational, not demo'

$cardDash = Invoke-WebRequest -Uri ($base + '?route=admin%2Foverview') -UseBasicParsing -WebSession $admin -TimeoutSec 15
Assert-Ok ($cardDash.Content -match 'status=queued') 'Menunggu diproses card links to queued reports'
Assert-Ok ($cardDash.Content -match 'role=user') 'Pengguna terdaftar card links to User management'
Assert-Ok ($cardDash.Content -match 'sort=latest') 'Laporan baru card links to latest reports'
Assert-Ok ($cardDash.Content -match ('(?s)<div class="stat-value">' + $afterWaiting + '</div>\s*<div class="stat-label">Menunggu diproses</div>')) 'Menunggu diproses card matches the database count'
Assert-Ok ($cardDash.Content -match ('(?s)<div class="stat-value">' + $afterReports + '</div>\s*<div class="stat-label">Laporan baru</div>')) 'Laporan baru card matches the database count'
Assert-Ok ($cardDash.Content -notmatch 'DEMO-2026') 'Demo reports are absent from dashboard attention list'

$reportIdRaw = (& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT id FROM soslink.reports WHERE code='$code';") | Select-Object -First 1
$reportId = [int]$reportIdRaw
$detail = Invoke-WebRequest -Uri ($base + '?route=admin%2Freport%2Fdetail&id=' + $reportId) -UseBasicParsing -WebSession $admin -TimeoutSec 15
Assert-Ok ($detail.Content -match [regex]::Escape($code)) 'Report detail page opens by code'
Assert-Ok ($detail.Content -match 'Uji Otomatis') 'Report detail shows reporter'
Assert-Ok ($detail.Content -match 'Riwayat Perubahan Status') 'Report detail shows status history'
Assert-Ok ($detail.Content -match 'Lokasi Kejadian') 'Report detail shows map panel for coordinates'

Write-Output '=== 3. Queue priority (Tinggi for high severity) ==='
$queue = Invoke-WebRequest -Uri ($base + '?route=admin%2Fqueue') -UseBasicParsing -WebSession $admin -TimeoutSec 15
if ($queue.Content -notmatch [regex]::Escape($code)) { throw 'Test report missing from queue.' }
if ($queue.Content -notmatch 'Tinggi') { throw 'High severity is not labeled Tinggi.' }
Write-Output '[OK] Report queued with urgensi Tinggi'

Write-Output '=== 4. Admin dequeues report ==='
# Pastikan antrean uji yang diambil adalah laporan uji ini, bukan laporan warga lain.
& $mysql -u root -h 127.0.0.1 -P 3306 -e "UPDATE soslink.report_queue SET priority=1 WHERE report_id=$reportId;" | Out-Null
$dequeuedId = (& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT report_id FROM soslink.report_queue WHERE status='waiting' ORDER BY priority, enqueued_at LIMIT 1;") | Select-Object -First 1
Assert-Ok ([int]$dequeuedId -eq $reportId) 'Dequeue targets the submitted test report'
$token = Get-Csrf $admin 'admin/queue'
Post-Quiet $admin 'admin/queue/dequeue' @{ route='admin/queue/dequeue'; csrf_token=$token }
$processingDetail = Invoke-WebRequest -Uri ($base + '?route=admin%2Freport%2Fdetail&id=' + $reportId) -UseBasicParsing -WebSession $admin -TimeoutSec 15
Assert-Ok ($processingDetail.Content -match 'Diproses') 'Dequeue successful, status is Diproses'
Assert-Ok ($processingDetail.Content -match 'Diambil dari antrean') 'Dequeue is recorded in status history'

Write-Output '=== 5. Change status to resolved ==='
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$idOut = & $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT id FROM soslink.reports WHERE code='$code'"
$reportId = [int]($idOut | Select-Object -First 1)
$token = Get-Csrf $admin 'admin/report/detail'
Post-Quiet $admin 'admin/report/status' @{
    route = 'admin/report/status'
    csrf_token = $token
    id = $reportId
    status = 'resolved'
    note = 'Verifikasi otomatis oleh skrip uji.'
}
Assert-Ok (((& $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SELECT status FROM soslink.reports WHERE id=$reportId;") | Select-Object -First 1) -eq 'resolved') 'Status changed to resolved in database'
$detailAfter = Invoke-WebRequest -Uri ($base + '?route=admin%2Freport%2Fdetail&id=' + $reportId) -UseBasicParsing -WebSession $admin -TimeoutSec 15
Assert-Ok ($detailAfter.Content -match 'Selesai') 'Resolved status is shown on detail page'
Assert-Ok ($detailAfter.Content -match 'Verifikasi otomatis oleh skrip uji\.') 'Status history records the admin note'

Write-Output '=== 6. Create test service then undo (Stack) ==='
$token = Get-Csrf $admin 'admin/services'
Post-Quiet $admin 'admin/service/store' @{
    route = 'admin/service/store'
    csrf_token = $token
    name = 'LAYANAN UJI COBA (hapus setelah uji)'
    phone = '000-UJI'
    category_id = '1'
    region_id = '2'
    description = 'Data uji otomatis, bukan nomor resmi.'
    source_note = 'Data uji otomatis.'
}
$services = Invoke-WebRequest -Uri ($base + '?route=admin%2Fservices') -UseBasicParsing -WebSession $admin -TimeoutSec 15
if ($services.Content -notmatch 'LAYANAN UJI COBA') { throw 'Test service not shown.' }
$token = Get-Csrf $admin 'admin/activity'
Post-Quiet $admin 'admin/undo' @{ route='admin/undo'; csrf_token=$token }
$services2 = Invoke-WebRequest -Uri ($base + '?route=admin%2Fservices') -UseBasicParsing -WebSession $admin -TimeoutSec 15
if ($services2.Content -match 'LAYANAN UJI COBA') { throw 'Undo failed: test service still exists.' }
Write-Output '[OK] Create + undo successful (LIFO Stack)'

Write-Output '=== 7. Clean up test data ==='
if ($dequeuedId) {
    & $mysql -u root -h 127.0.0.1 -P 3306 -e "UPDATE soslink.reports SET status='queued' WHERE id=$dequeuedId; UPDATE soslink.report_queue SET status='waiting', dequeued_at=NULL, admin_id=NULL WHERE report_id=$dequeuedId; DELETE FROM soslink.report_status_history WHERE report_id=$dequeuedId AND note='Diambil dari antrean oleh admin.';" | Out-Null
}
& $mysql -u root -h 127.0.0.1 -P 3306 -e "DELETE FROM soslink.reports WHERE code='$code'; DELETE FROM soslink.reports WHERE title='LAPORAN UJI KOORDINAT TIDAK VALID'; DELETE FROM soslink.activity_logs WHERE id > $baselineLogId;" | Out-Null
Write-Output '[OK] Test data cleaned up'
Write-Output 'ALL HTTP INTEGRATION TESTS PASSED'
