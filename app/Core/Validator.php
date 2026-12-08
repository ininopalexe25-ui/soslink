<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? '';
            $value = is_string($value) ? trim($value) : $value;
            $rulesForField = explode('|', $ruleString);

            foreach ($rulesForField as $rule) {
                if ($rule === 'required') {
                    if ($value === '' || $value === null) {
                        $errors[$field] = self::label($field) . ' wajib diisi.';
                        break;
                    }
                    continue;
                }

                if ($value === '' || $value === null) {
                    continue;
                }

                if ($rule === 'email') {
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field] = self::label($field) . ' harus berupa email yang valid.';
                        break;
                    }
                } elseif (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (self::length((string) $value) < $min) {
                        $errors[$field] = self::label($field) . ' minimal ' . $min . ' karakter.';
                        break;
                    }
                } elseif (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (self::length((string) $value) > $max) {
                        $errors[$field] = self::label($field) . ' maksimal ' . $max . ' karakter.';
                        break;
                    }
                } elseif ($rule === 'numeric') {
                    if (!is_numeric($value)) {
                        $errors[$field] = self::label($field) . ' harus berupa angka.';
                        break;
                    }
                } elseif (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array((string) $value, $allowed, true)) {
                        $errors[$field] = self::label($field) . ' tidak valid.';
                        break;
                    }
                } elseif (str_starts_with($rule, 'same:')) {
                    $other = substr($rule, 5);
                    if ($value !== ($data[$other] ?? null)) {
                        $errors[$field] = self::label($field) . ' tidak sama.';
                        break;
                    }
                }
            }
        }

        return $errors;
    }

    /** Panjang teks aman UTF-8 tanpa bergantung pada ekstensi mbstring. */
    private static function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        $count = preg_match_all('/./us', $value);
        return $count === false ? strlen($value) : $count;
    }

    private static function label(string $field): string
    {
        $labels = [
            'name' => 'Nama', 'email' => 'Email', 'phone' => 'Telepon',
            'password' => 'Password', 'password_confirmation' => 'Konfirmasi password',
            'title' => 'Judul', 'description' => 'Deskripsi', 'category_id' => 'Kategori',
            'region_id' => 'Wilayah', 'severity' => 'Tingkat keparahan',
            'reporter_name' => 'Nama pelapor', 'reporter_phone' => 'Telepon pelapor',
            'latitude' => 'Latitude', 'longitude' => 'Longitude', 'address_text' => 'Alamat',
            'label' => 'Label', 'value' => 'Nilai', 'distance_km' => 'Jarak',
            'travel_minutes' => 'Waktu tempuh', 'slug' => 'Slug', 'code' => 'Kode',
        ];
        return $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }
}
