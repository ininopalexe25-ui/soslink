<?php
declare(strict_types=1);

/**
 * CLI Migrasi Database SOSLINK ke Supabase (PostgreSQL 15+).
 *
 * Penggunaan:
 *   php database/migrate_to_supabase.php                 # Jalankan skema + seed ke Supabase
 *   php database/migrate_to_supabase.php --schema-only   # Jalankan skema saja
 *   php database/migrate_to_supabase.php --copy-local    # Skema + seed + salin data operasional dari MariaDB lokal
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan melalui CLI.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$args = array_slice($argv ?? [], 1);
$schemaOnly = in_array('--schema-only', $args, true);
$copyLocal = in_array('--copy-local', $args, true);

if (!Database::isPgsql()) {
    fwrite(
        STDERR,
        "[GAGAL] Konfigurasi database saat ini masih mengarah ke MySQL/MariaDB.\n"
        . "Atur DATABASE_URL di file .env (atau environment variable) ke URI PostgreSQL Supabase terlebih dahulu.\n"
        . "Contoh:\n"
        . "  DATABASE_URL=postgresql://postgres.PROJECT_REF:PASSWORD@aws-0-ap-southeast-1.pooler.supabase.com:6543/postgres?sslmode=require\n"
    );
    exit(1);
}

$allTables = [
    'roles', 'users', 'categories', 'regions', 'locations',
    'emergency_services', 'emergency_contacts', 'reports', 'report_queue',
    'report_status_history', 'report_attachments', 'saved_places',
    'favorite_services', 'graph_edges', 'activity_logs',
    'activity_snapshots', 'settings',
];

try {
    $pg = Database::connection();
    $version = (string) $pg->query('SELECT version()')->fetchColumn();
    echo "[OK] Terhubung ke PostgreSQL: " . strtok($version, ',') . "\n";

    $schemaFile = __DIR__ . '/supabase_schema.sql';
    $schemaSql = file_get_contents($schemaFile);
    if ($schemaSql === false) {
        throw new RuntimeException('Tidak dapat membaca ' . $schemaFile);
    }
    $pg->exec($schemaSql);
    echo "[OK] Skema Supabase (17 tabel + trigger) berhasil diterapkan.\n";

    if (!$schemaOnly) {
        $seedFile = __DIR__ . '/supabase_seed.sql';
        $seedSql = file_get_contents($seedFile);
        if ($seedSql === false) {
            throw new RuntimeException('Tidak dapat membaca ' . $seedFile);
        }
        $pg->exec($seedSql);
        echo "[OK] Data awal (supabase_seed.sql) berhasil diterapkan.\n";
    }

    if ($copyLocal) {
        $localHost = (string) (getenv('LOCAL_DB_HOST') ?: '127.0.0.1');
        $localPort = (int) (getenv('LOCAL_DB_PORT') ?: 3306);
        $localName = (string) (getenv('LOCAL_DB_NAME') ?: 'soslink');
        $localUser = (string) (getenv('LOCAL_DB_USER') ?: 'root');
        $localPass = getenv('LOCAL_DB_PASS') !== false ? (string) getenv('LOCAL_DB_PASS') : '';

        $localDsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $localHost, $localPort, $localName);
        $mysql = new PDO($localDsn, $localUser, $localPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        echo "[OK] Terhubung ke MariaDB/MySQL lokal ({$localHost}:{$localPort}/{$localName}). Menyalin data operasional...\n";

        $pg->beginTransaction();
        try {
            // 1. Role map (by name)
            $roleMap = [];
            $pgRoles = [];
            foreach ($pg->query('SELECT id, name FROM roles')->fetchAll() as $r) {
                $pgRoles[$r['name']] = (int) $r['id'];
            }
            foreach ($mysql->query('SELECT id, name FROM roles')->fetchAll() as $r) {
                if (isset($pgRoles[$r['name']])) {
                    $roleMap[(int) $r['id']] = $pgRoles[$r['name']];
                }
            }

            // 2. Operational users (by email)
            $userMap = [];
            $findUser = $pg->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $insUser = $pg->prepare(
                'INSERT INTO users (role_id, name, email, password_hash, phone, is_active, is_demo, created_at)
                 VALUES (:role_id, :name, :email, :password_hash, :phone, :is_active, 0, :created_at)
                 RETURNING id'
            );
            foreach ($mysql->query('SELECT * FROM users WHERE is_demo = 0 ORDER BY id ASC')->fetchAll() as $u) {
                $findUser->execute([':email' => $u['email']]);
                $existingId = $findUser->fetchColumn();
                if ($existingId !== false) {
                    $userMap[(int) $u['id']] = (int) $existingId;
                } else {
                    $insUser->execute([
                        ':role_id' => $roleMap[(int) $u['role_id']] ?? 1,
                        ':name' => $u['name'],
                        ':email' => $u['email'],
                        ':password_hash' => $u['password_hash'],
                        ':phone' => $u['phone'],
                        ':is_active' => (int) $u['is_active'],
                        ':created_at' => $u['created_at'],
                    ]);
                    $userMap[(int) $u['id']] = (int) $insUser->fetchColumn();
                }
            }

            // 3. Operational categories (by slug)
            $catMap = [];
            $findCat = $pg->prepare('SELECT id FROM categories WHERE slug = :slug LIMIT 1');
            $insCat = $pg->prepare(
                'INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active, is_demo)
                 VALUES (:parent_id, :name, :slug, :icon, :sort_order, :is_active, 0)
                 RETURNING id'
            );
            foreach ($mysql->query('SELECT * FROM categories WHERE is_demo = 0 ORDER BY parent_id IS NOT NULL, id ASC')->fetchAll() as $c) {
                $findCat->execute([':slug' => $c['slug']]);
                $existingId = $findCat->fetchColumn();
                if ($existingId !== false) {
                    $catMap[(int) $c['id']] = (int) $existingId;
                } else {
                    $parentId = $c['parent_id'] !== null ? ($catMap[(int) $c['parent_id']] ?? null) : null;
                    $insCat->execute([
                        ':parent_id' => $parentId,
                        ':name' => $c['name'],
                        ':slug' => $c['slug'],
                        ':icon' => $c['icon'],
                        ':sort_order' => (int) $c['sort_order'],
                        ':is_active' => (int) $c['is_active'],
                    ]);
                    $catMap[(int) $c['id']] = (int) $insCat->fetchColumn();
                }
            }

            // 4. Operational regions (by parent_id + level + lower(name))
            $regMap = [];
            $findRegRoot = $pg->prepare('SELECT id FROM regions WHERE parent_id IS NULL AND level = :level AND LOWER(name) = LOWER(:name) LIMIT 1');
            $findRegChild = $pg->prepare('SELECT id FROM regions WHERE parent_id = :parent_id AND level = :level AND LOWER(name) = LOWER(:name) LIMIT 1');
            $insReg = $pg->prepare(
                'INSERT INTO regions (parent_id, name, level, code, sort_order, is_demo)
                 VALUES (:parent_id, :name, :level, :code, :sort_order, 0)
                 RETURNING id'
            );
            foreach ($mysql->query('SELECT * FROM regions WHERE is_demo = 0 ORDER BY parent_id IS NOT NULL, id ASC')->fetchAll() as $rg) {
                $parentId = $rg['parent_id'] !== null ? ($regMap[(int) $rg['parent_id']] ?? null) : null;
                if ($parentId === null) {
                    $findRegRoot->execute([':level' => $rg['level'], ':name' => $rg['name']]);
                    $existingId = $findRegRoot->fetchColumn();
                } else {
                    $findRegChild->execute([':parent_id' => $parentId, ':level' => $rg['level'], ':name' => $rg['name']]);
                    $existingId = $findRegChild->fetchColumn();
                }

                if ($existingId !== false) {
                    $regMap[(int) $rg['id']] = (int) $existingId;
                } else {
                    $insReg->execute([
                        ':parent_id' => $parentId,
                        ':name' => $rg['name'],
                        ':level' => $rg['level'],
                        ':code' => $rg['code'],
                        ':sort_order' => (int) $rg['sort_order'],
                    ]);
                    $regMap[(int) $rg['id']] = (int) $insReg->fetchColumn();
                }
            }

            // 5. Operational locations
            $locMap = [];
            $findLoc = $pg->prepare('SELECT id FROM locations WHERE region_id = :region_id AND name = :name LIMIT 1');
            $insLoc = $pg->prepare(
                'INSERT INTO locations (region_id, name, address, latitude, longitude, is_demo, created_at)
                 VALUES (:region_id, :name, :address, :latitude, :longitude, 0, :created_at)
                 RETURNING id'
            );
            foreach ($mysql->query('SELECT * FROM locations WHERE is_demo = 0 ORDER BY id ASC')->fetchAll() as $l) {
                $mappedRegion = $regMap[(int) $l['region_id']] ?? null;
                if ($mappedRegion === null) {
                    continue;
                }
                $findLoc->execute([':region_id' => $mappedRegion, ':name' => $l['name']]);
                $existingId = $findLoc->fetchColumn();
                if ($existingId !== false) {
                    $locMap[(int) $l['id']] = (int) $existingId;
                } else {
                    $insLoc->execute([
                        ':region_id' => $mappedRegion,
                        ':name' => $l['name'],
                        ':address' => $l['address'],
                        ':latitude' => $l['latitude'],
                        ':longitude' => $l['longitude'],
                        ':created_at' => $l['created_at'],
                    ]);
                    $locMap[(int) $l['id']] = (int) $insLoc->fetchColumn();
                }
            }

            // 6. Operational emergency_services
            $svcMap = [];
            $findSvc = $pg->prepare('SELECT id FROM emergency_services WHERE name = :name AND phone = :phone LIMIT 1');
            $insSvc = $pg->prepare(
                'INSERT INTO emergency_services
                 (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, is_demo, source_note, created_at)
                 VALUES (:category_id, :region_id, :location_id, :name, :phone, :description, :address, :is_official, :is_active, 0, :source_note, :created_at)
                 RETURNING id'
            );
            foreach ($mysql->query('SELECT * FROM emergency_services WHERE is_demo = 0 ORDER BY id ASC')->fetchAll() as $s) {
                $findSvc->execute([':name' => $s['name'], ':phone' => $s['phone']]);
                $existingId = $findSvc->fetchColumn();
                if ($existingId !== false) {
                    $svcMap[(int) $s['id']] = (int) $existingId;
                } else {
                    $insSvc->execute([
                        ':category_id' => $catMap[(int) $s['category_id']] ?? (int) $s['category_id'],
                        ':region_id' => $regMap[(int) $s['region_id']] ?? (int) $s['region_id'],
                        ':location_id' => $s['location_id'] !== null ? ($locMap[(int) $s['location_id']] ?? null) : null,
                        ':name' => $s['name'],
                        ':phone' => $s['phone'],
                        ':description' => $s['description'],
                        ':address' => $s['address'],
                        ':is_official' => (int) $s['is_official'],
                        ':is_active' => (int) $s['is_active'],
                        ':source_note' => $s['source_note'],
                        ':created_at' => $s['created_at'],
                    ]);
                    $svcMap[(int) $s['id']] = (int) $insSvc->fetchColumn();
                }
            }

            // 7. Operational reports (by unique code)
            $repMap = [];
            $copiedReports = 0;
            $findRep = $pg->prepare('SELECT id FROM reports WHERE code = :code LIMIT 1');
            $insRep = $pg->prepare(
                'INSERT INTO reports
                 (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
                  reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
                 VALUES
                 (:code, :user_id, :category_id, :region_id, :location_id, :title, :description, :severity, :status, 0,
                  :reporter_name, :reporter_phone, :latitude, :longitude, :address_text, :created_at, :resolved_at)
                 RETURNING id'
            );
            foreach ($mysql->query('SELECT * FROM reports WHERE is_demo = 0 ORDER BY id ASC')->fetchAll() as $rp) {
                $findRep->execute([':code' => $rp['code']]);
                $existingId = $findRep->fetchColumn();
                if ($existingId !== false) {
                    $repMap[(int) $rp['id']] = (int) $existingId;
                } else {
                    $insRep->execute([
                        ':code' => $rp['code'],
                        ':user_id' => $rp['user_id'] !== null ? ($userMap[(int) $rp['user_id']] ?? null) : null,
                        ':category_id' => $catMap[(int) $rp['category_id']] ?? (int) $rp['category_id'],
                        ':region_id' => $regMap[(int) $rp['region_id']] ?? (int) $rp['region_id'],
                        ':location_id' => $rp['location_id'] !== null ? ($locMap[(int) $rp['location_id']] ?? null) : null,
                        ':title' => $rp['title'],
                        ':description' => $rp['description'],
                        ':severity' => $rp['severity'],
                        ':status' => $rp['status'],
                        ':reporter_name' => $rp['reporter_name'],
                        ':reporter_phone' => $rp['reporter_phone'],
                        ':latitude' => $rp['latitude'],
                        ':longitude' => $rp['longitude'],
                        ':address_text' => $rp['address_text'],
                        ':created_at' => $rp['created_at'],
                        ':resolved_at' => $rp['resolved_at'],
                    ]);
                    $repMap[(int) $rp['id']] = (int) $insRep->fetchColumn();
                    $copiedReports++;
                }
            }

            // 8. Report queue for operational reports
            $insQueue = $pg->prepare(
                'INSERT INTO report_queue (report_id, priority, enqueued_at, dequeued_at, status, admin_id)
                 VALUES (:report_id, :priority, :enqueued_at, :dequeued_at, :status, :admin_id)
                 ON CONFLICT (report_id) DO NOTHING'
            );
            foreach ($mysql->query('SELECT q.* FROM report_queue q JOIN reports rp ON rp.id = q.report_id WHERE rp.is_demo = 0 ORDER BY q.id ASC')->fetchAll() as $q) {
                $mappedReport = $repMap[(int) $q['report_id']] ?? null;
                if ($mappedReport === null) {
                    continue;
                }
                $insQueue->execute([
                    ':report_id' => $mappedReport,
                    ':priority' => (int) $q['priority'],
                    ':enqueued_at' => $q['enqueued_at'],
                    ':dequeued_at' => $q['dequeued_at'],
                    ':status' => $q['status'],
                    ':admin_id' => $q['admin_id'] !== null ? ($userMap[(int) $q['admin_id']] ?? null) : null,
                ]);
            }

            // 9. Report status history for operational reports
            $findHist = $pg->prepare(
                "SELECT id FROM report_status_history
                 WHERE report_id = :report_id AND to_status = :to_status
                   AND created_at = :created_at AND COALESCE(note, '') = :note LIMIT 1"
            );
            $insHist = $pg->prepare(
                'INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
                 VALUES (:report_id, :admin_id, :from_status, :to_status, :note, :created_at)'
            );
            foreach ($mysql->query('SELECT h.* FROM report_status_history h JOIN reports rp ON rp.id = h.report_id WHERE rp.is_demo = 0 ORDER BY h.id ASC')->fetchAll() as $h) {
                $mappedReport = $repMap[(int) $h['report_id']] ?? null;
                if ($mappedReport === null) {
                    continue;
                }
                $findHist->execute([
                    ':report_id' => $mappedReport,
                    ':to_status' => $h['to_status'],
                    ':created_at' => $h['created_at'],
                    ':note' => (string) ($h['note'] ?? ''),
                ]);
                if ($findHist->fetchColumn() !== false) {
                    continue;
                }
                $insHist->execute([
                    ':report_id' => $mappedReport,
                    ':admin_id' => $h['admin_id'] !== null ? ($userMap[(int) $h['admin_id']] ?? null) : null,
                    ':from_status' => $h['from_status'],
                    ':to_status' => $h['to_status'],
                    ':note' => $h['note'],
                    ':created_at' => $h['created_at'],
                ]);
            }

            // 10. Operational activity_logs + activity_snapshots
            $findLog = $pg->prepare(
                "SELECT id FROM activity_logs
                 WHERE action = :action AND entity_type = :entity_type
                   AND created_at = :created_at AND COALESCE(note, '') = :note LIMIT 1"
            );
            $insLog = $pg->prepare(
                'INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, note, is_undone, is_demo, created_at)
                 VALUES (:admin_id, :action, :entity_type, :entity_id, :note, :is_undone, 0, :created_at)
                 RETURNING id'
            );
            $insSnap = $pg->prepare(
                'INSERT INTO activity_snapshots (log_id, entity_type, entity_id, before_json, after_json, created_at)
                 VALUES (:log_id, :entity_type, :entity_id, :before_json, :after_json, :created_at)'
            );
            $fetchSnap = $mysql->prepare('SELECT * FROM activity_snapshots WHERE log_id = :log_id');

            foreach ($mysql->query('SELECT * FROM activity_logs WHERE is_demo = 0 ORDER BY id ASC')->fetchAll() as $a) {
                $findLog->execute([
                    ':action' => $a['action'],
                    ':entity_type' => $a['entity_type'],
                    ':created_at' => $a['created_at'],
                    ':note' => (string) ($a['note'] ?? ''),
                ]);
                if ($findLog->fetchColumn() !== false) {
                    continue;
                }

                $entityId = $a['entity_id'] !== null ? (int) $a['entity_id'] : null;
                if ($entityId !== null) {
                    $entityId = match ($a['entity_type']) {
                        'report' => $repMap[$entityId] ?? $entityId,
                        'region' => $regMap[$entityId] ?? $entityId,
                        'user' => $userMap[$entityId] ?? $entityId,
                        'category' => $catMap[$entityId] ?? $entityId,
                        'location' => $locMap[$entityId] ?? $entityId,
                        'emergency_service' => $svcMap[$entityId] ?? $entityId,
                        default => $entityId,
                    };
                }

                $insLog->execute([
                    ':admin_id' => $a['admin_id'] !== null ? ($userMap[(int) $a['admin_id']] ?? null) : null,
                    ':action' => $a['action'],
                    ':entity_type' => $a['entity_type'],
                    ':entity_id' => $entityId,
                    ':note' => $a['note'],
                    ':is_undone' => (int) $a['is_undone'],
                    ':created_at' => $a['created_at'],
                ]);
                $newLogId = (int) $insLog->fetchColumn();

                $fetchSnap->execute([':log_id' => (int) $a['id']]);
                foreach ($fetchSnap->fetchAll() as $sn) {
                    $insSnap->execute([
                        ':log_id' => $newLogId,
                        ':entity_type' => $sn['entity_type'],
                        ':entity_id' => $entityId,
                        ':before_json' => $sn['before_json'],
                        ':after_json' => $sn['after_json'],
                        ':created_at' => $sn['created_at'],
                    ]);
                }
            }

            $pg->commit();
            echo "[OK] Penyalinan data operasional selesai (laporan baru tersalin: {$copiedReports}).\n";
        } catch (Throwable $e) {
            $pg->rollBack();
            throw $e;
        }
    }

    foreach ($allTables as $table) {
        Database::syncSequence($table);
    }

    echo "\nRingkasan jumlah baris di Supabase:\n";
    foreach ($allTables as $table) {
        $count = (int) $pg->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        printf("  %-24s : %d\n", $table, $count);
    }
    echo "\n[SELESAI] Migrasi Supabase berhasil.\n";
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . "\n");
    exit(1);
}
