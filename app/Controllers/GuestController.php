<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Models\EmergencyContact;
use App\Models\EmergencyService;
use App\Models\FavoriteService;
use App\Models\Location;
use App\Services\CategoryTreeService;
use App\Services\GraphPathService;
use App\Services\RegionTreeService;

final class GuestController extends Controller
{
    public function home(): void
    {
        $app = $GLOBALS['app'] ?? [];
        $this->view('guest/home', [
            'title' => 'Beranda',
            'contacts' => EmergencyContact::globalContacts(),
            'serviceCount' => EmergencyService::count(),
            'slogan' => $app['slogan'] ?? 'Help Is Just One Tap Away.',
        ]);
    }

    public function services(): void
    {
        $categoryId = (int) Request::get('category_id', 0);
        $regionId = (int) Request::get('region_id', 0);
        $search = (string) Request::get('q', '');

        $categoryIds = $categoryId > 0 ? CategoryTreeService::descendantIds($categoryId) : [];
        $regionIds = $regionId > 0 ? RegionTreeService::descendantIds($regionId) : [];

        $services = EmergencyService::all($categoryIds, $regionIds, $search);
        $favorites = [];
        if (\App\Core\Auth::check()) {
            foreach (FavoriteService::byUser((int) \App\Core\Auth::id()) as $favorite) {
                $favorites[(int) $favorite['id']] = true;
            }
        }

        $this->view('guest/services', [
            'title' => 'Layanan Darurat',
            'services' => $services,
            'categoryOptions' => CategoryTreeService::options(),
            'regionOptions' => RegionTreeService::options(),
            'categoryId' => $categoryId,
            'regionId' => $regionId,
            'search' => $search,
            'favorites' => $favorites,
        ]);
    }

    public function map(): void
    {
        $services = EmergencyService::all();
        $locations = Location::operational();
        $markers = [];
        $seenLocationIds = [];

        foreach ($services as $service) {
            if ($service['latitude'] === null || $service['longitude'] === null) {
                continue;
            }
            $locId = $service['location_id'] !== null ? (int) $service['location_id'] : null;
            if ($locId !== null) {
                $seenLocationIds[$locId] = true;
            }
            $markers[] = [
                'location_id' => $locId,
                'lat' => (float) $service['latitude'],
                'lng' => (float) $service['longitude'],
                'title' => $service['name'],
                'phone' => $service['phone'],
                'category' => $service['category_name'],
                'address' => $service['address'] ?? '',
                'description' => $service['category_name'] . ' · ' . $service['region_name'],
            ];
        }

        foreach ($locations as $loc) {
            $locId = (int) $loc['id'];
            if (isset($seenLocationIds[$locId]) || $loc['latitude'] === null || $loc['longitude'] === null) {
                continue;
            }
            $markers[] = [
                'location_id' => $locId,
                'lat' => (float) $loc['latitude'],
                'lng' => (float) $loc['longitude'],
                'title' => $loc['name'],
                'phone' => null,
                'category' => 'Titik Jalur',
                'address' => $loc['address'] ?? '',
                'description' => 'Titik jaringan · ' . $loc['region_name'],
            ];
        }

        $edgeRows = \App\Core\Database::connection()->query(
            'SELECT f.latitude AS from_lat, f.longitude AS from_lng, t.latitude AS to_lat, t.longitude AS to_lng
             FROM graph_edges e
             JOIN locations f ON f.id = e.from_location_id
             JOIN locations t ON t.id = e.to_location_id
             WHERE f.is_demo = 0 AND t.is_demo = 0 AND e.from_location_id < e.to_location_id'
        )->fetchAll();
        $edges = [];
        foreach ($edgeRows as $edge) {
            $edges[] = [
                [(float) $edge['from_lat'], (float) $edge['from_lng']],
                [(float) $edge['to_lat'], (float) $edge['to_lng']],
            ];
        }

        $app = $GLOBALS['app'] ?? [];
        $defaultCenter = $markers !== []
            ? [(float) $markers[0]['lat'], (float) $markers[0]['lng']]
            : [(float) ($app['map']['lat'] ?? -7.3164), (float) ($app['map']['lng'] ?? 112.7327)];

        $mapConfig = [
            'center' => $defaultCenter,
            'zoom' => 14,
            'markers' => $markers,
            'edges' => $edges,
        ];

        $this->view('guest/map', [
            'title' => 'Peta Layanan Terdekat',
            'mapConfig' => $mapConfig,
            'locations' => $locations,
        ], $this->appLayout());
    }

    public function mapRoute(): void
    {
        Csrf::validate();
        $startRaw = trim((string) Request::post('start', ''));
        $end = (int) Request::post('end', 0);
        $mode = (string) Request::post('mode', 'distance');
        $modeKey = $mode === 'hops' ? 'hops' : 'distance';

        if ($end <= 0) {
            $this->json(['ok' => false, 'message' => 'Pilih lokasi tujuan terlebih dahulu.'], 422);
        }

        $gpsPoint = null;
        $gpsDistanceKm = 0.0;
        $gpsMinutes = 0;

        if ($startRaw === 'gps') {
            $lat = filter_var(Request::post('start_lat', ''), FILTER_VALIDATE_FLOAT);
            $lng = filter_var(Request::post('start_lng', ''), FILTER_VALIDATE_FLOAT);
            if ($lat === false || $lng === false) {
                $this->json(['ok' => false, 'message' => 'Koordinat GPS belum aktif. Klik "Gunakan Lokasi Saya" terlebih dahulu.'], 422);
            }
            $nearest = Location::nearestOperational((float) $lat, (float) $lng);
            if ($nearest === null) {
                $this->json(['ok' => false, 'message' => 'Belum ada titik operasional di sekitar Anda.'], 404);
            }
            $start = (int) $nearest['id'];
            $gpsDistanceKm = round((float) ($nearest['distance_km'] ?? 0.0), 2);
            $gpsMinutes = (int) max(1, round(($gpsDistanceKm / 30.0) * 60.0));
            $gpsPoint = ['lat' => (float) $lat, 'lng' => (float) $lng, 'name' => 'Posisi Anda (GPS)', 'is_gps' => true];
        } else {
            $start = (int) $startRaw;
        }

        if ($start <= 0) {
            $this->json(['ok' => false, 'message' => 'Pilih lokasi asal terlebih dahulu.'], 422);
        }

        if ($start === $end) {
            if ($gpsPoint !== null) {
                $destLoc = Location::find($end);
                if ($destLoc === null) {
                    $this->json(['ok' => false, 'message' => 'Lokasi tujuan tidak ditemukan.'], 404);
                }
                $this->json([
                    'ok' => true,
                    'route' => [
                        $gpsPoint,
                        ['lat' => (float) $destLoc['latitude'], 'lng' => (float) $destLoc['longitude'], 'name' => $destLoc['name']],
                    ],
                    'distance' => number_format($gpsDistanceKm, 2, '.', ''),
                    'estimated_minutes' => $gpsMinutes,
                    'hops' => 1,
                    'mode' => $modeKey,
                ]);
            }
            $this->json(['ok' => false, 'message' => 'Lokasi asal dan tujuan tidak boleh sama.'], 422);
        }

        $result = GraphPathService::shortest($start, $end, $modeKey, true);
        if ($result === null) {
            $result = GraphPathService::shortest($start, $end, $modeKey, false);
        }
        if ($result === null) {
            $this->json(['ok' => false, 'message' => 'Rute tidak ditemukan antara lokasi yang dipilih.'], 404);
        }

        $route = [];
        if ($gpsPoint !== null) {
            $route[] = $gpsPoint;
        }
        foreach ($result['locations'] as $location) {
            $route[] = [
                'lat' => (float) $location['latitude'],
                'lng' => (float) $location['longitude'],
                'name' => $location['name'],
            ];
        }

        $totalDistance = $result['distance'] === null ? null : ((float) $result['distance'] + $gpsDistanceKm);
        $totalMinutes = ($result['travel_minutes'] ?? null) !== null ? ((int) $result['travel_minutes'] + $gpsMinutes) : ($gpsMinutes > 0 ? $gpsMinutes : null);
        $hops = (int) $result['hops'] + ($gpsPoint !== null ? 1 : 0);

        $this->json([
            'ok' => true,
            'route' => $route,
            'distance' => $totalDistance === null ? null : number_format($totalDistance, 2, '.', ''),
            'estimated_minutes' => $totalMinutes,
            'hops' => $hops,
            'mode' => $result['mode'],
        ]);
    }

    public function report(): void
    {
        $app = $GLOBALS['app'] ?? [];
        $regionOptions = RegionTreeService::options();
        $defaultRegionId = 0;
        $regionOrder = ['kelurahan', 'kecamatan', 'kabupaten', 'provinsi'];
        foreach ($regionOrder as $level) {
            foreach ($regionOptions as $option) {
                if (($option['level'] ?? '') === $level) {
                    $defaultRegionId = (int) $option['id'];
                    break 2;
                }
            }
        }
        if ($defaultRegionId === 0 && $regionOptions !== []) {
            $defaultRegionId = (int) ($regionOptions[0]['id'] ?? 0);
        }

        $this->view('guest/report', [
            'title' => 'Buat Laporan Darurat',
            'categoryOptions' => CategoryTreeService::options(),
            'regionOptions' => $regionOptions,
            'defaultRegionId' => $defaultRegionId,
            'mapConfig' => [
                'center' => [(float) ($app['map']['lat'] ?? -6.9175), (float) ($app['map']['lng'] ?? 107.6191)],
                'zoom' => (int) ($app['map']['zoom'] ?? 12),
                'markers' => [],
                'clickToSet' => true,
            ],
        ], $this->appLayout());
    }

    public function how(): void
    {
        $this->view('guest/how_it_works', ['title' => 'Cara Kerja']);
    }

    public function about(): void
    {
        $this->view('guest/about', ['title' => 'Tentang SOSLINK']);
    }
}
