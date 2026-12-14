<?php
/**
 * Local SQLite Sync Bridge executed by Electron main process.
 * Commands:
 *   php sqlite-bridge.php bootstrap <dbPath> <bootstrapJsonPath>
 *   php sqlite-bridge.php export-changes <dbPath>
 *   php sqlite-bridge.php apply-pull <dbPath> <syncResponseJsonPath> [maxLogId]
 *   php sqlite-bridge.php pending-count <dbPath>
 */

ini_set('memory_limit', '512M');

$cmd    = $argv[1] ?? '';
$dbPath = $argv[2] ?? '';

if ($cmd === '' || $dbPath === '') {
    fwrite(STDERR, "Usage: php sqlite-bridge.php <bootstrap|export-changes|apply-pull|pending-count> <dbPath> [args...]\n");
    exit(1);
}

$TRACKED_TABLES = [
    'brands',
    'product_categories',
    'product_variants',
    'moto_details',
    'chassis_numbers',
    'chassis_orders',
    'chassis_order_items',
    'customer_debts',
    'flow_categories',
    'financial_flows',
    'settings',
];

function openDb(string $path): PDO
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA synchronous = NORMAL;');
    $pdo->exec('PRAGMA busy_timeout = 10000;');
    $pdo->exec('PRAGMA foreign_keys = OFF;');
    return $pdo;
}

function ensureSyncMeta(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS _desktop_sync_control (
            id INTEGER PRIMARY KEY CHECK (id = 1),
            paused INTEGER NOT NULL DEFAULT 0
        );
    ");
    $pdo->exec("INSERT OR IGNORE INTO _desktop_sync_control (id, paused) VALUES (1, 0);");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS _desktop_sync_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            table_name TEXT NOT NULL,
            row_id TEXT NOT NULL,
            action TEXT NOT NULL,
            changed_at TEXT NOT NULL
        );
    ");
}

function setPaused(PDO $pdo, bool $paused): void
{
    $pdo->exec('UPDATE _desktop_sync_control SET paused = ' . ($paused ? '1' : '0') . ' WHERE id = 1;');
}

function installTriggers(PDO $pdo, string $table, bool $hasId): void
{
    if (!$hasId) {
        return;
    }
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $pdo->exec("DROP TRIGGER IF EXISTS _sync_ins_{$safe};");
    $pdo->exec("DROP TRIGGER IF EXISTS _sync_upd_{$safe};");
    $pdo->exec("DROP TRIGGER IF EXISTS _sync_del_{$safe};");

    $pdo->exec("
        CREATE TRIGGER _sync_ins_{$safe}
        AFTER INSERT ON \"{$safe}\"
        WHEN (SELECT paused FROM _desktop_sync_control WHERE id = 1) = 0
        BEGIN
            INSERT INTO _desktop_sync_log (table_name, row_id, action, changed_at)
            VALUES ('{$safe}', CAST(NEW.id AS TEXT), 'upsert', strftime('%Y-%m-%dT%H:%M:%SZ', 'now'));
        END;
    ");
    $pdo->exec("
        CREATE TRIGGER _sync_upd_{$safe}
        AFTER UPDATE ON \"{$safe}\"
        WHEN (SELECT paused FROM _desktop_sync_control WHERE id = 1) = 0
        BEGIN
            INSERT INTO _desktop_sync_log (table_name, row_id, action, changed_at)
            VALUES ('{$safe}', CAST(NEW.id AS TEXT), 'upsert', strftime('%Y-%m-%dT%H:%M:%SZ', 'now'));
        END;
    ");
    $pdo->exec("
        CREATE TRIGGER _sync_del_{$safe}
        AFTER DELETE ON \"{$safe}\"
        WHEN (SELECT paused FROM _desktop_sync_control WHERE id = 1) = 0
        BEGIN
            INSERT INTO _desktop_sync_log (table_name, row_id, action, changed_at)
            VALUES ('{$safe}', CAST(OLD.id AS TEXT), 'delete', strftime('%Y-%m-%dT%H:%M:%SZ', 'now'));
        END;
    ");
}

function createOrAlignTable(PDO $pdo, string $table, array $meta): void
{
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $cols = $meta['columns'] ?? [];
    if (empty($cols)) return;

    $pks = $meta['primary_key'] ?? [];
    $exists = (bool) $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name=" . $pdo->quote($safe))->fetchColumn();

    if (!$exists) {
        $defs = [];
        foreach ($cols as $c) {
            $name = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $c['name']);
            $type = in_array($c['type'] ?? 'TEXT', ['INTEGER', 'REAL', 'BLOB', 'TEXT'], true) ? $c['type'] : 'TEXT';
            if (count($pks) === 1 && $pks[0] === $name && !empty($c['autoinc']) && $type === 'INTEGER') {
                $defs[] = "\"{$name}\" INTEGER PRIMARY KEY AUTOINCREMENT";
            } else {
                $defs[] = "\"{$name}\" {$type}";
            }
        }
        if (count($pks) > 1) {
            $pkList = implode(', ', array_map(fn($p) => '"' . preg_replace('/[^a-zA-Z0-9_]/', '', $p) . '"', $pks));
            $defs[] = "PRIMARY KEY ({$pkList})";
        } elseif (count($pks) === 1) {
            $pkCol = $pks[0];
            $hasAuto = false;
            foreach ($cols as $c) {
                if ($c['name'] === $pkCol && !empty($c['autoinc']) && ($c['type'] ?? '') === 'INTEGER') {
                    $hasAuto = true;
                }
            }
            if (!$hasAuto) {
                $defs[] = 'PRIMARY KEY ("' . preg_replace('/[^a-zA-Z0-9_]/', '', $pkCol) . '")';
            }
        }
        $pdo->exec("CREATE TABLE \"{$safe}\" (" . implode(', ', $defs) . ");");
    } else {
        // Add any newly added server columns cleanly
        $existingCols = [];
        foreach ($pdo->query("PRAGMA table_info(\"{$safe}\")")->fetchAll() as $info) {
            $existingCols[$info['name']] = true;
        }
        foreach ($cols as $c) {
            $name = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $c['name']);
            if (!isset($existingCols[$name])) {
                $type = in_array($c['type'] ?? 'TEXT', ['INTEGER', 'REAL', 'BLOB', 'TEXT'], true) ? $c['type'] : 'TEXT';
                $pdo->exec("ALTER TABLE \"{$safe}\" ADD COLUMN \"{$name}\" {$type};");
            }
        }
    }
}

function upsertRows(PDO $pdo, string $table, array $rows, bool $replaceTable = false): int
{
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    if ($replaceTable) {
        $pdo->exec("DELETE FROM \"{$safe}\";");
    }
    if (empty($rows)) return 0;

    // Inspect real SQLite columns so we never insert an unknown column
    $validCols = [];
    foreach ($pdo->query("PRAGMA table_info(\"{$safe}\")")->fetchAll() as $info) {
        $validCols[$info['name']] = true;
    }

    $count = 0;
    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        $filtered = array_intersect_key($row, $validCols);
        if (empty($filtered)) continue;

        $colNames = array_keys($filtered);
        $quoted   = implode(', ', array_map(fn($k) => "\"{$k}\"", $colNames));
        $holders  = implode(', ', array_fill(0, count($colNames), '?'));

        $stmt = $pdo->prepare("INSERT OR REPLACE INTO \"{$safe}\" ({$quoted}) VALUES ({$holders})");
        $stmt->execute(array_values($filtered));
        $count++;
    }
    return $count;
}

try {
    $pdo = openDb($dbPath);
    ensureSyncMeta($pdo);

    if ($cmd === 'bootstrap') {
        $jsonPath = $argv[3] ?? '';
        if (!is_file($jsonPath)) {
            throw new RuntimeException("Bootstrap JSON not found: {$jsonPath}");
        }
        $payload = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($payload) || empty($payload['tables'])) {
            throw new RuntimeException('Invalid bootstrap JSON payload.');
        }

        $pdo->beginTransaction();
        setPaused($pdo, true);

        // Recreate fresh tables from server schema
        $totalInserted = 0;
        $tablesBuilt = 0;
        foreach ($payload['tables'] as $tableName => $meta) {
            $safe = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $tableName);
            $pdo->exec("DROP TABLE IF EXISTS \"{$safe}\";");
            createOrAlignTable($pdo, $safe, $meta);
            $totalInserted += upsertRows($pdo, $safe, $meta['rows'] ?? [], false);
            $tablesBuilt++;
        }

        // Also create Laravel standard sessions & cache tables so local Laravel works flawlessly offline
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sessions (
                id TEXT PRIMARY KEY,
                user_id INTEGER,
                ip_address TEXT,
                user_agent TEXT,
                payload TEXT NOT NULL,
                last_activity INTEGER NOT NULL
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS cache (
                key TEXT PRIMARY KEY,
                value TEXT NOT NULL,
                expiration INTEGER NOT NULL
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS cache_locks (
                key TEXT PRIMARY KEY,
                owner TEXT NOT NULL,
                expiration INTEGER NOT NULL
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS landing_page_settings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
                value TEXT,
                created_at TEXT,
                updated_at TEXT
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS languages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT,
                fullName TEXT,
                created_at TEXT,
                updated_at TEXT
            );
        ");

        // Clear log and install offline change-tracking triggers on business tables
        $pdo->exec("DELETE FROM _desktop_sync_log;");
        foreach ($TRACKED_TABLES as $tbl) {
            if (!empty($payload['tables'][$tbl]) && !empty($payload['tables'][$tbl]['has_id'])) {
                installTriggers($pdo, $tbl, true);
            }
        }

        setPaused($pdo, false);
        $pdo->commit();

        echo json_encode([
            'success'        => true,
            'tables_built'   => $tablesBuilt,
            'rows_imported'  => $totalInserted,
            'server_time'    => $payload['server_time'] ?? gmdate('c'),
        ]);
        exit(0);
    }

    if ($cmd === 'pending-count') {
        $cnt = (int) $pdo->query("SELECT COUNT(DISTINCT table_name || ':' || row_id) FROM _desktop_sync_log")->fetchColumn();
        echo json_encode(['success' => true, 'pending' => $cnt]);
        exit(0);
    }

    if ($cmd === 'export-changes') {
        $logs = $pdo->query("SELECT id, table_name, row_id, action, changed_at FROM _desktop_sync_log ORDER BY id ASC")->fetchAll();
        $maxLogId = 0;
        $latestPerKey = [];
        foreach ($logs as $l) {
            $maxLogId = max($maxLogId, (int) $l['id']);
            $key = $l['table_name'] . ':' . $l['row_id'];
            $latestPerKey[$key] = $l;
        }

        $changes = [];
        $deletions = [];

        foreach ($latestPerKey as $entry) {
            $table = preg_replace('/[^a-zA-Z0-9_]/', '', $entry['table_name']);
            $rowId = $entry['row_id'];
            if (!in_array($table, $TRACKED_TABLES, true)) {
                continue;
            }
            if ($entry['action'] === 'delete') {
                $deletions[] = [
                    'table'      => $table,
                    'row_id'     => is_numeric($rowId) ? (int) $rowId : $rowId,
                    'deleted_at' => $entry['changed_at'],
                ];
            } else {
                $stmt = $pdo->prepare("SELECT * FROM \"{$table}\" WHERE id = ? LIMIT 1");
                $stmt->execute([$rowId]);
                $row = $stmt->fetch();
                if ($row) {
                    $changes[$table][] = $row;
                }
            }
        }

        echo json_encode([
            'success'    => true,
            'max_log_id' => $maxLogId,
            'changes'    => $changes,
            'deletions'  => $deletions,
            'pending'    => count($latestPerKey),
        ]);
        exit(0);
    }

    if ($cmd === 'apply-pull') {
        $jsonPath = $argv[3] ?? '';
        $maxLogId = isset($argv[4]) ? (int) $argv[4] : 0;
        if (!is_file($jsonPath)) {
            throw new RuntimeException("Sync response JSON not found: {$jsonPath}");
        }
        $payload = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($payload) || empty($payload['success'])) {
            throw new RuntimeException('Invalid sync response payload.');
        }

        $pdo->beginTransaction();
        setPaused($pdo, true);

        // 1. Remove already-pushed local log entries
        if ($maxLogId > 0) {
            $stmt = $pdo->prepare("DELETE FROM _desktop_sync_log WHERE id <= ?");
            $stmt->execute([$maxLogId]);
        }

        // Collect any NEW local edits created during the HTTP request so we don't overwrite them
        $stillDirty = [];
        foreach ($pdo->query("SELECT table_name, row_id FROM _desktop_sync_log")->fetchAll() as $r) {
            $stillDirty[$r['table_name'] . ':' . $r['row_id']] = true;
        }

        // 2. Apply pulled rows from online server
        $applied = 0;
        $pullTables = $payload['pull']['tables'] ?? [];
        foreach ($pullTables as $tableName => $meta) {
            $safe = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $tableName);
            createOrAlignTable($pdo, $safe, $meta);

            $rowsToApply = [];
            foreach (($meta['rows'] ?? []) as $row) {
                if (isset($row['id']) && isset($stillDirty[$safe . ':' . $row['id']])) {
                    continue;
                }
                $rowsToApply[] = $row;
            }
            $applied += upsertRows($pdo, $safe, $rowsToApply, false);

            if (in_array($safe, $TRACKED_TABLES, true) && !empty($meta['has_id'])) {
                installTriggers($pdo, $safe, true);
            }
        }

        // 3. Propagate online deletions cleanly (only for rows NOT currently dirty locally)
        $deletedLocally = 0;
        $activeIdsMap = $payload['pull']['active_ids'] ?? [];
        foreach ($activeIdsMap as $tableName => $activeIds) {
            $safe = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $tableName);
            if (!is_array($activeIds)) continue;
            $tableExists = (bool) $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name=" . $pdo->quote($safe))->fetchColumn();
            if (!$tableExists) continue;

            $activeSet = array_flip(array_map('strval', $activeIds));
            $localIds  = $pdo->query("SELECT id FROM \"{$safe}\"")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($localIds as $lid) {
                $lidStr = (string) $lid;
                if (!isset($activeSet[$lidStr]) && !isset($stillDirty[$safe . ':' . $lidStr])) {
                    $delStmt = $pdo->prepare("DELETE FROM \"{$safe}\" WHERE id = ?");
                    $delStmt->execute([$lid]);
                    $deletedLocally++;
                }
            }
        }

        setPaused($pdo, false);
        $pdo->commit();

        echo json_encode([
            'success'         => true,
            'applied_rows'    => $applied,
            'deleted_locally' => $deletedLocally,
            'server_time'     => $payload['server_time'] ?? gmdate('c'),
        ]);
        exit(0);
    }

    if ($cmd === 'verify-login') {
        $email    = trim((string) ($argv[3] ?? ''));
        $password = (string) ($argv[4] ?? '');
        if ($email === '' || $password === '') {
            echo json_encode(['success' => false, 'message' => 'Identifiants requis.']);
            exit(0);
        }
        $tableExists = (bool) $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
        if (!$tableExists) {
            echo json_encode(['success' => false, 'message' => 'Base locale non initialisée.']);
            exit(0);
        }
        $stmt = $pdo->prepare('SELECT id, name, email, password FROM "users" WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, (string) ($user['password'] ?? ''))) {
            echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect.']);
            exit(0);
        }
        echo json_encode([
            'success' => true,
            'user'    => ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email']],
        ]);
        exit(0);
    }

    if ($cmd === 'list-media') {
        $paths = [
            'uploads/logo/logo-dark.png',
            'uploads/logo/logo-light.png',
            'uploads/logo/favicon.png',
            'uploads/profile/avatar.png',
        ];
        $addFile = function (string $prefix, $val) use (&$paths) {
            $v = trim((string) ($val ?? ''));
            if ($v === '' || str_starts_with($v, 'http://') || str_starts_with($v, 'https://') || str_starts_with($v, 'data:')) {
                return;
            }
            $v = ltrim(str_replace('\\', '/', $v), '/');
            if (str_starts_with($v, 'storage/')) {
                $v = substr($v, strlen('storage/'));
            }
            if (!str_starts_with($v, 'uploads/')) {
                $v = rtrim($prefix, '/') . '/' . $v;
            }
            $paths[] = $v;
        };

        $hasTable = function (string $t) use ($pdo): bool {
            return (bool) $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name=" . $pdo->quote($t))->fetchColumn();
        };

        if ($hasTable('settings')) {
            foreach ($pdo->query("SELECT name, value FROM \"settings\" WHERE name LIKE '%logo%' OR name LIKE '%favicon%' OR name LIKE '%avatar%'") as $r) {
                $addFile('uploads/logo', $r['value'] ?? '');
            }
        }
        if ($hasTable('stores')) {
            foreach ($pdo->query('SELECT logo, invoice_logo FROM "stores"') as $r) {
                $addFile('uploads/store_logo', $r['logo'] ?? '');
                $addFile('uploads/store_logo', $r['invoice_logo'] ?? '');
            }
        }
        if ($hasTable('users')) {
            foreach ($pdo->query('SELECT avatar FROM "users"') as $r) {
                $addFile('uploads/profile', $r['avatar'] ?? '');
            }
        }
        if ($hasTable('brands')) {
            foreach ($pdo->query('SELECT brand_img FROM "brands"') as $r) {
                $addFile('uploads/brand_image', $r['brand_img'] ?? '');
            }
        }
        if ($hasTable('product_categories')) {
            foreach ($pdo->query('SELECT categorie_img FROM "product_categories"') as $r) {
                $addFile('uploads/category_image', $r['categorie_img'] ?? '');
            }
        }
        if ($hasTable('product_variants')) {
            foreach ($pdo->query('SELECT image FROM "product_variants"') as $r) {
                $addFile('uploads/family_image', $r['image'] ?? '');
            }
        }
        if ($hasTable('moto_details')) {
            foreach ($pdo->query('SELECT hero_image, gallery_images, manual_pdf FROM "moto_details"') as $r) {
                $addFile('uploads/family_image', $r['hero_image'] ?? '');
                $addFile('uploads/family_image', $r['manual_pdf'] ?? '');
                $gal = json_decode((string) ($r['gallery_images'] ?? ''), true);
                if (is_array($gal)) {
                    foreach ($gal as $g) {
                        $addFile('uploads/family_image', $g);
                    }
                }
            }
        }

        $unique = array_values(array_unique(array_filter($paths)));
        echo json_encode(['success' => true, 'files' => $unique]);
        exit(0);
    }

    throw new RuntimeException("Unknown command: {$cmd}");
} catch (\Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, json_encode(['success' => false, 'message' => $e->getMessage()]) . PHP_EOL);
    exit(1);
}
