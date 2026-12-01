const { autoUpdater } = require('electron-updater');
const { dialog } = require('electron');

class AutoUpdater {
  constructor(windowManager, store) {
    this.windowManager = windowManager;
    this.store = store;
  }

  checkOnStartup() {
    autoUpdater.autoDownload = this.store.get('auto-update-download', true);
    autoUpdater.on('update-available', () => {
      this.windowManager.win?.webContents.executeJavaScript(
        "window.showToast?.('A SMART NOTES update is available.', 'warning')",
        true
      ).catch(() => {});
    });
    autoUpdater.on('update-downloaded', async () => {
      const result = await dialog.showMessageBox({
        type: 'info',
        title: 'Update ready',
        message: 'A new version is ready.',
        detail: 'Restart Smart Notes to install the update.',
        buttons: ['Restart now', 'Later']
      });
      if (result.response === 0) autoUpdater.quitAndInstall();
    });
    autoUpdater.on('error', () => {});
    setTimeout(() => autoUpdater.checkForUpdatesAndNotify().catch(() => {}), 5000);
  }
}

module.exports = { AutoUpdater };
