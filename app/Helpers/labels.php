<?php
declare(strict_types=1);

if (!function_exists('status_label')) {
    function status_label(string $status): string
    {
        return match ($status) {
            'new' => 'Baru',
            'queued' => 'Dalam antrean',
            'in_progress' => 'Diproses',
            'resolved' => 'Selesai',
            'rejected' => 'Ditolak',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}

if (!function_exists('severity_label')) {
    function severity_label(string $severity): string
    {
        return match ($severity) {
            'low' => 'Rendah',
            'medium' => 'Sedang',
            'high' => 'Tinggi',
            'critical' => 'Kritis',
            default => ucfirst($severity),
        };
    }
}

if (!function_exists('priority_label')) {
    function priority_label(int $priority): string
    {
        return match ($priority) {
            1 => 'Kritis',
            2 => 'Tinggi',
            3 => 'Sedang',
            default => 'Rendah',
        };
    }
}

if (!function_exists('role_label')) {
    function role_label(string $role): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'user' => 'Pengguna',
            default => ucfirst($role),
        };
    }
}

if (!function_exists('action_label')) {
    function action_label(string $action): string
    {
        return match ($action) {
            'create' => 'Data dibuat',
            'update' => 'Data diperbarui',
            'delete' => 'Data dihapus',
            'status' => 'Status laporan diubah',
            'dequeue' => 'Laporan diambil dari antrean',
            'role' => 'Hak akses diubah',
            'active' => 'Status akun diubah',
            'undo' => 'Perubahan dibatalkan',
            default => ucfirst(str_replace('_', ' ', $action)),
        };
    }
}

if (!function_exists('entity_label')) {
    function entity_label(string $type): string
    {
        return match ($type) {
            'report' => 'Laporan',
            'emergency_service' => 'Layanan darurat',
            'category' => 'Kategori',
            'region' => 'Wilayah',
            'location' => 'Lokasi',
            'user' => 'Pengguna',
            'setting' => 'Pengaturan',
            'graph_edge' => 'Jalur rute',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }
}

if (!function_exists('route_mode_label')) {
    function route_mode_label(string $mode): string
    {
        return $mode === 'hops' ? 'Jumlah titik paling sedikit' : 'Jarak terpendek';
    }
}

if (!function_exists('setting_label')) {
    function setting_label(string $key): string
    {
        return match ($key) {
            'slogan' => 'Slogan beranda',
            'map_zoom' => 'Zoom peta',
            'map_lat' => 'Titik pusat peta (lintang)',
            'map_lng' => 'Titik pusat peta (bujur)',
            'app_name' => 'Nama aplikasi',
            'contact_email' => 'Email kontak',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    }
}

/** Nama bersih untuk ditampilkan: awalan DEMO dan catatan "(contoh)" cukup ditandai sekali. */
if (!function_exists('display_name')) {
    function display_name(?string $name): string
    {
        $name = trim((string) $name);
        $name = (string) preg_replace('/^(?:DEMO|DATA DEMONSTRASI)\s*(?:[—–-]|•)\s*/iu', '', $name);
        return trim((string) preg_replace('/\s*\((?:contoh|demo)\)\s*$/iu', '', $name));
    }
}

/** Keterangan singkat tanpa pengulangan penanda demonstrasi. */
if (!function_exists('display_description')) {
    function display_description(?string $text): string
    {
        $text = trim((string) $text);
        $text = (string) preg_replace('/^(?:DATA DEMONSTRASI|Alamat simulasi|DEMO)\s*(?:[—–-]|:|•)\s*/iu', '', $text);
        return $text !== '' ? $text : '-';
    }
}

if (!function_exists('is_demo_record')) {
    function is_demo_record(?string $text): bool
    {
        $text = (string) $text;
        return preg_match('/(?:^DEMO\s*(?:[—–-]|•)\s*)|(?:\(contoh\))|DATA DEMONSTRASI/iu', $text) === 1;
    }
}

/** Satu label status yang mudah dipahami untuk data layanan. */
if (!function_exists('service_status_label')) {
    function service_status_label(bool $official, ?string $name = null): string
    {
        return $official ? 'Nomor publik' : 'Belum diverifikasi';
    }
}
