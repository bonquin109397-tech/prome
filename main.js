const { app, BrowserWindow, globalShortcut, ipcMain, shell } = require('electron');
const path = require('path');
const { WindowManager } = require('./electron/window-manager');
const { TrayManager } = require('./electron/tray-manager');
const { ServerManager } = require('./electron/server-manager');
const { StartupManager } = require('./electron/startup-manager');
const { AutoUpdater } = require('./electron/auto-updater');
const Store = require('./electron/store');

app.setAppUserModelId('com.smartnotes.desktop');

let windowManager;
let trayManager;
let serverManager;
let updater;
const store = new Store({ name: 'smart-notes-settings' });
const isDev = !app.isPackaged;
const projectRoot = isDev
  ? __dirname
  : path.join(process.resourcesPath, 'app');

async function createApplication() {
  serverManager = new ServerManager({ projectRoot, store });
  await serverManager.start();

  windowManager = new WindowManager({
    store,
    preload: path.join(__dirname, 'preload.js'),
    appUrl: await serverManager.readyUrl()
  });
  windowManager.create();

  trayManager = new TrayManager({
    windowManager,
    store,
    iconPath: path.join(projectRoot, 'assets', 'app-icon.png')
  });
  trayManager.create();

  registerShortcuts();

  if (!isDev) {
    updater = new AutoUpdater(windowManager, store);
    updater.checkOnStartup();
  }
}

function registerShortcuts() {
  globalShortcut.register('CommandOrControl+Shift+S', () => windowManager.toggleVisible());
  globalShortcut.register('CommandOrControl+Shift+P', () => windowManager.togglePin());
  globalShortcut.register('CommandOrControl+Shift+R', () => windowManager.navigate('?page=ra-generator'));
  globalShortcut.register('CommandOrControl+Shift+N', () => windowManager.navigate('?page=quick-notes'));
  globalShortcut.register('CommandOrControl+Shift+F', () => windowManager.toggleFocus());
  globalShortcut.register('CommandOrControl+Shift+M', () => windowManager.toggleMini());
}

app.on('ready', createApplication);

app.on('activate', () => {
  if (windowManager) windowManager.show();
});

app.on('before-quit', () => {
  globalShortcut.unregisterAll();
  serverManager?.stop();
});

app.on('window-all-closed', () => {
  // Tray mode intentionally keeps the application running on Windows.
});

ipcMain.handle('window:pin', () => windowManager.togglePin());
ipcMain.handle('window:opacity', (_event, opacity) => windowManager.setOpacity(opacity));
ipcMain.handle('window:minimize', () => windowManager.minimize());
ipcMain.handle('window:maximize', () => windowManager.toggleMaximize());
ipcMain.handle('window:close', () => windowManager.requestClose());
ipcMain.handle('window:compact', () => windowManager.toggleCompact());
ipcMain.handle('window:focus', () => windowManager.toggleFocus());
ipcMain.handle('window:mini', () => windowManager.toggleMini());
ipcMain.handle('settings:startup', (_event, enabled) => StartupManager.setEnabled(enabled));
ipcMain.handle('settings:exit-completely', (_event, enabled) => store.set('exit-completely-on-close', enabled));

ipcMain.handle('window:get-state', () => windowManager.getState());
ipcMain.handle('settings:get-state', () => ({
  launchAtStartup: StartupManager.isEnabled(),
  exitCompletely: store.get('exit-completely-on-close', false)
}));
ipcMain.on('open-external', (_event, url) => {
  if (/^https?:\/\//i.test(url)) shell.openExternal(url);
});
