const { app } = require('electron');

class StartupManager {
  static setEnabled(enabled) {
    if (!app.isPackaged) return false;
    app.setLoginItemSettings({
      openAtLogin: Boolean(enabled),
      path: process.execPath,
      args: ['--processStart', 'Smart Notes.exe']
    });
    return enabled;
  }

  static isEnabled() {
    if (!app.isPackaged) return false;
    return app.getLoginItemSettings().openAtLogin;
  }
}

module.exports = { StartupManager };
