const { app, BrowserWindow, BrowserView, ipcMain, Menu, dialog, shell } = require('electron');
const path = require('path');
const fs = require('fs');
const net = require('net');
const crypto = require('crypto');
const { spawn, execFile } = require('child_process');

// Single-instance lock
const gotLock = app.requestSingleInstanceLock();
if (!gotLock) {
    app.quit();
}

const TOPBAR_HEIGHT = 42;
let mainWindow = null;
let appView = null;
let phpProcess = null;
let localPort = null;
let syncTimer = null;
let isSyncing = false;

let syncState = {
    online: false,
    syncing: false,
    pending: 0,
    lastSyncAt: null,
    statusMessage: 'Initialisation...',
    serverUrl: 'https://gestion.mobi-nardo.com',
    email: '',
};

// ── Paths (works both in dev and packaged Motonardo.exe) ──
function getResourcesRoot() {
    return app.isPackaged ? process.resourcesPath : path.join(__dirname, '..', 'bundle');
}
function getPhpExe() {
    const bundled = path.join(getResourcesRoot(), 'php', 'php.exe');
    if (fs.existsSync(bundled)) return bundled;
    return 'C:\\MAMP\\bin\\php\\php8.3.1\\php.exe';
}
function getPhpIni() {
    const bundled = path.join(getResourcesRoot(), 'php', 'php.ini');
    return fs.existsSync(bundled) ? bundled : null;
}
function getLaravelDir() {
    const bundled = path.join(getResourcesRoot(), 'laravel');
    if (fs.existsSync(bundled)) return bundled;
    return path.resolve(__dirname, '..', '..');
}
function getBridgeScript() {
    const unpacked = path.join(getResourcesRoot(), 'scripts', 'sqlite-bridge.php');
    if (fs.existsSync(unpacked)) return unpacked;
    // Extract out of app.asar via Node fs into userData so external php.exe can execute it
    const bundled = path.join(__dirname, '..', 'scripts', 'sqlite-bridge.php');
    const extracted = path.join(getDataDir(), 'sqlite-bridge.php');
    try {
        fs.writeFileSync(extracted, fs.readFileSync(bundled));
        return extracted;
    } catch (e) {
        return bundled;
    }
}
function getIconPath() {
    const ico = path.join(__dirname, '..', 'assets', 'icon.ico');
    if (fs.existsSync(ico)) return ico;
    return path.join(__dirname, '..', 'assets', 'icon.png');
}
function getDataDir() {
    const dir = path.join(app.getPath('userData'), 'MotonardoData');
    fs.mkdirSync(dir, { recursive: true });
    return dir;
}
function getConfigPath() {
    return path.join(getDataDir(), 'config.json');
}
function getDbPath() {
    return path.join(getDataDir(), 'database.sqlite');
}

function loadConfig() {
    try {
        if (fs.existsSync(getConfigPath())) {
            return JSON.parse(fs.readFileSync(getConfigPath(), 'utf8'));
        }
    } catch (e) {}
    return {};
}
function saveConfig(cfg) {
    fs.writeFileSync(getConfigPath(), JSON.stringify(cfg, null, 2), 'utf8');
}

// ── Helper: run sqlite-bridge.php via bundled PHP ──
function runBridge(args) {
    return new Promise((resolve, reject) => {
        const phpExe = getPhpExe();
        const phpDir = path.dirname(phpExe);
        const phpIni = getPhpIni();
        const extDir = path.join(phpDir, 'ext');
        const fullArgs = [];
        if (phpIni) {
            fullArgs.push('-c', phpIni);
        }
        if (fs.existsSync(extDir)) {
            fullArgs.push('-d', `extension_dir=${extDir}`);
        }
        fullArgs.push(getBridgeScript(), ...args);

        execFile(phpExe, fullArgs, { cwd: phpDir, maxBuffer: 50 * 1024 * 1024, windowsHide: true }, (err, stdout, stderr) => {
            if (err) {
                return reject(new Error(stderr || err.message));
            }
            const clean = String(stdout || '').trim();
            try {
                resolve(JSON.parse(clean));
            } catch (e) {
                reject(new Error('Invalid bridge output: ' + clean.slice(0, 300)));
            }
        });
    });
}

// ── Helper: find free local port ──
function findFreePort(startPort = 18450) {
    return new Promise((resolve, reject) => {
        const srv = net.createServer();
        srv.unref();
        srv.on('error', () => resolve(findFreePort(startPort + 1)));
        srv.listen(startPort, '127.0.0.1', () => {
            const port = srv.address().port;
            srv.close(() => resolve(port));
        });
    });
}

// ── Prepare writable storage inside %APPDATA% (100% safe when installed in C:\Program Files\) ──
function ensureWritableStorage() {
    const storageRoot = path.join(getDataDir(), 'storage');
    const subdirs = [
        'app/public',
        'framework/cache/data',
        'framework/sessions',
        'framework/testing',
        'framework/views',
        'logs',
        'uploads/logo',
        'uploads/brand_image',
        'uploads/category_image',
        'uploads/family_image',
    ];
    for (const sd of subdirs) {
        fs.mkdirSync(path.join(storageRoot, sd), { recursive: true });
    }
    const installedMarker = path.join(storageRoot, 'installed');
    if (!fs.existsSync(installedMarker)) {
        fs.writeFileSync(installedMarker, 'desktop-installed', 'utf8');
    }
    return storageRoot;
}

function buildDesktopPhpEnv(port, cfg) {
    const dbPath = getDbPath().replace(/\\/g, '/');
    const storageRoot = ensureWritableStorage();
    let appKey = cfg.appKey;
    if (!appKey) {
        appKey = 'base64:' + crypto.randomBytes(32).toString('base64');
        cfg.appKey = appKey;
        saveConfig(cfg);
    }

    return {
        ...process.env,
        APP_NAME: 'Motonardo Desktop',
        APP_ENV: 'local',
        APP_KEY: appKey,
        APP_DEBUG: 'false',
        APP_URL: `http://127.0.0.1:${port}`,
        LOG_CHANNEL: 'single',
        LOG_LEVEL: 'error',
        DB_CONNECTION: 'sqlite',
        DB_DATABASE: dbPath,
        DB_FOREIGN_KEYS: 'false',
        BROADCAST_DRIVER: 'log',
        CACHE_DRIVER: 'file',
        CACHE_STORE: 'file',
        FILESYSTEM_DISK: 'local',
        QUEUE_CONNECTION: 'sync',
        SESSION_DRIVER: 'file',
        SESSION_LIFETIME: '43200',
        SESSION_EXPIRE_ON_CLOSE: 'false',
        CHASSIS_EDIT_PIN: '1234',
        MOTONARDO_STORAGE_PATH: storageRoot,
        VIEW_COMPILED_PATH: path.join(storageRoot, 'framework', 'views'),
    };
}

// ── Start Embedded PHP Server ──
async function startLocalPhpServer(cfg) {
    if (phpProcess && localPort) {
        return localPort;
    }

    localPort = await findFreePort(18450);
    const phpEnv = buildDesktopPhpEnv(localPort, cfg);

    const phpExe = getPhpExe();
    const phpDir = path.dirname(phpExe);
    const phpIni = getPhpIni();
    const extDir = path.join(phpDir, 'ext');
    const laravelDir = getLaravelDir();
    const router = path.join(laravelDir, 'desktop-router.php');

    const args = [];
    if (phpIni) args.push('-c', phpIni);
    if (fs.existsSync(extDir)) args.push('-d', `extension_dir=${extDir}`);
    args.push('-S', `127.0.0.1:${localPort}`, '-t', path.join(laravelDir, 'public'));
    if (fs.existsSync(router)) {
        args.push(router);
    }

    phpProcess = spawn(phpExe, args, {
        cwd: laravelDir,
        env: phpEnv,
        windowsHide: true,
        stdio: 'ignore',
    });

    phpProcess.on('exit', () => {
        phpProcess = null;
    });

    // Wait until local port responds
    for (let i = 0; i < 60; i++) {
        const ready = await new Promise((res) => {
            const s = net.connect(localPort, '127.0.0.1');
            s.on('connect', () => { s.destroy(); res(true); });
            s.on('error', () => { res(false); });
        });
        if (ready) return localPort;
        await new Promise((r) => setTimeout(r, 150));
    }
    throw new Error('Le serveur local PHP n\'a pas démarré à temps.');
}

function stopLocalPhpServer() {
    if (phpProcess) {
        try { phpProcess.kill(); } catch (e) {}
        phpProcess = null;
    }
}

function broadcastSyncStatus() {
    if (mainWindow && !mainWindow.isDestroyed()) {
        mainWindow.webContents.send('sync:status', syncState);
    }
}

// ── HTTP JSON helper with timeout ──
async function fetchJson(url, options = {}, timeoutMs = 15000) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    try {
        const res = await fetch(url, { ...options, signal: controller.signal });
        const text = await res.text();
        let data = null;
        try { data = JSON.parse(text); } catch (e) {}
        return { ok: res.ok, status: res.status, data, text };
    } finally {
        clearTimeout(timer);
    }
}

// ── Bidirectional Sync Cycle (Push offline edits -> Pull online edits) ──
async function runBidirectionalSync(force = false) {
    const cfg = loadConfig();
    if (!cfg.serverUrl || !cfg.token || !fs.existsSync(getDbPath())) {
        return { success: false, status: syncState };
    }
    if (isSyncing) {
        return { success: true, status: syncState };
    }

    // Check pending count locally first
    try {
        const pRes = await runBridge(['pending-count', getDbPath()]);
        syncState.pending = pRes.pending || 0;
    } catch (e) {}

    // 1. Fast online ping
    const baseUrl = cfg.serverUrl.replace(/\/+$/, '');
    let online = false;
    try {
        const ping = await fetchJson(`${baseUrl}/api/desktop-sync/ping`, {
            headers: { 'Accept': 'application/json' },
        }, 5000);
        online = ping.ok && ping.data && ping.data.ok;
    } catch (e) {
        online = false;
    }

    syncState.online = online;
    if (!online) {
        syncState.statusMessage = 'Mode hors-ligne actif';
        broadcastSyncStatus();
        return { success: false, status: syncState };
    }

    // Only sync if forced, pending local edits exist, or >45s since last sync
    const lastMs = cfg.lastSyncAt ? new Date(cfg.lastSyncAt).getTime() : 0;
    if (!force && syncState.pending === 0 && (Date.now() - lastMs) < 45000) {
        broadcastSyncStatus();
        return { success: true, status: syncState };
    }

    isSyncing = true;
    syncState.syncing = true;
    broadcastSyncStatus();

    try {
        // 2. Export offline local changes & deletions
        const exported = await runBridge(['export-changes', getDbPath()]);
        const maxLogId = exported.max_log_id || 0;

        // 3. Call online /api/desktop-sync/sync
        const syncRes = await fetchJson(`${baseUrl}/api/desktop-sync/sync`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'Authorization': `Bearer ${cfg.token}`,
            },
            body: JSON.stringify({
                last_sync_at: cfg.lastSyncAt || null,
                changes: exported.changes || {},
                deletions: exported.deletions || [],
            }),
        }, 60000);

        if (!syncRes.ok || !syncRes.data || !syncRes.data.success) {
            throw new Error((syncRes.data && syncRes.data.message) || `HTTP ${syncRes.status}`);
        }

        // 4. Write pull payload to temp file & apply to local SQLite
        const tmpFile = path.join(getDataDir(), 'last-pull.json');
        fs.writeFileSync(tmpFile, JSON.stringify(syncRes.data), 'utf8');
        const applied = await runBridge(['apply-pull', getDbPath(), tmpFile, String(maxLogId)]);
        try { fs.unlinkSync(tmpFile); } catch (e) {}

        const newTime = applied.server_time || syncRes.data.server_time || new Date().toISOString();
        cfg.lastSyncAt = newTime;
        saveConfig(cfg);

        const pRes2 = await runBridge(['pending-count', getDbPath()]);
        const st = syncRes.data.stats || {};
        syncState.pending = pRes2.pending || 0;
        syncState.lastSyncAt = newTime;
        syncState.statusMessage = `↑${(st.pushed_upserts || 0) + (st.pushed_deletes || 0)} ↓${applied.applied_rows || 0}`;
    } catch (e) {
        syncState.statusMessage = 'Synchro différée';
    } finally {
        isSyncing = false;
        syncState.syncing = false;
        broadcastSyncStatus();
    }

    return { success: true, status: syncState };
}

function startAutoSyncLoop() {
    if (syncTimer) clearInterval(syncTimer);
    syncTimer = setInterval(() => {
        runBidirectionalSync(false);
    }, 20000);
    setTimeout(() => runBidirectionalSync(true), 2500);
}

// ── Window & Embedded App View Management ──
function resizeAppView() {
    if (!mainWindow || !appView || mainWindow.isDestroyed()) return;
    const [w, h] = mainWindow.getContentSize();
    appView.setBounds({ x: 0, y: TOPBAR_HEIGHT, width: w, height: Math.max(100, h - TOPBAR_HEIGHT) });
}

function detachAppView() {
    if (mainWindow && appView && !mainWindow.isDestroyed()) {
        try { mainWindow.removeBrowserView(appView); } catch (e) {}
    }
    appView = null;
}

async function openMainAppShell(cfg) {
    // Show the topbar + branded splash loader immediately so user never sees a blank screen
    detachAppView();
    await mainWindow.loadFile(path.join(__dirname, 'shell.html'));

    const port = await startLocalPhpServer(cfg);

    appView = new BrowserView({
        webPreferences: {
            contextIsolation: true,
            nodeIntegration: false,
        },
    });

    // Attach BrowserView only once the first page finishes rendering (seamless transition from splash loader)
    let attached = false;
    const attachNow = () => {
        if (attached || !mainWindow || mainWindow.isDestroyed() || !appView) return;
        attached = true;
        mainWindow.setBrowserView(appView);
        resizeAppView();
    };
    appView.webContents.once('did-finish-load', attachNow);
    appView.webContents.once('did-fail-load', attachNow);
    setTimeout(attachNow, 5000);

    // Open target="_blank" (e.g. invoices / storefront) cleanly in a new Electron window
    appView.webContents.setWindowOpenHandler(({ url }) => {
        if (url.startsWith(`http://127.0.0.1:${port}`)) {
            const child = new BrowserWindow({
                width: 1100,
                height: 820,
                icon: getIconPath(),
                title: 'Motonardo — Document',
                autoHideMenuBar: true,
            });
            child.loadURL(url);
            return { action: 'deny' };
        }
        shell.openExternal(url);
        return { action: 'deny' };
    });

    // Open /dashboard directly (keeps user logged in across restarts; redirects to /login only if signed out)
    appView.webContents.loadURL(`http://127.0.0.1:${port}/dashboard`);

    syncState.serverUrl = cfg.serverUrl;
    syncState.email = cfg.email || '';
    syncState.lastSyncAt = cfg.lastSyncAt || null;
    broadcastSyncStatus();
    startAutoSyncLoop();
}

async function openSetupWizard() {
    detachAppView();
    await mainWindow.loadFile(path.join(__dirname, 'setup.html'));
}

async function createMainWindow() {
    Menu.setApplicationMenu(null);
    mainWindow = new BrowserWindow({
        width: 1360,
        height: 860,
        minWidth: 1024,
        minHeight: 680,
        title: 'Motonardo Desktop',
        icon: getIconPath(),
        backgroundColor: '#0f172a',
        webPreferences: {
            preload: path.join(__dirname, 'preload.js'),
            contextIsolation: true,
            nodeIntegration: false,
        },
    });

    mainWindow.on('resize', resizeAppView);
    mainWindow.on('maximize', () => setTimeout(resizeAppView, 50));
    mainWindow.on('unmaximize', () => setTimeout(resizeAppView, 50));

    try {
        const cfg = loadConfig();
        if (cfg.serverUrl && cfg.token && fs.existsSync(getDbPath())) {
            await openMainAppShell(cfg);
        } else {
            await openSetupWizard();
        }
    } catch (err) {
        dialog.showErrorBox('Erreur de démarrage Motonardo', err.message || String(err));
        await openSetupWizard();
    }
}

// ── IPC Handlers ──
ipcMain.handle('app:get-state', () => {
    const cfg = loadConfig();
    return {
        ...syncState,
        serverUrl: cfg.serverUrl || syncState.serverUrl,
        email: cfg.email || '',
        lastSyncAt: cfg.lastSyncAt || syncState.lastSyncAt,
        isConfigured: !!(cfg.serverUrl && cfg.token && fs.existsSync(getDbPath())),
    };
});

ipcMain.handle('setup:run', async (_e, { serverUrl, email, password }) => {
    const sendProgress = (percent, message) => {
        if (mainWindow && !mainWindow.isDestroyed()) {
            mainWindow.webContents.send('setup:progress', { percent, message });
        }
    };

    try {
        const cleanUrl = String(serverUrl || '').trim().replace(/\/+$/, '');
        if (!cleanUrl.startsWith('http://') && !cleanUrl.startsWith('https://')) {
            return { success: false, message: 'URL invalide. Exemple : https://gestion.mobi-nardo.com' };
        }

        // Step 1: Authenticate against online server
        sendProgress(20, 'Authentification sur ' + cleanUrl + ' ...');
        const loginRes = await fetchJson(`${cleanUrl}/api/desktop-sync/login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ email, password }),
        }, 20000);

        if (!loginRes.ok || !loginRes.data || !loginRes.data.success) {
            return {
                success: false,
                message: (loginRes.data && loginRes.data.message)
                    || `Impossible de se connecter (${loginRes.status}). Vérifiez que l'API desktop-sync est déployée sur ${cleanUrl} et que vos identifiants sont corrects.`,
            };
        }

        const token = loginRes.data.token;

        // Step 2: Download full database snapshot from online server
        sendProgress(50, 'Téléchargement des données en ligne (stock, commandes, factures, finances)...');
        const bootRes = await fetchJson(`${cleanUrl}/api/desktop-sync/bootstrap`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Authorization': `Bearer ${token}`,
            },
        }, 90000);

        if (!bootRes.ok || !bootRes.data || !bootRes.data.success) {
            return {
                success: false,
                message: (bootRes.data && bootRes.data.message) || 'Erreur lors du téléchargement de la base de données.',
            };
        }

        // Step 3: Build local SQLite database & install offline sync triggers
        sendProgress(78, `Importation locale (${bootRes.data.total_rows || 0} lignes dans ${bootRes.data.table_count || 0} tables)...`);
        const tmpBoot = path.join(getDataDir(), 'bootstrap.json');
        fs.writeFileSync(tmpBoot, JSON.stringify(bootRes.data), 'utf8');
        const imported = await runBridge(['bootstrap', getDbPath(), tmpBoot]);
        try { fs.unlinkSync(tmpBoot); } catch (e) {}

        const cfg = loadConfig();
        cfg.serverUrl = cleanUrl;
        cfg.email = email;
        cfg.token = token;
        cfg.lastSyncAt = imported.server_time || bootRes.data.server_time || new Date().toISOString();
        saveConfig(cfg);

        // Step 4: Launch embedded local PHP server + app shell
        sendProgress(94, 'Démarrage de Motonardo en mode hors-ligne...');
        await openMainAppShell(cfg);
        return { success: true };
    } catch (err) {
        return {
            success: false,
            message: 'Erreur de connexion : ' + (err.message || String(err)),
        };
    }
});

ipcMain.handle('sync:now', async () => {
    const res = await runBidirectionalSync(true);
    if (res.success && appView && !appView.webContents.isDestroyed()) {
        // Soft-notify without forcefully interrupting user's current form
    }
    return res;
});

ipcMain.handle('app:open-setup', async () => {
    await openSetupWizard();
    return { success: true };
});

ipcMain.handle('app:back-to-app', async () => {
    const cfg = loadConfig();
    if (cfg.serverUrl && cfg.token && fs.existsSync(getDbPath())) {
        await openMainAppShell(cfg);
    }
    return { success: true };
});

ipcMain.handle('view:reload', () => {
    if (appView && !appView.webContents.isDestroyed()) {
        appView.webContents.reload();
    }
});

ipcMain.handle('view:home', () => {
    if (appView && !appView.webContents.isDestroyed() && localPort) {
        appView.webContents.loadURL(`http://127.0.0.1:${localPort}/dashboard`);
    }
});

// ── App Lifecycle ──
app.on('second-instance', () => {
    if (mainWindow) {
        if (mainWindow.isMinimized()) mainWindow.restore();
        mainWindow.focus();
    }
});

app.whenReady().then(createMainWindow);

app.on('before-quit', () => {
    if (syncTimer) clearInterval(syncTimer);
    stopLocalPhpServer();
});

app.on('window-all-closed', () => {
    stopLocalPhpServer();
    app.quit();
});
