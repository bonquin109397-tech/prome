const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('SmartNotesDesktop', {
  togglePin: () => ipcRenderer.invoke('window:pin'),
  setOpacity: opacity => ipcRenderer.invoke('window:opacity', opacity),
  minimize: () => ipcRenderer.invoke('window:minimize'),
  toggleMaximize: () => ipcRenderer.invoke('window:maximize'),
  close: () => ipcRenderer.invoke('window:close'),
  toggleCompact: () => ipcRenderer.invoke('window:compact'),
  toggleFocus: () => ipcRenderer.invoke('window:focus'),
  toggleMini: () => ipcRenderer.invoke('window:mini'),
  setStartup: enabled => ipcRenderer.invoke('settings:startup', enabled),
  setExitCompletely: enabled => ipcRenderer.invoke('settings:exit-completely', enabled),
  getSettingsState: () => ipcRenderer.invoke('settings:get-state'),
  getState: () => ipcRenderer.invoke('window:get-state')
});

function insertDesktopControls() {
  if (document.getElementById('electronDesktopControls')) return;
  const controls = document.createElement('div');
  controls.id = 'electronDesktopControls';
  controls.innerHTML = `
    <div class="electron-window-controls" role="toolbar" aria-label="Desktop window controls">
      <button data-action="pin" title="Pin window"><span class="pin-symbol">PIN</span></button>
      <select data-action="opacity" title="Window opacity" aria-label="Window opacity">
        <option value="1">100%</option><option value="0.9">90%</option>
        <option value="0.8">80%</option><option value="0.7">70%</option><option value="0.6">60%</option>
      </select>
      <button data-action="compact" title="Compact mode">COMPACT</button>
      <button data-action="focus" title="Focus mode">FOCUS</button>
      <button data-action="mini" title="Mini overlay">MINI</button>
      <button data-action="minimize" title="Minimize">−</button>
      <button data-action="maximize" title="Maximize">□</button>
      <button data-action="close" title="Close">×</button>
    </div>`;
  document.body.appendChild(controls);

  controls.querySelector('[data-action="pin"]').addEventListener('click', () => ipcRenderer.invoke('window:pin'));
  controls.querySelector('[data-action="opacity"]').addEventListener('change', event => ipcRenderer.invoke('window:opacity', Number(event.target.value)));
  controls.querySelector('[data-action="compact"]').addEventListener('click', () => ipcRenderer.invoke('window:compact'));
  controls.querySelector('[data-action="focus"]').addEventListener('click', () => ipcRenderer.invoke('window:focus'));
  controls.querySelector('[data-action="mini"]').addEventListener('click', () => ipcRenderer.invoke('window:mini'));
  controls.querySelector('[data-action="minimize"]').addEventListener('click', () => ipcRenderer.invoke('window:minimize'));
  controls.querySelector('[data-action="maximize"]').addEventListener('click', () => ipcRenderer.invoke('window:maximize'));
  controls.querySelector('[data-action="close"]').addEventListener('click', () => ipcRenderer.invoke('window:close'));

  const style = document.createElement('style');
  style.textContent = `
    #electronDesktopControls { position:fixed; z-index:2147483000; top:8px; right:8px; }
    .electron-window-controls {
      display:flex; align-items:center; gap:3px; height:34px; padding:4px;
      border:1px solid rgba(127,29,29,.16); border-radius:10px;
      background:rgba(255,255,255,.88); backdrop-filter:blur(18px);
      box-shadow:0 8px 24px rgba(40,10,12,.14); -webkit-app-region:drag;
    }
    html[data-theme="dark"] .electron-window-controls { background:rgba(33,25,27,.92); }
    .electron-window-controls button,.electron-window-controls select {
      height:26px; border:0; border-radius:7px; background:transparent;
      color:#7F1D1D; font-size:9px; font-weight:800; -webkit-app-region:no-drag;
    }
    html[data-theme="dark"] .electron-window-controls button { color:#F8F7F7 }
    .electron-window-controls button:hover { background:rgba(220,38,38,.12) }
    .electron-window-controls select { max-width:58px }
  `;
  document.head.appendChild(style);

  ipcRenderer.invoke('window:get-state').then(state => {
    controls.querySelector('[data-action="pin"]').dataset.pinned = String(state.pinned);
  });
}

ipcRenderer.on('window-state', (_event, state) => {
  document.querySelector('[data-action="pin"]')?.setAttribute('data-pinned', String(state.pinned));
});

window.addEventListener('DOMContentLoaded', insertDesktopControls);
