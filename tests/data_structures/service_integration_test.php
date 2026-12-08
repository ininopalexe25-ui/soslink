<?php
declare(strict_types=1);

require __DIR__ . '/../assert.php';
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\DataStructures\Stack;
use App\DataStructures\Queue;
use App\DataStructures\LinkedList;
use App\Services\CategoryTreeService;
use App\Services\RegionTreeService;
use App\Services\GraphPathService;
use App\Services\ActivityLogService;
use App\Services\ContactListService;
use App\Models\EmergencyContact;

echo "=== Integrasi struktur data dengan database ===\n";

// Tree + Rekursi
$categoryTree = CategoryTreeService::tree();
check(count($categoryTree) >= 4, 'Tree kategori memiliki minimal 4 akar');
$categoryOptions = CategoryTreeService::options();
check(count($categoryOptions) === count(\App\Models\Category::operational()), 'Opsi kategori sama dengan jumlah kategori operasional');
$demoCategoryLabels = array_filter($categoryOptions, static function (array $option): bool {
    return is_demo_record($option['label']);
});
check($demoCategoryLabels === [], 'Opsi kategori tidak memuat kategori demonstrasi');
$medisIds = CategoryTreeService::descendantIds(1);
check(in_array(2, $medisIds, true) && in_array(3, $medisIds, true) && in_array(4, $medisIds, true), 'Descendant kategori Medis mencakup Ambulans/RS/Puskesmas');
check(CategoryTreeService::path(2)[0]['name'] === 'Medis', 'Path kategori Ambulans diawali Medis');

$regionTree = RegionTreeService::tree();
check(count($regionTree) >= 1, 'Tree wilayah memiliki minimal satu akar provinsi');
$bandungIds = RegionTreeService::descendantIds(2);
check(count($bandungIds) >= 4, 'Keturunan Kota Bandung mencakup kecamatan');
check(in_array(3, $bandungIds, true) && in_array(4, $bandungIds, true) && in_array(5, $bandungIds, true), 'Keturunan Kota Bandung mencakup Coblong, Cidadap, dan Bandung Kulon');
$demoRegionRows = \App\Core\Database::connection()->query("SELECT id FROM regions WHERE code LIKE 'DEMO-%'")->fetchAll();
foreach ($demoRegionRows as $row) {
    check(in_array((int) $row['id'], $bandungIds, true), 'Wilayah DEMO mengikuti hierarki Kota Bandung');
}

// Graph — Dijkstra dari lokasi 1 ke lokasi 5
$route = GraphPathService::shortest(1, 5, 'distance');
check($route !== null, 'Rute 1 → 5 ditemukan');
check(count($route['path']) >= 3, 'Jalur Dijkstra memiliki minimal 3 simpul');
check($route['locations'] !== [], 'Detail lokasi jalur tersedia');
check(abs((float) $route['distance'] - 6.50) < 0.01, 'Jarak terpendek 1-4-5 = 6.5 km');

$bfs = GraphPathService::shortest(1, 5, 'hops');
check($bfs !== null && $bfs['hops'] > 0, 'Rute BFS ditemukan');

// Queue — prioritas laporan
check(\App\Services\ReportQueueService::priorityFor('critical') === 1, 'Prioritas critical = 1');
check(\App\Services\ReportQueueService::priorityFor('high') === 2, 'Prioritas high = 2');
check(\App\Services\ReportQueueService::priorityFor('medium') === 3, 'Prioritas medium = 3');
check(\App\Services\ReportQueueService::priorityFor('low') === 4, 'Prioritas low = 4');

$queue = new Queue();
$queue->enqueue('kritikal', 1);
$queue->enqueue('biasa', 4);
$queue->enqueue('tinggi', 2);
check($queue->toArray() === ['kritikal', 'tinggi', 'biasa'], 'Queue urut berdasarkan prioritas');

// Stack — histori aktivitas
$stack = ActivityLogService::buildStack();
check($stack instanceof Stack, 'BuildStack mengembalikan objek Stack');

// LinkedList — kontak global + pribadi
$merged = ContactListService::merged(2);
check($merged !== [], 'Daftar kontak pengguna demo tidak kosong');
check(count(EmergencyContact::globalContacts()) === 4, 'Kontak global = 4');
$list = new LinkedList();
foreach ($merged as $contact) {
    $list->append($contact);
}
check($list->count() === count($merged), 'LinkedList menampung semua kontak');

echo "Semua uji integrasi struktur data lolos.\n";
