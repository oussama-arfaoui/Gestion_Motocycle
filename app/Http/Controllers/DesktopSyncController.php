<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DesktopSyncController extends Controller
{
    /**
     * All tables needed for 100% identical offline operation (login, roles, settings,
     * /dashboard, /brands, /pos, /chassis-orders, /flux-financier, customer_debts).
     */
    private const BOOTSTRAP_TABLES = [
        'users',
        'roles',
        'permissions',
        'model_has_roles',
        'model_has_permissions',
        'role_has_permissions',
        'plans',
        'stores',
        'user_stores',
        'settings',
        'languages',
        'landing_page_settings',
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
        'products',
        'product_taxes',
        'product_coupons',
        'customers',
        'orders',
    ];

    /**
     * Tables allowed to receive bidirectional offline edits (Desktop -> Online).
     */
    private const WRITABLE_SYNC_TABLES = [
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

    /**
     * Tables whose active ID list is returned on sync so online deletions propagate to offline laptops.
     */
    private const DELETION_SYNC_TABLES = [
        'brands',
        'product_categories',
        'product_variants',
        'chassis_numbers',
        'chassis_orders',
        'chassis_order_items',
        'customer_debts',
        'flow_categories',
        'financial_flows',
    ];

    /**
     * Public fast health check for online/offline detection.
     */
    public function ping()
    {
        return response()->json([
            'ok'          => true,
            'app_name'    => config('app.name', 'Mobi-Nardo'),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Authenticate using the exact same credentials as /login and return a signed sync token.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', trim($request->email))->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => __('Identifiants incorrects. Utilisez le même email et mot de passe que la version en ligne.'),
            ], 401);
        }

        $token = $this->issueToken($user);
        $store = $user->current_store ? Store::find($user->current_store) : null;

        return response()->json([
            'success'     => true,
            'token'       => $token,
            'server_time' => now()->toIso8601String(),
            'user'        => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'type'          => $user->type,
                'current_store' => $user->current_store,
            ],
            'store' => $store ? [
                'id'   => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
            ] : null,
        ]);
    }

    /**
     * Full initial snapshot of schema + data to populate the laptop's local SQLite database.
     */
    public function bootstrap(Request $request)
    {
        $user = $this->authenticateToken($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $tablesPayload = [];
        $totalRows = 0;

        foreach (self::BOOTSTRAP_TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $columns = $this->describeTableForSqlite($table);
            $rows = DB::table($table)->get()->map(fn($r) => (array) $r)->values()->all();
            $totalRows += count($rows);

            $tablesPayload[$table] = [
                'columns'     => $columns,
                'has_id'      => in_array('id', array_column($columns, 'name'), true),
                'primary_key' => $this->primaryKeyColumns($table, $columns),
                'rows'        => $rows,
            ];
        }

        return response()->json([
            'success'     => true,
            'server_time' => now()->toIso8601String(),
            'table_count' => count($tablesPayload),
            'total_rows'  => $totalRows,
            'tables'      => $tablesPayload,
        ]);
    }

    /**
     * Bidirectional sync:
     *  1) Push offline desktop changes & deletions -> online MySQL (Last-Write-Wins)
     *  2) Pull online updates since last_sync_at + active ID sets -> desktop SQLite
     */
    public function sync(Request $request)
    {
        $user = $this->authenticateToken($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $lastSyncRaw = $request->input('last_sync_at');
        $lastSyncAt  = null;
        if (!empty($lastSyncRaw)) {
            try {
                $lastSyncAt = Carbon::parse($lastSyncRaw);
            } catch (\Exception $e) {
                $lastSyncAt = null;
            }
        }

        $incomingChanges   = is_array($request->input('changes')) ? $request->input('changes') : [];
        $incomingDeletions = is_array($request->input('deletions')) ? $request->input('deletions') : [];

        $pushedUpserts = 0;
        $pushedDeletes = 0;
        $conflictsKeptOnline = 0;

        DB::beginTransaction();
        try {
            // 1. Apply Desktop -> Online upserts
            foreach (self::WRITABLE_SYNC_TABLES as $table) {
                if (empty($incomingChanges[$table]) || !is_array($incomingChanges[$table]) || !Schema::hasTable($table)) {
                    continue;
                }

                $validCols = Schema::getColumnListing($table);
                $hasId     = in_array('id', $validCols, true);
                $hasUpd    = in_array('updated_at', $validCols, true);

                foreach ($incomingChanges[$table] as $rawRow) {
                    if (!is_array($rawRow)) {
                        continue;
                    }

                    // Restrict strictly to valid server columns
                    $row = array_intersect_key($rawRow, array_flip($validCols));
                    if (empty($row)) {
                        continue;
                    }

                    $existing = null;
                    if ($hasId && isset($row['id']) && $row['id'] !== '' && $row['id'] !== null) {
                        $existing = DB::table($table)->where('id', $row['id'])->first();
                    }

                    // Natural-key fallback for offline-created records to prevent duplicates
                    if (!$existing && $table === 'chassis_numbers' && !empty($row['chassis_number'])) {
                        $existing = DB::table($table)
                            ->whereRaw('LOWER(TRIM(chassis_number)) = ?', [mb_strtolower(trim((string) $row['chassis_number']))])
                            ->first();
                    } elseif (!$existing && $table === 'chassis_orders' && !empty($row['order_number'])) {
                        $existing = DB::table($table)
                            ->where('order_number', $row['order_number'])
                            ->first();
                    }

                    if ($existing) {
                        // Conflict resolution: Last-Write-Wins on updated_at
                        if ($hasUpd && !empty($existing->updated_at) && !empty($row['updated_at'])) {
                            try {
                                $onlineTs = Carbon::parse($existing->updated_at);
                                $localTs  = Carbon::parse($row['updated_at']);
                                if ($onlineTs->greaterThan($localTs)) {
                                    $conflictsKeptOnline++;
                                    continue;
                                }
                            } catch (\Exception $e) {
                                // Proceed with update if unparseable
                            }
                        }

                        $updateData = $row;
                        unset($updateData['id']);
                        if (!empty($updateData)) {
                            DB::table($table)->where('id', $existing->id)->update($updateData);
                            $pushedUpserts++;
                        }
                    } else {
                        DB::table($table)->insert($row);
                        $pushedUpserts++;
                    }
                }
            }

            // 2. Apply Desktop -> Online deletions
            foreach ($incomingDeletions as $del) {
                if (!is_array($del)) continue;
                $table = (string) ($del['table'] ?? '');
                $rowId = $del['row_id'] ?? null;
                if (!in_array($table, self::WRITABLE_SYNC_TABLES, true) || $rowId === null || $rowId === '' || !Schema::hasTable($table)) {
                    continue;
                }
                if (!Schema::hasColumn($table, 'id')) {
                    continue;
                }

                $existing = DB::table($table)->where('id', $rowId)->first();
                if (!$existing) {
                    continue;
                }

                // Do not delete if online row was modified AFTER the offline deletion timestamp
                if (!empty($del['deleted_at']) && Schema::hasColumn($table, 'updated_at') && !empty($existing->updated_at)) {
                    try {
                        if (Carbon::parse($existing->updated_at)->greaterThan(Carbon::parse($del['deleted_at']))) {
                            $conflictsKeptOnline++;
                            continue;
                        }
                    } catch (\Exception $e) {}
                }

                DB::table($table)->where('id', $rowId)->delete();
                $pushedDeletes++;
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Push failed: ' . $e->getMessage(),
            ], 500);
        }

        // 3. Pull Online -> Desktop (all rows updated since lastSyncAt - 5s grace window, or full for small tables)
        $pullTables = [];
        $activeIds  = [];
        $pullCount  = 0;
        $since      = $lastSyncAt ? $lastSyncAt->copy()->subSeconds(5) : null;

        foreach (self::BOOTSTRAP_TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $columns = $this->describeTableForSqlite($table);
            $colNames = array_column($columns, 'name');
            $hasUpd   = in_array('updated_at', $colNames, true);
            $hasCrt   = in_array('created_at', $colNames, true);
            $hasId    = in_array('id', $colNames, true);

            $query = DB::table($table);
            if ($since && ($hasUpd || $hasCrt)) {
                $query->where(function ($q) use ($since, $hasUpd, $hasCrt) {
                    if ($hasUpd) $q->where('updated_at', '>=', $since->toDateTimeString());
                    if ($hasCrt) $q->orWhere('created_at', '>=', $since->toDateTimeString());
                });
            }

            $rows = $query->get()->map(fn($r) => (array) $r)->values()->all();
            if (!empty($rows)) {
                $pullTables[$table] = [
                    'columns'     => $columns,
                    'has_id'      => $hasId,
                    'primary_key' => $this->primaryKeyColumns($table, $columns),
                    'rows'        => $rows,
                ];
                $pullCount += count($rows);
            }

            if ($hasId && in_array($table, self::DELETION_SYNC_TABLES, true)) {
                $activeIds[$table] = DB::table($table)->pluck('id')->all();
            }
        }

        return response()->json([
            'success'     => true,
            'server_time' => now()->toIso8601String(),
            'stats'       => [
                'pushed_upserts'        => $pushedUpserts,
                'pushed_deletes'        => $pushedDeletes,
                'conflicts_kept_online' => $conflictsKeptOnline,
                'pulled_rows'           => $pullCount,
            ],
            'pull' => [
                'tables'     => $pullTables,
                'active_ids' => $activeIds,
            ],
        ]);
    }

    // ── Token Helpers (stateless HMAC signed with APP_KEY, auto-invalidated if password changes) ──

    private function issueToken(User $user): string
    {
        $payload = [
            'uid' => $user->id,
            'exp' => now()->addDays(90)->timestamp,
            'sig' => substr(hash('sha256', (string) $user->password), 0, 16),
        ];
        $encoded = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $mac     = hash_hmac('sha256', $encoded, (string) config('app.key'));
        return $encoded . '.' . $mac;
    }

    private function authenticateToken(Request $request): ?User
    {
        $auth = (string) $request->header('Authorization', '');
        if (!str_starts_with($auth, 'Bearer ')) {
            return null;
        }
        $token = trim(substr($auth, 7));
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        [$encoded, $mac] = $parts;
        $expected = hash_hmac('sha256', $encoded, (string) config('app.key'));
        if (!hash_equals($expected, $mac)) {
            return null;
        }

        $json = base64_decode(strtr($encoded, '-_', '+/'), true);
        if ($json === false) {
            return null;
        }
        $payload = json_decode($json, true);
        if (!is_array($payload) || empty($payload['uid']) || empty($payload['exp'])) {
            return null;
        }
        if ((int) $payload['exp'] < time()) {
            return null;
        }

        $user = User::find($payload['uid']);
        if (!$user) {
            return null;
        }
        $pwdSig = substr(hash('sha256', (string) $user->password), 0, 16);
        if (!hash_equals($pwdSig, (string) ($payload['sig'] ?? ''))) {
            return null;
        }
        return $user;
    }

    /**
     * Inspect table columns and map to SQLite-compatible types (works on both MySQL and SQLite).
     */
    private function describeTableForSqlite(string $table): array
    {
        $driver = DB::getDriverName();
        $result = [];

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $cols = DB::select("SHOW COLUMNS FROM `{$table}`");
            foreach ($cols as $c) {
                $t = strtolower((string) $c->Type);
                $sqliteType = 'TEXT';
                if (str_contains($t, 'int')) {
                    $sqliteType = 'INTEGER';
                } elseif (str_contains($t, 'decimal') || str_contains($t, 'float') || str_contains($t, 'double') || str_contains($t, 'numeric')) {
                    $sqliteType = 'REAL';
                } elseif (str_contains($t, 'blob') || str_contains($t, 'binary')) {
                    $sqliteType = 'BLOB';
                }
                $result[] = [
                    'name'    => $c->Field,
                    'type'    => $sqliteType,
                    'pk'      => ($c->Key === 'PRI'),
                    'autoinc' => str_contains(strtolower((string) $c->Extra), 'auto_increment'),
                ];
            }
            return $result;
        }

        // SQLite / generic fallback
        foreach (Schema::getColumnListing($table) as $colName) {
            $result[] = [
                'name'    => $colName,
                'type'    => $colName === 'id' ? 'INTEGER' : 'TEXT',
                'pk'      => $colName === 'id',
                'autoinc' => $colName === 'id',
            ];
        }
        return $result;
    }

    private function primaryKeyColumns(string $table, array $columns): array
    {
        $pks = array_values(array_column(array_filter($columns, fn($c) => !empty($c['pk'])), 'name'));
        if (!empty($pks)) {
            return $pks;
        }
        if (in_array('id', array_column($columns, 'name'), true)) {
            return ['id'];
        }
        return [];
    }
}
