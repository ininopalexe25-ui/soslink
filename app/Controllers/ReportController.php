<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Location;
use App\Models\Region;
use App\Models\Report;
use App\Services\ReportQueueService;

final class ReportController extends Controller
{
    /** Koordinat hanya disimpan bila lengkap dan berada pada rentang yang valid. */
    private function coordinateErrors(array $data): array
    {
        $latitude = trim((string) ($data['latitude'] ?? ''));
        $longitude = trim((string) ($data['longitude'] ?? ''));
        $errors = [];

        if ($latitude === '' && $longitude === '') {
            return $errors;
        }
        if ($latitude === '' || $longitude === '') {
            $errors['latitude'] = 'Latitude dan longitude harus diisi berpasangan.';
            return $errors;
        }
        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            $errors['latitude'] = 'Koordinat harus berupa angka.';
            return $errors;
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $errors['latitude'] = 'Koordinat di luar rentang yang valid.';
        }

        return $errors;
    }

    public function store(): void
    {
        Csrf::validate();

        $data = [
            'user_id' => Auth::id(),
            'category_id' => Request::input('category_id'),
            'region_id' => Request::input('region_id'),
            'location_id' => Request::input('location_id'),
            'title' => Request::input('title'),
            'description' => Request::input('description'),
            'severity' => Request::input('severity'),
            'reporter_name' => Request::input('reporter_name'),
            'reporter_phone' => Request::input('reporter_phone'),
            'latitude' => Request::input('latitude'),
            'longitude' => Request::input('longitude'),
            'address_text' => Request::input('address_text'),
            'region_manual' => Request::input('region_manual', '0'),
            'detected_province' => Request::input('detected_province'),
            'detected_city' => Request::input('detected_city'),
            'detected_district' => Request::input('detected_district'),
            'detected_village' => Request::input('detected_village'),
        ];

        $coordinateErrors = $this->coordinateErrors($data);
        $lat = null;
        $lng = null;
        if ($coordinateErrors === [] && trim((string) $data['latitude']) !== '' && trim((string) $data['longitude']) !== '') {
            $lat = (float) $data['latitude'];
            $lng = (float) $data['longitude'];
        }

        $nearest = null;
        if ($lat !== null && $lng !== null) {
            $nearest = Location::nearestOperational($lat, $lng);
        }

        $regionManual = $data['region_manual'] === '1';
        $selectedRegionId = is_numeric((string) $data['region_id']) ? (int) $data['region_id'] : 0;
        $selectedRegion = $selectedRegionId > 0 ? Region::find($selectedRegionId) : null;
        $selectedIsOperational = $selectedRegion !== null && (int) ($selectedRegion['is_demo'] ?? 0) !== 1;

        $region = null;
        $hasOperationalRegion = false;

        // A. Jika pengguna secara eksplisit memilih wilayah manual di dropdown, hormati pilihannya.
        if ($regionManual && $selectedIsOperational) {
            $region = $selectedRegion;
            $hasOperationalRegion = true;
        }

        // B. Jika bukan pilihan manual, prioritaskan wilayah aktual dari peta/GPS/alamat.
        if (!$hasOperationalRegion) {
            $detectedParts = [
                'provinsi' => Region::cleanPart((string) $data['detected_province']),
                'kabupaten' => Region::cleanPart((string) $data['detected_city']),
                'kecamatan' => Region::cleanPart((string) $data['detected_district']),
                'kelurahan' => Region::cleanPart((string) $data['detected_village']),
            ];

            $hasDetected = static function (array $parts): bool {
                foreach (['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'] as $level) {
                    if (($parts[$level] ?? '') !== '') {
                        return true;
                    }
                }
                return false;
            };

            // 1. Jika browser belum mengirim nama wilayah tetapi koordinat ada, reverse-geocode di server.
            if (!$hasDetected($detectedParts) && $lat !== null && $lng !== null) {
                $geo = Region::reverseGeocodeCoordinates($lat, $lng);
                if ($geo !== []) {
                    foreach (['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'] as $level) {
                        $detectedParts[$level] = (string) ($geo[$level] ?? '');
                    }
                    if (trim((string) $data['address_text']) === '' && !empty($geo['display_name'])) {
                        $data['address_text'] = (string) $geo['display_name'];
                    }
                }
            }

            // 2. Fallback offline: ekstrak hierarki wilayah Indonesia dari teks alamat lengkap.
            if (!$hasDetected($detectedParts) && trim((string) $data['address_text']) !== '') {
                $parsed = Region::parseFromAddressText((string) $data['address_text']);
                if (!empty($parsed['matched_region_id'])) {
                    $matched = Region::find((int) $parsed['matched_region_id']);
                    if ($matched !== null && (int) ($matched['is_demo'] ?? 0) !== 1) {
                        $region = $matched;
                        $data['region_id'] = (string) $matched['id'];
                        $hasOperationalRegion = true;
                    }
                } elseif ($parsed !== []) {
                    foreach (['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'] as $level) {
                        $detectedParts[$level] = (string) ($parsed[$level] ?? '');
                    }
                }
            }

            // 3. Temukan atau daftarkan otomatis hierarki wilayah dari peta ke tabel regions.
            if (!$hasOperationalRegion && $hasDetected($detectedParts)) {
                $resolved = Region::resolveFromHierarchy($detectedParts);
                if ($resolved !== null) {
                    $region = $resolved;
                    $data['region_id'] = (string) $resolved['id'];
                    $hasOperationalRegion = true;
                }
            }
        }

        // C. Fallback ke pilihan dropdown region_id bila tersedia & operasional.
        if (!$hasOperationalRegion && $selectedIsOperational) {
            $region = $selectedRegion;
            $data['region_id'] = (string) $selectedRegion['id'];
            $hasOperationalRegion = true;
        }

        // D. Fallback ke fasilitas terdekat hanya dalam radius wajar (<= 20 km).
        if (!$hasOperationalRegion && $nearest !== null && ((float) ($nearest['distance_km'] ?? 9999)) <= 20.0) {
            $candidate = Region::find((int) $nearest['region_id']);
            if ($candidate !== null && (int) ($candidate['is_demo'] ?? 0) !== 1) {
                $region = $candidate;
                $data['region_id'] = (string) $candidate['id'];
                $hasOperationalRegion = true;
            }
        }

        // Kaitkan fasilitas terdekat hanya jika benar-benar di wilayah yang sama & radius <= 20 km.
        if ($hasOperationalRegion
            && $nearest !== null
            && ((float) ($nearest['distance_km'] ?? 9999)) <= 20.0
            && (int) $nearest['region_id'] === (int) $region['id']
            && ($data['location_id'] === '' || $data['location_id'] === null)) {
            $data['location_id'] = (string) $nearest['id'];
        }

        $errors = Validator::validate($data, [
            'category_id' => 'required|numeric',
            'title' => 'required|min:5|max:150',
            'description' => 'required|min:10',
            'severity' => 'required|in:low,medium,high,critical',
        ]);
        if (!$hasOperationalRegion || !is_numeric((string) ($data['region_id'] ?? '')) || (int) $data['region_id'] <= 0) {
            $errors['region_id'] = 'Wilayah belum terdeteksi. Aktifkan GPS, klik titik pada peta, atau pilih wilayah secara manual.';
        }
        $errors = array_merge($errors, $coordinateErrors);
        if ($errors !== []) {
            if ($coordinateErrors !== []) {
                $data['latitude'] = '';
                $data['longitude'] = '';
            }
            Session::flash('error', reset($errors));
            Session::set('_old', $data);
            $this->redirect('report');
        }

        $data['latitude'] = $lat !== null ? (string) $lat : null;
        $data['longitude'] = $lng !== null ? (string) $lng : null;

        try {
            $created = Report::create($data);
            ReportQueueService::enqueueReport($created['id']);
        } catch (\Throwable $e) {
            Session::flash('error', 'Laporan gagal dikirim. Periksa koneksi data lalu coba lagi.');
            Session::set('_old', $data);
            $this->redirect('report');
        }

        Session::flash('success', 'Laporan berhasil dikirim. Simpan kode lacak Anda.');
        $this->redirect('report/track', ['code' => $created['code']]);
    }

    public function track(): void
    {
        $code = (string) Request::get('code', '');
        $report = $code !== '' ? Report::findByCode($code) : null;
        $this->view('guest/track', [
            'title' => 'Lacak Laporan',
            'code' => $code,
            'report' => $report,
        ], $this->appLayout());
    }
}
