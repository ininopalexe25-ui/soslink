<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Region
{
    private const INDONESIAN_PROVINCES = [
        'aceh', 'nanggroe aceh darussalam', 'sumatera utara', 'sumatera barat', 'riau',
        'kepulauan riau', 'jambi', 'sumatera selatan', 'kepulauan bangka belitung', 'bangka belitung',
        'bengkulu', 'lampung', 'dki jakarta', 'jakarta', 'jawa barat', 'banten', 'jawa tengah',
        'di yogyakarta', 'yogyakarta', 'jawa timur', 'bali', 'nusa tenggara barat',
        'nusa tenggara timur', 'kalimantan barat', 'kalimantan tengah', 'kalimantan selatan',
        'kalimantan timur', 'kalimantan utara', 'sulawesi utara', 'gorontalo', 'sulawesi tengah',
        'sulawesi barat', 'sulawesi selatan', 'sulawesi tenggara', 'maluku', 'maluku utara',
        'papua', 'papua barat', 'papua selatan', 'papua tengah', 'papua pegunungan', 'papua barat daya',
    ];

    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT * FROM regions ORDER BY parent_id IS NOT NULL, parent_id, sort_order, name'
        )->fetchAll();
    }

    /** Wilayah yang dipakai formulir laporan dan direktori operasional. */
    public static function operational(): array
    {
        return Database::connection()->query(
            'SELECT * FROM regions WHERE is_demo = 0 ORDER BY parent_id IS NOT NULL, parent_id, sort_order, name'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM regions WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function children(?int $parentId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM regions WHERE parent_id ' . ($parentId === null ? 'IS NULL' : '= :parent')
            . ' ORDER BY sort_order, name'
        );
        if ($parentId !== null) {
            $stmt->bindValue(':parent', $parentId, \PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function descendants(int $id, array &$visited = []): array
    {
        if (isset($visited[$id])) {
            return [];
        }
        $visited[$id] = true;
        $self = self::find($id);
        $result = $self === null ? [] : [$self];
        foreach (self::children($id) as $child) {
            $result = array_merge($result, self::descendants((int) $child['id'], $visited));
        }
        return $result;
    }

    public static function path(int $id): array
    {
        $path = [];
        $guard = 0;
        while ($id && $guard++ < 20) {
            $node = self::find($id);
            if ($node === null) {
                break;
            }
            array_unshift($path, $node);
            $id = $node['parent_id'] === null ? 0 : (int) $node['parent_id'];
        }
        return $path;
    }

    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO regions (parent_id, name, level, code, sort_order)
             VALUES (:parent, :name, :level, :code, :sort)'
        );
        $stmt->execute([
            ':parent' => $data['parent_id'] !== '' ? (int) $data['parent_id'] : null,
            ':name' => $data['name'],
            ':level' => $data['level'],
            ':code' => $data['code'] !== '' ? $data['code'] : null,
            ':sort' => (int) ($data['sort_order'] ?? 0),
        ]);
        return Database::lastInsertId('regions');
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM regions WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Normalisasi nama wilayah untuk pencocokan bebas awalan administratif. */
    public static function normalizeName(string $value): string
    {
        $v = strtolower(trim($value));
        $v = (string) preg_replace(
            '/^(?:provinsi|daerah khusus ibukota|daerah istimewa|kota administrasi|kabupaten|kota|kab\.|kecamatan|kec\.|kelurahan|desa)\s+/i',
            '',
            $v
        );
        $v = (string) preg_replace('/[^a-z0-9\s]/', ' ', $v);
        $v = (string) preg_replace('/\s+/', ' ', $v);
        return trim($v);
    }

    /** Bersihkan potongan nama wilayah dan tolak RT/RW, kode pos, atau nama negara. */
    public static function cleanPart(?string $value): string
    {
        $v = trim((string) $value);
        $v = (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v);
        $v = (string) preg_replace('/\s+/', ' ', $v);
        $v = trim($v);
        if ($v === '') {
            return '';
        }
        if (preg_match('/^\d{4,6}$/', $v) === 1) {
            return '';
        }
        if (preg_match('/^r[tw]\.?\s*\d+$/i', $v) === 1) {
            return '';
        }
        if (strtolower($v) === 'indonesia') {
            return '';
        }
        if (strlen($v) > 100) {
            $v = substr($v, 0, 100);
        }
        return $v;
    }

    public static function findChildByNormalizedName(?int $parentId, string $level, string $rawName): ?array
    {
        $targetNorm = self::normalizeName($rawName);
        if ($targetNorm === '') {
            return null;
        }

        if ($parentId !== null) {
            $stmt = Database::connection()->prepare(
                'SELECT * FROM regions WHERE is_demo = 0 AND level = :level AND parent_id = :parent ORDER BY id ASC'
            );
            $stmt->execute([':level' => $level, ':parent' => $parentId]);
        } elseif ($level === 'provinsi') {
            $stmt = Database::connection()->prepare(
                'SELECT * FROM regions WHERE is_demo = 0 AND level = :level AND parent_id IS NULL ORDER BY id ASC'
            );
            $stmt->execute([':level' => $level]);
        } else {
            $stmt = Database::connection()->prepare(
                'SELECT * FROM regions WHERE is_demo = 0 AND level = :level ORDER BY id ASC'
            );
            $stmt->execute([':level' => $level]);
        }

        foreach ($stmt->fetchAll() as $row) {
            if (self::normalizeName((string) $row['name']) === $targetNorm) {
                return $row;
            }
        }
        return null;
    }

    /** Temukan atau buat hierarki wilayah nyata dari hasil peta/GPS (provinsi → kelurahan). */
    public static function resolveFromHierarchy(array $parts): ?array
    {
        $levels = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'];
        $parentId = null;
        $lastNode = null;

        foreach ($levels as $level) {
            $name = self::cleanPart(isset($parts[$level]) ? (string) $parts[$level] : null);
            if ($name === '') {
                continue;
            }

            $existing = self::findChildByNormalizedName($parentId, $level, $name);
            if ($existing !== null) {
                $lastNode = $existing;
                $parentId = (int) $existing['id'];
                continue;
            }

            $newId = self::create([
                'parent_id' => $parentId !== null ? (string) $parentId : '',
                'name' => $name,
                'level' => $level,
                'code' => '',
                'sort_order' => 0,
            ]);
            $created = self::find($newId);
            if ($created !== null) {
                $lastNode = $created;
                $parentId = (int) $created['id'];
            }
        }

        return $lastNode;
    }

    /** Fallback reverse geocoding sisi server (Nominatim OSM) bila klien belum mengirim wilayah. */
    public static function reverseGeocodeCoordinates(float $lat, float $lng): array
    {
        if (!function_exists('curl_init')) {
            return [];
        }

        $url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat='
            . rawurlencode((string) $lat) . '&lon=' . rawurlencode((string) $lng)
            . '&zoom=18&addressdetails=1&accept-language=id';

        $ch = curl_init($url);
        if ($ch === false) {
            return [];
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT => 'SOSLINK-EmergencyPlatform/1.0',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_FOLLOWLOCATION => true,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($body) || $body === '' || $status !== 200) {
            return [];
        }

        $json = json_decode($body, true);
        if (!is_array($json)) {
            return [];
        }

        $addr = is_array($json['address'] ?? null) ? $json['address'] : [];
        $pick = static function (array $candidates): string {
            foreach ($candidates as $candidate) {
                $cleaned = self::cleanPart(is_string($candidate) ? $candidate : null);
                if ($cleaned !== '') {
                    return $cleaned;
                }
            }
            return '';
        };

        return [
            'provinsi' => $pick([$addr['state'] ?? '', $addr['province'] ?? '']),
            'kabupaten' => $pick([$addr['city'] ?? '', $addr['town'] ?? '', $addr['county'] ?? '', $addr['regency'] ?? '', $addr['state_district'] ?? '']),
            'kecamatan' => $pick([$addr['city_district'] ?? '', $addr['district'] ?? '', $addr['suburb'] ?? '', $addr['municipality'] ?? '']),
            'kelurahan' => $pick([$addr['village'] ?? '', $addr['hamlet'] ?? '', $addr['quarter'] ?? '', $addr['residential'] ?? '', $addr['neighbourhood'] ?? '']),
            'display_name' => trim((string) ($json['display_name'] ?? '')),
        ];
    }

    /** Fallback offline: ekstrak hierarki wilayah Indonesia dari teks alamat lengkap. */
    public static function parseFromAddressText(string $addressText): array
    {
        $rawSegments = array_map('trim', explode(',', $addressText));
        $segments = [];
        foreach ($rawSegments as $seg) {
            $cleaned = self::cleanPart($seg);
            if ($cleaned !== '') {
                $segments[] = $cleaned;
            }
        }

        $looksLikeStreet = static function (string $s): bool {
            return preg_match('/^(?:jl\.?|jalan|gedung|gg\.?|gang|blok|komplek|perum|perumahan|no\.?)\b/i', $s) === 1;
        };

        for ($i = count($segments) - 1; $i >= 0; $i--) {
            $norm = self::normalizeName($segments[$i]);
            if (in_array($norm, self::INDONESIAN_PROVINCES, true)) {
                $result = [
                    'provinsi' => $segments[$i],
                    'kabupaten' => '',
                    'kecamatan' => '',
                    'kelurahan' => '',
                ];
                if ($i - 1 >= 0 && !$looksLikeStreet($segments[$i - 1])) {
                    $result['kabupaten'] = $segments[$i - 1];
                }
                if ($i - 2 >= 0 && $result['kabupaten'] !== '' && !$looksLikeStreet($segments[$i - 2])) {
                    $result['kecamatan'] = $segments[$i - 2];
                }
                if ($i - 3 >= 0 && $result['kecamatan'] !== '' && !$looksLikeStreet($segments[$i - 3])) {
                    $result['kelurahan'] = $segments[$i - 3];
                }
                return $result;
            }
        }

        // Cocokkan teks alamat dengan wilayah operasional yang sudah ada (utamakan level terdalam).
        $lowerText = ' ' . self::normalizeName($addressText) . ' ';
        $priority = ['kelurahan' => 4, 'kecamatan' => 3, 'kabupaten' => 2, 'provinsi' => 1];
        $bestId = 0;
        $bestRank = 0;
        foreach (self::operational() as $row) {
            $norm = self::normalizeName((string) $row['name']);
            if ($norm === '' || strlen($norm) < 4) {
                continue;
            }
            if (strpos($lowerText, ' ' . $norm . ' ') !== false) {
                $rank = $priority[(string) $row['level']] ?? 0;
                if ($rank > $bestRank) {
                    $bestRank = $rank;
                    $bestId = (int) $row['id'];
                }
            }
        }

        return $bestId > 0 ? ['matched_region_id' => $bestId] : [];
    }
}
