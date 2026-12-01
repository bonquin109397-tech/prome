const { Tray, Menu, nativeImage, app } = require('electron');

class TrayManager {
  constructor({ windowManager, store, iconPath }) {
    this.windowManager = windowManager;
    this.store = store;
    this.iconPath = iconPath;
    this.tray = null;
  }

  create() {
    let image = null;
    try {
      const fs = require('fs');
      if (fs.existsSync(this.iconPath)) image = nativeImage.createFromPath(this.iconPath);
    } catch {}
    if (!image || image.isEmpty()) {
      image = nativeImage.createEmpty();
    }
    this.tray = new Tray(image);
    this.tray.setToolTip('SMART Notes Productivity Assistant');
    this.tray.on('click', () => this.windowManager.show());
    this.refresh();
    this.refreshTimer = setInterval(() => this.refresh(), 3000);
  }

  refresh() {
    const state = this.windowManager.getState();
    const menu = Menu.buildFromTemplate([
      { label: 'Show Smart Notes', click: () => this.windowManager.show() },
      { label: 'Hide Smart Notes', click: () => this.windowManager.hide() },
      { type: 'separator' },
      { label: state.pinned ? 'Unpin Window' : 'Pin Window', click: () => this.windowManager.togglePin() },
      { label: 'Compact Mode', type: 'checkbox', checked: state.compact, click: () => this.windowManager.toggleCompact() },
      { label: 'Focus Mode', type: 'checkbox', checked: state.focus, click: () => this.windowManager.toggleFocus() },
      { label: 'Mini Overlay Mode', type: 'checkbox', checked: state.mini, click: () => this.windowManager.toggleMini() },
      { type: 'separator' },
      { label: 'Exit Application', click: () => {
        this.store.set('exit-completely-on-close', true);
        app.quit();
      }}
    ]);
    this.tray.setContextMenu(menu);
  }
}

module.exports = { TrayManager };
