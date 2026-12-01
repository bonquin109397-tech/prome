const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const path = require('path');

class ServerManager {
  constructor({ projectRoot, store }) {
    this.projectRoot = projectRoot;
    this.store = store;
    this.phpProcess = null;
    this.host = '127.0.0.1';
    this.port = Number(process.env.SMART_NOTES_PORT || 8080);
  }

  findPhp() {
    const candidates = [
      process.env.PHP_EXECUTABLE,
      'C:\\xampp\\php\\php.exe',
      'C:\\laragon\\bin\\php\\php.exe'
    ].filter(Boolean);
    return candidates.find(candidate => fs.existsSync(candidate));
  }

  findXampp() {
    for (const root of ['C:\\xampp', process.env.XAMPP_ROOT].filter(Boolean)) {
      if (fs.existsSync(path.join(root, 'apache_start.bat'))) return root;
    }
    return null;
  }

  startBackgroundServers() {
    const xampp = this.findXampp();
    if (!xampp) return;
    try {
      spawn('cmd.exe', ['/d', '/c', 'start', '""', path.join(xampp, 'mysql_start.bat')], {
        cwd: xampp, detached: true, windowsHide: true, stdio: 'ignore'
      }).unref();
      spawn('cmd.exe', ['/d', '/c', 'start', '""', path.join(xampp, 'apache_start.bat')], {
        cwd: xampp, detached: true, windowsHide: true, stdio: 'ignore'
      }).unref();
    } catch (error) {
      console.error('Unable to start XAMPP services:', error.message);
    }
  }

  async start() {
    this.startBackgroundServers();
    const php = this.findPhp();
    if (!php) {
      throw new Error('PHP was not found. Install XAMPP or set PHP_EXECUTABLE.');
    }

    this.phpProcess = spawn(php, ['-S', `${this.host}:${this.port}`, '-t', this.projectRoot], {
      cwd: this.projectRoot,
      env: {
        ...process.env,
        APP_BASE_URL: ''
      },
      detached: false,
      windowsHide: true,
      stdio: ['ignore', 'pipe', 'pipe']
    });

    this.phpProcess.on('exit', code => {
      if (code && code !== 0) console.error(`Local PHP server exited with code ${code}`);
    });
  }

  async readyUrl(timeoutMs = 15000) {
    const url = `http://${this.host}:${this.port}/setup.php`;
    const started = Date.now();
    while (Date.now() - started < timeoutMs) {
      const ready = await new Promise(resolve => {
        const request = http.get(url, response => {
          response.resume();
          resolve(response.statusCode > 0);
        });
        request.on('error', () => resolve(false));
        request.setTimeout(1000, () => {
          request.destroy();
          resolve(false);
        });
      });
      if (ready) return `http://${this.host}:${this.port}/login.php`;
      await new Promise(resolve => setTimeout(resolve, 250));
    }
    throw new Error('The local PHP application did not start.');
  }

  stop() {
    if (this.phpProcess && !this.phpProcess.killed) {
      this.phpProcess.kill();
      this.phpProcess = null;
    }
  }
}

module.exports = { ServerManager };
