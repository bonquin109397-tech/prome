class PinManager {
  constructor(browserWindow) {
    this.browserWindow = browserWindow;
  }

  setPinned(pinned) {
    this.browserWindow.setAlwaysOnTop(
      Boolean(pinned),
      pinned ? 'screen-saver' : 'normal'
    );
  }
}

module.exports = { PinManager };
