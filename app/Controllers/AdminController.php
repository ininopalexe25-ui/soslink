<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\EmergencyService;
use App\Models\GraphEdge;
use App\Models\Location;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportQueue;
use App\Models\ReportStatusHistory;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\CategoryTreeService;
use App\Services\GraphPathService;
use App\Services\RegionTreeService;
use App\Services\ReportQueueService;

final class AdminController extends Controller
{
    private function adminId(): int
    {
        return (int) Auth::id();
    }

    private function viewAdmin(string $view, array $data = []): void
    {
        $data['title'] = $data['title'] ?? 'Admin';
        $this->view('admin/' . $view, $data, 'admin');
    }

    public function overview(): void
    {
        $status = Report::countByStatus();
        $attention = array_values(array_filter(
            Report::recent(10),
            static fn(array $r): bool => in_array($r['status'], ['new', 'queued', 'in_progress'], true)
        ));

        $daily = Report::countByDay(7);
        $dailyLabels = [];
        $dailyTotals = [];
        foreach ($daily as $entry) {
            $dailyLabels[] = date('d M', strtotime((string) $entry['day']));
            $dailyTotals[] = (int) $entry['total'];
        }
        $dailyChartConfig = [
            'type' => 'bar',
            'data' => [
                'labels' => $dailyLabels,
                'datasets' => [[
                    'label' => 'Laporan',
                    'data' => $dailyTotals,
                    'backgroundColor' => '#2878D4',
                    'borderRadius' => 6,
                    'maxBarThickness' => 38,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => [
                    'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
                    'x' => ['grid' => ['display' => false]],
                ],
            ],
        ];

        $this->viewAdmin('overview', [
            'title' => 'Ringkasan SOSLINK',
            'status' => $status,
            'totalReports' => Report::count(),
            'waiting' => $status['queued'],
            'processing' => $status['in_progress'],
            'totalUsers' => User::countByRole('user'),
            'attention' => array_slice($attention, 0, 5),
            'daily' => $daily,
            'dailyChart' => json_encode($dailyChartConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG),
        ]);
    }

    public function incoming(): void
    {
        $reports = array_values(array_filter(
            Report::all('', 'latest'),
            static fn(array $r): bool => in_array($r['status'], ['new', 'queued'], true)
        ));

        $this->viewAdmin('incoming', [
            'title' => 'Laporan Masuk',
            'reports' => $reports,
            'totalIncoming' => count($reports),
        ]);
    }

    /** Data bersama untuk halaman detail laporan (route khusus dan tampilan kelola). */
    private function reportDetailData(int $id): array
    {
        $selected = $id > 0 ? Report::find($id) : null;
        $history = $selected !== null ? ReportStatusHistory::byReport($id) : [];
        $mapConfig = null;

        if ($selected !== null && $selected['latitude'] !== null && $selected['longitude'] !== null) {
            $mapConfig = [
                'center' => [(float) $selected['latitude'], (float) $selected['longitude']],
                'zoom' => 15,
                'markers' => [[
                    'lat' => (float) $selected['latitude'],
                    'lng' => (float) $selected['longitude'],
                    'title' => $selected['code'] . ' - ' . $selected['title'],
                    'description' => trim(($selected['category_name'] ?? '') . ' · ' . ($selected['region_name'] ?? '')),
                ]],
            ];
        }

        return [
            'selected' => $selected,
            'history' => $history,
            'mapConfig' => $mapConfig,
        ];
    }

    public function reportDetail(): void
    {
        $id = (int) Request::get('id', 0);
        $data = $this->reportDetailData($id);

        if ($id > 0 && $data['selected'] === null) {
            Session::flash('error', 'Laporan tidak ditemukan atau bukan laporan operasional.');
        }

        $this->viewAdmin('report_detail', array_merge([
            'title' => 'Detail Laporan',
        ], $data));
    }

    public function queue(): void
    {
        $this->viewAdmin('queue', [
            'title' => 'Antrean Laporan',
            'waiting' => ReportQueue::waiting(),
            'processing' => ReportQueue::processing(),
        ]);
    }

    public function queueDequeue(): void
    {
        Csrf::validate();
        $item = ReportQueueService::dequeue($this->adminId());
        if ($item === null) {
            Session::flash('error', 'Antrean kosong atau laporan sedang diproses admin lain.');
        } else {
            Session::flash('success', 'Laporan ' . $item['code'] . ' diambil untuk diproses.');
        }
        $this->redirect('admin/queue');
    }

    public function reports(): void
    {
        $status = (string) Request::get('status', '');
        if (!in_array($status, ['new', 'queued', 'in_progress', 'resolved', 'rejected'], true)) {
            $status = '';
        }
        $sort = (string) Request::get('sort', 'latest') === 'oldest' ? 'oldest' : 'latest';

        $this->viewAdmin('reports', array_merge([
            'title' => 'Kelola Laporan',
            'reports' => Report::all($status, $sort),
            'status' => $status,
            'sort' => $sort,
        ], $this->reportDetailData((int) Request::get('id', 0))));
    }

    public function reportStatus(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        $status = (string) Request::post('status', '');
        $note = (string) Request::post('note', '');
        $allowed = ['new', 'queued', 'in_progress', 'resolved', 'rejected'];

        if ($id <= 0 || !in_array($status, $allowed, true)) {
            Session::flash('error', 'Status laporan tidak valid.');
            $this->redirect('admin/reports');
        }

        $report = Report::find($id);
        if ($report === null) {
            Session::flash('error', 'Laporan tidak ditemukan atau bukan laporan operasional.');
            $this->redirect('admin/reports');
        }

        $pdo = \App\Core\Database::connection();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            Report::updateStatus($id, $status);
            ReportStatusHistory::add($id, $this->adminId(), $report['status'], $status, $note);

            if ($status === 'queued' && ReportQueue::findByReport($id) === null) {
                ReportQueueService::enqueueReport($id);
            }
            $queue = ReportQueue::findByReport($id);
            if ($queue !== null && in_array($status, ['resolved', 'rejected'], true)) {
                ReportQueue::complete((int) $queue['id']);
            }

            ActivityLogService::record(
                $this->adminId(),
                'status',
                'report',
                $id,
                'Status ' . $report['code'] . ': ' . status_label($report['status']) . ' → ' . status_label($status),
                ['status' => $report['status']],
                ['status' => $status]
            );

            if ($ownsTransaction) {
                $pdo->commit();
            }
            Session::flash('success', 'Status laporan ' . $report['code'] . ' diperbarui.');
        } catch (\Throwable $e) {
            if ($ownsTransaction) {
                $pdo->rollBack();
            }
            Session::flash('error', 'Gagal memperbarui status laporan. Silakan coba lagi.');
        }

        $this->redirect('admin/report/detail', ['id' => $id]);
    }

    public function services(): void
    {
        $rows = \App\Core\Database::connection()->query(
            'SELECT s.*, c.name AS category_name, r.name AS region_name, l.name AS location_name
             FROM emergency_services s
             JOIN categories c ON c.id = s.category_id
             JOIN regions r ON r.id = s.region_id
             LEFT JOIN locations l ON l.id = s.location_id
             WHERE s.is_demo = 0
             ORDER BY s.is_official DESC, s.name'
        )->fetchAll();

        $this->viewAdmin('services', [
            'title' => 'Layanan Darurat',
            'services' => $rows,
            'categoryOptions' => CategoryTreeService::options(),
            'regionOptions' => RegionTreeService::options(),
            'locations' => Location::operational(),
            'treeLines' => CategoryTreeService::render(),
            'categoryFlat' => CategoryTreeService::options(),
        ]);
    }

    public function serviceStore(): void
    {
        Csrf::validate();
        $data = [
            'category_id' => Request::input('category_id'),
            'region_id' => Request::input('region_id'),
            'location_id' => Request::input('location_id'),
            'name' => Request::input('name'),
            'phone' => Request::input('phone'),
            'description' => Request::input('description'),
            'address' => Request::input('address'),
            'source_note' => Request::input('source_note'),
            'is_official' => Request::post('is_official') !== null,
        ];

        $errors = Validator::validate($data, [
            'category_id' => 'required|numeric',
            'region_id' => 'required|numeric',
            'name' => 'required|min:3|max:150',
            'phone' => 'required|min:5|max:30',
            'source_note' => 'max:255',
        ]);
        if ($errors !== []) {
            Session::flash('error', reset($errors));
            $this->redirect('admin/services');
        }

        $newId = EmergencyService::create($data);
        $after = EmergencyService::find($newId) ?? $data;
        ActivityLogService::record(
            $this->adminId(),
            'create',
            'emergency_service',
            $newId,
            'Menambah layanan ' . $data['name'],
            ['__undo_delete__' => true],
            $after
        );
        Session::flash('success', 'Layanan darurat berhasil ditambahkan.');
        $this->redirect('admin/services');
    }

    public function serviceDelete(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        $service = EmergencyService::find($id);
        if ($service === null) {
            Session::flash('error', 'Layanan tidak ditemukan.');
            $this->redirect('admin/services');
        }
        $before = $service;
        try {
            EmergencyService::delete($id);
            ActivityLogService::record($this->adminId(), 'delete', 'emergency_service', $id, 'Menghapus layanan ' . $service['name'], $before, null);
            Session::flash('success', 'Layanan berhasil dihapus.');
        } catch (\PDOException $e) {
            Session::flash('error', 'Layanan tidak dapat dihapus karena masih terhubung dengan data lain.');
        }
        $this->redirect('admin/services');
    }

    public function categoryStore(): void
    {
        Csrf::validate();
        $data = [
            'parent_id' => Request::input('parent_id'),
            'name' => Request::input('name'),
            'slug' => Request::input('slug'),
            'icon' => Request::input('icon'),
            'sort_order' => Request::input('sort_order', '0'),
        ];
        $errors = Validator::validate($data, [
            'name' => 'required|min:3|max:100',
            'slug' => 'required|min:3|max:100',
        ]);
        if ($errors !== []) {
            Session::flash('error', reset($errors));
            $this->redirect('admin/services');
        }
        if (Category::all(false) !== []) {
            foreach (Category::all(false) as $existing) {
                if ($existing['slug'] === $data['slug']) {
                    Session::flash('error', 'Slug kategori sudah digunakan.');
                    $this->redirect('admin/services');
                }
            }
        }

        $newId = Category::create($data);
        $after = Category::find($newId);
        ActivityLogService::record($this->adminId(), 'create', 'category', $newId, 'Menambah kategori ' . $data['name'], ['__undo_delete__' => true], $after);
        Session::flash('success', 'Kategori berhasil ditambahkan.');
        $this->redirect('admin/services');
    }

    public function categoryDelete(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        $category = Category::find($id);
        if ($category === null) {
            Session::flash('error', 'Kategori tidak ditemukan.');
            $this->redirect('admin/services');
        }
        $descendants = CategoryTreeService::descendantIds($id);
        if (count($descendants) > 1) {
            Session::flash('error', 'Hapus kategori anak terlebih dahulu sebelum kategori induk.');
            $this->redirect('admin/services');
        }
        $before = $category;
        try {
            Category::delete($id);
            ActivityLogService::record($this->adminId(), 'delete', 'category', $id, 'Menghapus kategori ' . $category['name'], $before, null);
            Session::flash('success', 'Kategori berhasil dihapus.');
        } catch (\PDOException $e) {
            Session::flash('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh layanan atau laporan.');
        }
        $this->redirect('admin/services');
    }

    public function locations(): void
    {
        $this->viewAdmin('locations', [
            'title' => 'Lokasi & Wilayah',
            'regions' => Region::operational(),
            'locations' => Location::operational(),
            'regionOptions' => RegionTreeService::options(),
            'regionTreeLines' => RegionTreeService::render(),
            'edges' => GraphEdge::operational(),
        ]);
    }

    public function regionStore(): void
    {
        Csrf::validate();
        $data = [
            'parent_id' => Request::input('parent_id'),
            'name' => Request::input('name'),
            'level' => Request::input('level'),
            'code' => Request::input('code'),
            'sort_order' => Request::input('sort_order', '0'),
        ];
        $errors = Validator::validate($data, [
            'name' => 'required|min:3|max:100',
            'level' => 'required|in:provinsi,kabupaten,kecamatan,kelurahan',
        ]);
        if ($errors !== []) {
            Session::flash('error', reset($errors));
            $this->redirect('admin/locations');
        }

        $newId = Region::create($data);
        ActivityLogService::record($this->adminId(), 'create', 'region', $newId, 'Menambah wilayah ' . $data['name'], ['__undo_delete__' => true], Region::find($newId));
        Session::flash('success', 'Wilayah berhasil ditambahkan.');
        $this->redirect('admin/locations');
    }

    public function regionDelete(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        $region = Region::find($id);
        if ($region === null) {
            Session::flash('error', 'Wilayah tidak ditemukan.');
            $this->redirect('admin/locations');
        }
        if (count(RegionTreeService::descendantIds($id)) > 1) {
            Session::flash('error', 'Hapus wilayah anak terlebih dahulu.');
            $this->redirect('admin/locations');
        }
        $before = $region;
        try {
            Region::delete($id);
            ActivityLogService::record($this->adminId(), 'delete', 'region', $id, 'Menghapus wilayah ' . $region['name'], $before, null);
            Session::flash('success', 'Wilayah berhasil dihapus.');
        } catch (\PDOException $e) {
            Session::flash('error', 'Wilayah tidak dapat dihapus karena masih digunakan oleh lokasi, layanan, atau laporan.');
        }
        $this->redirect('admin/locations');
    }

    public function locationStore(): void
    {
        Csrf::validate();
        $data = [
            'region_id' => Request::input('region_id'),
            'name' => Request::input('name'),
            'address' => Request::input('address'),
            'latitude' => Request::input('latitude'),
            'longitude' => Request::input('longitude'),
        ];
        $errors = Validator::validate($data, [
            'region_id' => 'required|numeric',
            'name' => 'required|min:3|max:150',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);
        if ($errors !== []) {
            Session::flash('error', reset($errors));
            $this->redirect('admin/locations');
        }
        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            Session::flash('error', 'Koordinat tidak valid.');
            $this->redirect('admin/locations');
        }

        $newId = Location::create($data);
        ActivityLogService::record($this->adminId(), 'create', 'location', $newId, 'Menambah lokasi ' . $data['name'], ['__undo_delete__' => true], Location::find($newId));
        Session::flash('success', 'Lokasi berhasil ditambahkan.');
        $this->redirect('admin/locations');
    }

    public function locationDelete(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        $location = Location::find($id);
        if ($location === null) {
            Session::flash('error', 'Lokasi tidak ditemukan.');
            $this->redirect('admin/locations');
        }
        $before = $location;
        try {
            Location::delete($id);
            ActivityLogService::record($this->adminId(), 'delete', 'location', $id, 'Menghapus lokasi ' . $location['name'], $before, null);
            Session::flash('success', 'Lokasi berhasil dihapus.');
        } catch (\PDOException $e) {
            Session::flash('error', 'Lokasi tidak dapat dihapus karena masih terhubung dengan layanan, rute, atau laporan.');
        }
        $this->redirect('admin/locations');
    }

    public function edgeStore(): void
    {
        Csrf::validate();
        $from = (int) Request::post('from_location_id', 0);
        $to = (int) Request::post('to_location_id', 0);
        $distance = (float) Request::post('distance_km', 0);
        $minutes = (int) Request::post('travel_minutes', 0);

        if ($from <= 0 || $to <= 0 || $from === $to || $distance <= 0 || $minutes <= 0) {
            Session::flash('error', 'Data jalur tidak valid.');
            $this->redirect('admin/route');
        }

        $existing = null;
        $rows = GraphEdge::operational();
        foreach ($rows as $row) {
            if ((int) $row['from_location_id'] === $from && (int) $row['to_location_id'] === $to) {
                $existing = $row;
                break;
            }
        }

        GraphEdge::create($from, $to, $distance, $minutes);
        $after = null;
        foreach (GraphEdge::operational() as $row) {
            if ((int) $row['from_location_id'] === $from && (int) $row['to_location_id'] === $to) {
                $after = $row;
                break;
            }
        }
        $newId = $after === null ? 0 : (int) $after['id'];

        ActivityLogService::record(
            $this->adminId(),
            $existing === null ? 'create' : 'update',
            'graph_edge',
            $newId,
            'Menyimpan jalur antar lokasi ' . $from . '–' . $to,
            $existing === null ? ['__undo_delete__' => true] : $existing,
            $after
        );
        Session::flash('success', 'Jalur berhasil disimpan.');
        $this->redirect('admin/route');
    }

    public function route(): void
    {
        $start = (int) Request::get('start', 0);
        $end = (int) Request::get('end', 0);
        $mode = (string) Request::get('mode', 'distance');
        $result = null;
        $searched = false;

        if ($start > 0 && $end > 0) {
            $searched = true;
            $result = GraphPathService::shortest($start, $end, $mode === 'hops' ? 'hops' : 'distance', true);
        }

        $graph = GraphPathService::build(true);
        $app = $GLOBALS['app'] ?? [];
        $mapConfig = [
            'center' => [(float) ($app['map']['lat'] ?? -6.9175), (float) ($app['map']['lng'] ?? 107.6191)],
            'zoom' => (int) ($app['map']['zoom'] ?? 12),
            'markers' => [],
        ];
        foreach (Location::operational() as $location) {
            $mapConfig['markers'][] = [
                'lat' => (float) $location['latitude'],
                'lng' => (float) $location['longitude'],
                'title' => $location['name'],
                'description' => $location['region_name'],
            ];
        }
        if ($result !== null) {
            $mapConfig['route'] = array_map(static fn(array $l): array => [
                'lat' => (float) $l['latitude'],
                'lng' => (float) $l['longitude'],
            ], $result['locations']);
        }

        $this->viewAdmin('route', [
            'title' => 'Kelola Rute',
            'locations' => Location::operational(),
            'edges' => GraphEdge::operational(),
            'nodeCount' => count($graph->nodes()),
            'edgeCount' => GraphEdge::count(),
            'start' => $start,
            'end' => $end,
            'mode' => $mode,
            'result' => $result,
            'searched' => $searched,
            'mapConfig' => $mapConfig,
        ]);
    }

    public function users(): void
    {
        $role = (string) Request::get('role', 'user');
        if (!in_array($role, ['', 'user', 'admin'], true)) {
            $role = 'user';
        }
        $search = trim((string) Request::get('q', ''));

        $this->viewAdmin('users', [
            'title' => 'Kelola Pengguna',
            'users' => User::filter($role, $search),
            'roles' => Role::all(),
            'role' => $role,
            'search' => $search,
            'totalUsers' => User::countByRole('user'),
        ]);
    }

    public function userRole(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        $roleId = (int) Request::post('role_id', 0);
        $user = User::find($id);
        $role = Role::find($roleId);
        if ($user === null || $role === null) {
            Session::flash('error', 'Pengguna atau hak akses tidak ditemukan.');
            $this->redirect('admin/users');
        }
        if ((int) $user['id'] === $this->adminId() && $role['name'] !== 'admin') {
            Session::flash('error', 'Anda tidak dapat mengubah hak akses akun sendiri.');
            $this->redirect('admin/users');
        }

        $before = ['role_id' => $user['role_id'], 'role_name' => $user['role_name']];
        User::setRole($id, $roleId);
        ActivityLogService::record($this->adminId(), 'role', 'user', $id, 'Hak akses ' . $user['name'] . ' → ' . role_label($role['name']), $before, ['role_id' => $roleId, 'role_name' => $role['name']]);
        Session::flash('success', 'Hak akses pengguna berhasil diubah.');
        $this->redirect('admin/users');
    }

    public function userActive(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        $active = (int) Request::post('active', 0) === 1 ? 1 : 0;
        $user = User::find($id);
        if ($user === null) {
            Session::flash('error', 'Pengguna tidak ditemukan.');
            $this->redirect('admin/users');
        }
        if ((int) $user['id'] === $this->adminId() && $active === 0) {
            Session::flash('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
            $this->redirect('admin/users');
        }

        $before = ['is_active' => $user['is_active']];
        User::setActive($id, $active);
        ActivityLogService::record($this->adminId(), 'active', 'user', $id, 'Status akun ' . $user['name'] . ' diperbarui', $before, ['is_active' => $active]);
        Session::flash('success', 'Status akun berhasil diperbarui.');
        $this->redirect('admin/users');
    }

    public function activity(): void
    {
        $logs = ActivityLog::recent(100);
        $stack = ActivityLogService::buildStack();

        $this->viewAdmin('activity', [
            'title' => 'Riwayat Aktivitas',
            'logs' => $logs,
            'stackSize' => $stack->count(),
            'stackPreview' => array_slice($stack->toArray(), 0, 8),
        ]);
    }

    public function undo(): void
    {
        Csrf::validate();
        try {
            $item = ActivityLogService::undo($this->adminId());
            if ($item === null) {
                Session::flash('error', 'Tidak ada tindakan yang dapat dibatalkan.');
            } else {
                Session::flash('success', 'Tindakan ' . action_label($item['action']) . ' pada ' . entity_label($item['entity_type']) . ' berhasil dibatalkan.');
            }
        } catch (\PDOException $e) {
            Session::flash('error', 'Tindakan terakhir tidak dapat dibatalkan karena masih terkait dengan data lain.');
        }
        $this->redirect('admin/activity');
    }

    public function settings(): void
    {
        $this->viewAdmin('settings', [
            'title' => 'Pengaturan',
            'settings' => Setting::all(),
        ]);
    }

    public function settingsStore(): void
    {
        Csrf::validate();
        $key = (string) Request::post('setting_key', '');
        $value = (string) Request::post('setting_value', '');
        $group = (string) Request::post('setting_group', 'umum');

        if ($key === '' || strlen($key) > 80) {
            Session::flash('error', 'Kunci pengaturan tidak valid.');
            $this->redirect('admin/settings');
        }

        $existing = null;
        foreach (Setting::all() as $row) {
            if ($row['setting_key'] === $key) {
                $existing = $row;
                break;
            }
        }

        Setting::set($key, $value, $group);
        $after = null;
        foreach (Setting::all() as $row) {
            if ($row['setting_key'] === $key) {
                $after = $row;
                break;
            }
        }
        $settingId = $after !== null ? (int) $after['id'] : ($existing !== null ? (int) $existing['id'] : 0);
        ActivityLogService::record(
            $this->adminId(),
            $existing === null ? 'create' : 'update',
            'setting',
            $settingId,
            'Memperbarui pengaturan ' . $key,
            $existing === null ? ['__undo_delete__' => true] : $existing,
            $after ?? ['setting_key' => $key, 'setting_value' => $value, 'setting_group' => $group]
        );
        Session::flash('success', 'Pengaturan berhasil disimpan.');
        $this->redirect('admin/settings');
    }
}
