const { app } = require('electron');
const fs = require('fs');
const path = require('path');

class Store {
  constructor() {
    const directory = app.getPath('userData');
    fs.mkdirSync(directory, { recursive: true });
    this.file = path.join(directory, 'smart-notes-settings.json');
    this.data = this.load();
  }

  load() {
    try {
      return JSON.parse(fs.readFileSync(this.file, 'utf8'));
    } catch {
      return {};
    }
  }

  get(key, fallback) {
    return Object.prototype.hasOwnProperty.call(this.data, key) ? this.data[key] : fallback;
  }

  set(key, value) {
    this.data[key] = value;
    fs.writeFileSync(this.file, JSON.stringify(this.data, null, 2), 'utf8');
  }
}

module.exports = Store;
