const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('motonardo', {
    getState: () => ipcRenderer.invoke('app:get-state'),
    runSetup: (payload) => ipcRenderer.invoke('setup:run', payload),
    triggerSync: () => ipcRenderer.invoke('sync:now'),
    openSetup: () => ipcRenderer.invoke('app:open-setup'),
    backToApp: () => ipcRenderer.invoke('app:back-to-app'),
    reloadView: () => ipcRenderer.invoke('view:reload'),
    goHome: () => ipcRenderer.invoke('view:home'),
    onSetupProgress: (cb) => ipcRenderer.on('setup:progress', (_e, data) => cb(data)),
    onBootProgress: (cb) => ipcRenderer.on('boot:progress', (_e, data) => cb(data)),
    onSyncStatus: (cb) => ipcRenderer.on('sync:status', (_e, data) => cb(data)),
});
