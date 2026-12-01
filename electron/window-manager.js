const { BrowserWindow, nativeTheme, screen } = require('electron');

class WindowManager {
  constructor({ store, preload, appUrl }) {
    this.store = store;
    this.preload = preload;
    this.appUrl = appUrl;
    this.win = null;
    this.normalBounds = null;
    this.compact = false;
    this.focus = false;
    this.mini = false;
  }

  create() {
    const saved = this.store.get('window', {
      x: undefined, y: undefined, width: 450, height: 800,
      pinned: false, opacity: 1, exitCompletely: false
    });
    const bounds = this.validateBounds(saved);

    this.win = new BrowserWindow({
      width: bounds.width,
      height: bounds.height,
      x: bounds.x,
      y: bounds.y,
      minWidth: 350,
      minHeight: 500,
      opacity: saved.opacity ?? 1,
      frame: true,
      transparent: false,
      backgroundColor: nativeTheme.shouldUseDarkColors ? '#151112' : '#F8F7F7',
      autoHideMenuBar: true,
      show: false,
      icon: undefined,
      webPreferences: {
        preload: this.preload,
        contextIsolation: true,
        nodeIntegration: false,
        sandbox: true,
        spellcheck: false
      }
    });

    this.pinned = Boolean(saved.pinned);
    this.opacity = saved.opacity ?? 1;
    this.win.setAlwaysOnTop(this.pinned, this.pinned ? 'screen-saver' : 'normal');
    this.win.setSkipTaskbar(false);
    this.win.loadURL(this.appUrl);

    this.win.once('ready-to-show', () => {
      if (this.store.get('start-hidden', false)) this.win.hide();
      else this.win.show();
      this.sendState();
    });

    this.win.on('close', event => {
      if (!this.isQuitting) {
        event.preventDefault();
        if (this.store.get('exit-completely-on-close', false)) {
          this.isQuitting = true;
          this.storeBounds();
          this.win.close();
        } else {
          this.storeBounds();
          this.win.hide();
        }
      }
    });

    this.win.on('move', () => this.storeBounds());
    this.win.on('resize', () => this.storeBounds());
  }

  validateBounds(saved) {
    const area = screen.getPrimaryDisplay().workArea;
    let width = Math.max(350, Math.min(saved.width || 450, area.width));
    let height = Math.max(500, Math.min(saved.height || 800, area.height));
    let x = Number.isFinite(saved.x) ? saved.x : area.x + area.width - width - 24;
    let y = Number.isFinite(saved.y) ? saved.y : area.y + 24;
    if (x < area.x - width + 40) x = area.x;
    if (y < area.y) y = area.y;
    return { x, y, width, height };
  }

  storeBounds() {
    if (!this.win) return;
    const bounds = this.win.isDestroyed() ? null : this.win.getBounds();
    if (!bounds) return;
    const data = this.store.get('window', {});
    this.store.set('window', {
      ...data,
      ...bounds,
      pinned: this.pinned,
      opacity: this.opacity
    });
  }

  sendState() {
    if (this.win && !this.win.isDestroyed()) {
      this.win.webContents.send('window-state', this.getState());
    }
  }

  getState() {
    return {
      pinned: Boolean(this.pinned),
      opacity: this.opacity,
      compact: this.compact,
      focus: this.focus,
      mini: this.mini,
      maximized: this.win ? this.win.isMaximized() : false
    };
  }

  show() {
    if (!this.win) return;
    if (this.win.isMinimized()) this.win.restore();
    this.win.show();
    this.win.moveTop();
  }

  hide() {
    this.win?.hide();
  }

  toggleVisible() {
    if (!this.win) return;
    this.win.isVisible() ? this.win.hide() : this.show();
  }

  togglePin() {
    this.pinned = !this.pinned;
    this.win?.setAlwaysOnTop(this.pinned, this.pinned ? 'screen-saver' : 'normal');
    this.storeBounds();
    this.sendState();
    return this.pinned;
  }

  setPin(pinned) {
    this.pinned = Boolean(pinned);
    this.win?.setAlwaysOnTop(this.pinned, this.pinned ? 'screen-saver' : 'normal');
    this.storeBounds();
    this.sendState();
  }

  setOpacity(opacity) {
    const value = Math.max(0.6, Math.min(1, Number(opacity)));
    this.opacity = value;
    this.win?.setOpacity(value);
    this.storeBounds();
  }

  minimize() {
    this.win?.minimize();
  }

  toggleMaximize() {
    if (!this.win) return;
    this.win.isMaximized() ? this.win.unmaximize() : this.win.maximize();
  }

  requestClose() {
    if (!this.store.get('exit-completely-on-close', false)) this.win?.hide();
    else {
      this.isQuitting = true;
      this.storeBounds();
      this.win?.close();
    }
  }

  toggleCompact() {
    this.compact = !this.compact;
    this.win?.webContents.executeJavaScript(
      `(function(){document.documentElement.classList.toggle('smart-notes-compact',${this.compact});let s=document.getElementById('smartNotesCompactStyle');if(!s){s=document.createElement('style');s.id='smartNotesCompactStyle';s.textContent='.smart-notes-compact .sidebar{display:none!important}.smart-notes-compact .main-content{width:100%!important;margin-left:0!important;padding:16px!important}.smart-notes-compact .topbar{margin-bottom:12px!important}.smart-notes-compact .stats-grid,.smart-notes-compact .dashboard-grid{display:none!important}';document.head.appendChild(s)}}())`,
      true
    ).catch(() => {});
  }

  toggleFocus() {
    this.focus = !this.focus;
    const target = this.focus ? '?page=ra-generator' : '?page=dashboard';
    this.navigate(target);
  }

  toggleMini() {
    this.mini = !this.mini;
    if (this.mini) this.win?.setSize(350, 500, true);
    else this.win?.setSize(450, 800, true);
  }

  navigate(query) {
    if (!this.win) return;
    this.win.loadURL(new URL(query, this.appUrl).toString());
  }
}

module.exports = { WindowManager };
