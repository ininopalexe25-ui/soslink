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
        $markers = [];
        foreach ($services as $service) {
            if ($service['latitude'] === null || $service['longitude'] === null) {
                continue;
            }
            $markers[] = [
                'lat' => (float) $service['latitude'],
                'lng' => (float) $service['longitude'],
                'title' => $service['name'],
                'phone' => $service['phone'],
                'description' => $service['category_name'] . ' · ' . $service['region_name'],
            ];
        }

        $app = $GLOBALS['app'] ?? [];
        $mapConfig = [
            'center' => [(float) ($app['map']['lat'] ?? -6.9175), (float) ($app['map']['lng'] ?? 107.6191)],
            'zoom' => (int) ($app['map']['zoom'] ?? 12),
            'markers' => $markers,
        ];

        $this->view('guest/map', [
            'title' => 'Peta Layanan Terdekat',
            'mapConfig' => $mapConfig,
            'locations' => Location::operational(),
        ], $this->appLayout());
    }

    public function mapRoute(): void
    {
        Csrf::validate();
        $start = (int) Request::post('start', 0);
        $end = (int) Request::post('end', 0);
        $mode = (string) Request::post('mode', 'distance');

        $result = GraphPathService::shortest($start, $end, $mode === 'hops' ? 'hops' : 'distance');
        if ($result === null) {
            $this->json(['ok' => false, 'message' => 'Rute tidak ditemukan.'], 404);
        }

        $route = [];
        foreach ($result['locations'] as $location) {
            $route[] = [
                'lat' => (float) $location['latitude'],
                'lng' => (float) $location['longitude'],
                'name' => $location['name'],
            ];
        }

        $this->json([
            'ok' => true,
            'route' => $route,
            'distance' => $result['distance'] === null ? null : number_format((float) $result['distance'], 2, '.', ''),
            'hops' => $result['hops'],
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
