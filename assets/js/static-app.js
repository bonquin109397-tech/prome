(() => {
  'use strict';

  const STORAGE_KEY = 'smartNotesBrowserEdition';
  const builtinTemplates = [
    ['BLURRY ID', 'COMMON ISSUES', 'CANDIDATE ID IN THE SYSTEM CHECK IS BLURRY. ADVISED CANDIDATE TO EXIT THE APPLICATION AND REPEAT THE SYSTEM CHECK.'],
    ['PREVIOUS AGENT', 'COMMON ISSUES', 'CANDIDATE PREVIOUSLY SPOKE WITH ANOTHER AGENT. PROCEEDED WITH CURRENT CHECK.'],
    ['BLURRY SYSTEM CHECK', 'TECHNICAL ISSUES', 'SYSTEM CHECK IMAGE WAS BLURRY. ADVISED CANDIDATE TO EXIT AND REPEAT THE SYSTEM CHECK.'],
    ['POOR INTERNET', 'NETWORK ISSUES', 'CANDIDATE INTERNET CONNECTION IS UNSTABLE OR POOR.'],
    ['ENVIRONMENT NOT READY', 'ENVIRONMENT ISSUES', 'CANDIDATE ENVIRONMENT WAS NOT READY FOR THE EXAM.'],
    ['WINDOW VISIBLE', 'ENVIRONMENT ISSUES', 'WINDOW IS VISIBLE IN THE CANDIDATE CAMERA VIEW.'],
    ['MULTIPLE MONITORS', 'ENVIRONMENT ISSUES', 'MULTIPLE MONITORS WERE VISIBLE. CANDIDATE WAS ADVISED TO REMOVE OR TURN OFF ADDITIONAL MONITORS.'],
    ['PHONE NON-COMPLIANT', 'PHONE ISSUES', 'CANDIDATE PHONE LOCATION DID NOT MEET EXAM REQUIREMENTS.'],
    ['TABLE NOT CLEARED', 'ENVIRONMENT ISSUES', 'WORKSPACE TABLE WAS NOT CLEARED.'],
    ['SYSTEM CHECK FAILED', 'TECHNICAL ISSUES', 'CANDIDATE SYSTEM CHECK FAILED.'],
    ['CHAT NOT WORKING', 'TECHNICAL ISSUES', 'CHAT FEATURE WAS NOT RESPONSIVE.'],
    ['TECHNICAL ISSUE', 'TECHNICAL ISSUES', 'CANDIDATE EXPERIENCED A TECHNICAL ISSUE DURING THE CHECK.'],
    ['APPLICATION ISSUE', 'TECHNICAL ISSUES', 'CANDIDATE APPLICATION WAS NOT WORKING AS EXPECTED.'],
    ['NETWORK DISCONNECTED', 'NETWORK ISSUES', 'CANDIDATE NETWORK DISCONNECTED DURING THE SESSION.'],
    ['AUTO DISCONNECTED', 'TECHNICAL ISSUES', 'CANDIDATE WAS AUTOMATICALLY DISCONNECTED.'],
    ['CAMERA ISSUE', 'TECHNICAL ISSUES', 'CANDIDATE CAMERA WAS NOT FUNCTIONING OR VIEWABLE.'],
    ['MICROPHONE ISSUE', 'TECHNICAL ISSUES', 'CANDIDATE MICROPHONE WAS NOT FUNCTIONING OR AUDIBLE.']
  ];

  const emptyState = () => ({
    notes: [],
    practices: [],
    rules: [],
    favorites: [],
    theme: 'light'
  });

  function readState() {
    try {
      const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
      return saved && typeof saved === 'object' ? { ...emptyState(), ...saved } : emptyState();
    } catch {
      return emptyState();
    }
  }

  let state = readState();
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const escapeHtml = value => String(value).replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[char]);
  const makeId = () => `${Date.now()}-${Math.random().toString(16).slice(2)}`;

  function analyzeGuidelines(documentText, exam, practiceId) {
    const relevantPattern = /\b(calculator|white\s*board|scratch\s*paper|paper|pen|pencil|water|beverages?|drinks?|food|phone|mobile\s+device|headphones?|earbuds?|monitor|screen|desk|table|room|window|door|break|restroom|bathroom|identification|passport|accommodation|notes?|books?)\b/i;
    const allowedPattern = /\b(allowed|permitted|may\s+use|can\s+use|acceptable|authorized)\b/i;
    const prohibitedPattern = /\b(prohibited|forbidden|not\s+allowed|not\s+permitted|may\s+not|must\s+not|do\s+not|cannot\s+use|not\s+authorized)\b/i;
    const conditionalPattern = /\b(if|unless|provided\s+that|only\s+if|only\s+when|conditional(?:ly)?)\b/i;
    const sentences = documentText
      .split(/\r?\n/)
      .flatMap(line => line.split(/(?<=[.!?])\s+(?=[A-Z0-9])/))
      .map(sentence => sentence.trim())
      .filter(Boolean);

    const rules = [];
    for (const sentence of sentences) {
      if (!relevantPattern.test(sentence)) continue;

      let ruleStatus = 'UNKNOWN';
      if (conditionalPattern.test(sentence)) {
        ruleStatus = 'CONDITIONAL';
      } else if (prohibitedPattern.test(sentence)) {
        ruleStatus = 'PROHIBITED';
      } else if (allowedPattern.test(sentence)) {
        ruleStatus = 'ALLOWED';
      }

      let category = 'SPECIAL_INSTRUCTION';
      if (/\b(accommodation)\b/i.test(sentence)) category = 'ACCOMMODATION';
      else if (/\b(phone|mobile\s+device)\b/i.test(sentence)) category = 'PHONE_RULE';
      else if (/\b(room|window|door|desk|table|monitor|screen)\b/i.test(sentence)) category = 'ENVIRONMENT_RULE';
      else if (/\b(identification|passport)\b/i.test(sentence)) category = 'ID_RULE';
      else if (/\b(calculator|white\s*board|scratch\s*paper|paper|pen|pencil|water|beverages?|drinks?|food|headphones?|earbuds?|notes?|books?)\b/i.test(sentence)) category = 'TESTING_MATERIAL';

      rules.push({
        id: makeId(),
        practiceId,
        exam,
        category,
        description: sentence,
        source: sentence,
        ruleStatus,
        status: 'NEEDS REVIEW',
        origin: 'AUTO',
        created: new Date().toISOString()
      });
    }

    return {
      rules,
      analyzedAt: new Date().toISOString(),
      status: 'NEEDS REVIEW',
      provider: 'BROWSER_EXPLICIT_PATTERN_MATCHER'
    };
  }

  function parseExpirationDate(input) {
    const text = String(input || '').trim();
    let year;
    let month;
    let day;
    let match;

    if ((match = text.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/))) {
      year = Number(match[1]);
      month = Number(match[2]) - 1;
      day = Number(match[3]);
    } else if ((match = text.match(/^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/))) {
      month = Number(match[1]) - 1;
      day = Number(match[2]);
      year = Number(match[3]);
    } else {
      const monthNames = {
        jan: 0, january: 0, feb: 1, february: 1, mar: 2, march: 2,
        apr: 3, april: 3, may: 4, jun: 5, june: 5, jul: 6, july: 6,
        aug: 7, august: 7, sep: 8, sept: 8, september: 8, oct: 9,
        october: 9, nov: 10, november: 10, dec: 11, december: 11
      };
      if ((match = text.match(/^([a-z]+)\s+(\d{1,2}),?\s+(\d{4})$/i))) {
        month = monthNames[match[1].toLowerCase()];
        day = Number(match[2]);
        year = Number(match[3]);
      } else if ((match = text.match(/^(\d{1,2})\s+([a-z]+),?\s+(\d{4})$/i))) {
        day = Number(match[1]);
        month = monthNames[match[2].toLowerCase()];
        year = Number(match[3]);
      } else {
        return null;
      }
    }

    if (!Number.isInteger(month) || month < 0 || month > 11 || day < 1 || day > 31 || year < 1) return null;
    const date = new Date(0);
    date.setUTCHours(0, 0, 0, 0);
    date.setUTCFullYear(year, month, day);
    if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month || date.getUTCDate() !== day) return null;

    return new Intl.DateTimeFormat('en-US', {
      month: 'long',
      day: 'numeric',
      year: 'numeric',
      timeZone: 'UTC'
    }).format(date).toUpperCase();
  }

  function save() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch {
      toast('Unable to save. Browser storage may be full.', 'error');
    }
    renderAll();
  }

  function toast(message) {
    const region = $('#toastRegion');
    const item = document.createElement('div');
    item.className = 'toast';
    item.textContent = message;
    region.appendChild(item);
    setTimeout(() => item.remove(), 3500);
  }

  function navigate(page) {
    $$('.page').forEach(section => section.classList.toggle('active', section.id === `page-${page}`));
    $$('.nav-link').forEach(button => button.classList.toggle('active', button.dataset.page === page));
    const nav = $(`.nav-link[data-page="${page}"]`);
    $('#pageTitle').textContent = nav ? nav.textContent.trim() : 'Dashboard';
    $('#sidebar').classList.remove('open');
    history.replaceState(null, '', `#${page}`);
  }

  async function copyText(text) {
    try {
      await navigator.clipboard.writeText(text);
    } catch {
      const area = document.createElement('textarea');
      area.value = text;
      area.style.position = 'fixed';
      area.style.opacity = '0';
      document.body.appendChild(area);
      area.select();
      const ok = document.execCommand('copy');
      area.remove();
      if (!ok) {
        window.prompt('Copy this note:', text);
        return;
      }
    }
    toast('NOTE COPIED SUCCESSFULLY.');
  }

  function addNote(type, exam, text) {
    state.notes.unshift({
      id: `${Date.now()}-${Math.random().toString(16).slice(2)}`,
      type,
      exam: exam || 'QUICK NOTE',
      text,
      created: new Date().toISOString()
    });
    save();
  }

  function renderDashboard() {
    $('#statPractices').textContent = state.practices.length;
    $('#statExams').textContent = new Set(state.practices.map(item => item.exam.trim().toLowerCase()).filter(Boolean)).size;
    $('#statRa').textContent = state.notes.filter(note => note.type === 'RA').length;
    $('#statPr').textContent = state.notes.filter(note => note.type === 'PR').length;
    const recent = state.notes.slice(0, 5);
    $('#recentNotes').innerHTML = recent.length ? recent.map(note => `
      <div class="list-row"><div><b>${escapeHtml(note.type)} · ${escapeHtml(note.exam)}</b><p>${escapeHtml(note.text.slice(0, 150))}</p></div><span class="muted">${escapeHtml(new Date(note.created).toLocaleDateString())}</span></div>
    `).join('') : '<div class="empty">No notes yet. Generate a note to see it here.</div>';
  }

  function renderTemplates() {
    const categories = [...new Set(builtinTemplates.map(item => item[1]))].sort();
    const select = $('#templateCategory');
    const selected = select.value;
    select.innerHTML = '<option value="">All categories</option>' + categories.map(category => `<option>${escapeHtml(category)}</option>`).join('');
    select.value = categories.includes(selected) ? selected : '';
    const query = $('#templateSearch').value.trim().toLowerCase();
    const category = select.value;
    const sorted = [...builtinTemplates].sort((a, b) => Number(state.favorites.includes(b[0])) - Number(state.favorites.includes(a[0])));
    const visible = sorted.filter(item => (!query || `${item[0]} ${item[2]}`.toLowerCase().includes(query)) && (!category || item[1] === category));
    $('#templateGrid').innerHTML = visible.map(item => `
      <article class="template-card"><span class="tag">${escapeHtml(item[1])}</span><h3>${escapeHtml(item[0])}</h3><p>${escapeHtml(item[2])}</p>
        <div class="button-row"><button class="primary copy-template" data-name="${escapeHtml(item[0])}">Copy note</button><button class="secondary favorite-template" data-name="${escapeHtml(item[0])}" aria-label="Toggle favorite">${state.favorites.includes(item[0]) ? '★' : '☆'}</button></div>
      </article>
    `).join('') || '<div class="empty">No matching templates.</div>';
    $$('.copy-template').forEach(button => button.addEventListener('click', () => {
      const template = builtinTemplates.find(item => item[0] === button.dataset.name);
      if (template) {
        addNote('QUICK', template[0], template[2]);
        copyText(template[2]);
      }
    }));
    $$('.favorite-template').forEach(button => button.addEventListener('click', () => {
      const name = button.dataset.name;
      state.favorites = state.favorites.includes(name) ? state.favorites.filter(item => item !== name) : [...state.favorites, name];
      save();
    }));
  }

  function renderPractices() {
    const list = $('#practiceList');
    const exams = new Set();
    state.practices.forEach(item => { if (item.exam) exams.add(item.exam); });
    $('#examOptions').innerHTML = [...exams].map(exam => `<option value="${escapeHtml(exam)}"></option>`).join('');
    list.innerHTML = state.practices.length ? state.practices.map(item => {
      const findings = state.rules.filter(rule => rule.practiceId === item.id);
      const analysis = item.analysis;
      const status = analysis?.status || 'NOT ANALYZED';
      const statusClass = status === 'ANALYSIS FAILED' ? 'failed' : status === 'VERIFIED' ? 'verified' : '';
      return `
        <div class="list-row"><div>
          <b>${escapeHtml(item.practice)} · ${escapeHtml(item.exam)}</b>
          <p>${escapeHtml(item.guidelines || 'No guideline text saved.')}</p>
          <span class="status-tag ${statusClass}">${escapeHtml(status)}</span>
          ${analysis ? `<span class="status-tag">${findings.length} candidate rule(s)</span><span class="status-tag">${Number(analysis.unknownCount || 0)} UNKNOWN</span><div class="analysis-message">Conservative local pattern matching · ${escapeHtml(analysis.analyzedAt ? new Date(analysis.analyzedAt).toLocaleString() : '')}</div>` : ''}
          ${analysis?.error ? `<div class="analysis-message">${escapeHtml(analysis.error)}</div>` : ''}
          ${findings.length ? `<details class="practice-findings"><summary>View source evidence (${findings.length})</summary>${findings.map(rule => `<div class="finding-row"><b>${escapeHtml(rule.category)} · ${escapeHtml(rule.ruleStatus)}</b><p>${escapeHtml(rule.source)}</p><span class="status-tag ${rule.status === 'VERIFIED' ? 'verified' : ''}">${escapeHtml(rule.status)}</span></div>`).join('')}</details>` : ''}
        </div><div class="row-actions"><button class="small-btn analyze-practice" data-id="${escapeHtml(item.id)}">${analysis ? 'Analyze again' : 'Analyze'}</button><button class="small-btn danger delete-practice" data-id="${escapeHtml(item.id)}">Delete</button></div></div>
      `;
    }).join('') : '<div class="empty">No practices saved.</div>';
    $$('.analyze-practice').forEach(button => button.addEventListener('click', () => {
      const practice = state.practices.find(item => item.id === button.dataset.id);
      if (practice) runAnalysis(practice);
    }));
    $$('.delete-practice').forEach(button => button.addEventListener('click', () => {
      if (confirm('Delete this browser-local practice?')) {
        state.practices = state.practices.filter(item => item.id !== button.dataset.id);
        save();
      }
    }));
  }

  function renderRules() {
    $('#ruleList').innerHTML = state.rules.length ? state.rules.map(rule => `
      <div class="list-row"><div><b>${escapeHtml(rule.exam)} · ${escapeHtml(rule.category)}</b><p>${escapeHtml(rule.description)}<br><strong>Source evidence:</strong> ${escapeHtml(rule.source)}</p><span class="status-tag">${escapeHtml(rule.ruleStatus || 'UNKNOWN')}</span><span class="status-tag ${rule.status === 'VERIFIED' ? 'verified' : ''}">${escapeHtml(rule.status)}</span>${rule.origin === 'AUTO' ? '<span class="status-tag">AUTO-EXTRACTED</span>' : ''}</div>
      <div class="row-actions">${rule.status !== 'VERIFIED' && rule.ruleStatus !== 'UNKNOWN' ? `<button class="small-btn verify-rule" data-id="${escapeHtml(rule.id)}">Verify</button>` : ''}<button class="small-btn danger delete-rule" data-id="${escapeHtml(rule.id)}">Reject</button></div></div>
    `).join('') : '<div class="empty">No rules recorded.</div>';
    $$('.verify-rule').forEach(button => button.addEventListener('click', () => {
      const rule = state.rules.find(item => item.id === button.dataset.id);
      if (rule && rule.ruleStatus !== 'UNKNOWN' && confirm('Confirm that the source evidence supports this classification and verify this rule?')) {
        rule.status = 'VERIFIED';
        rule.verifiedAt = new Date().toISOString();
        save();
      }
    }));
    $$('.delete-rule').forEach(button => button.addEventListener('click', () => {
      state.rules = state.rules.filter(item => item.id !== button.dataset.id);
      save();
    }));
  }

  function renderHistory() {
    const filter = $('#historyType').value;
    const notes = state.notes.filter(note => !filter || note.type === filter);
    $('#historyCount').textContent = `${notes.length} note${notes.length === 1 ? '' : 's'}`;
    $('#historyList').innerHTML = notes.length ? notes.map(note => `
      <div class="list-row"><div><b>${escapeHtml(note.type)} · ${escapeHtml(note.exam)}</b><p>${escapeHtml(note.text)}</p><span class="muted">${escapeHtml(new Date(note.created).toLocaleString())}</span></div><div class="row-actions"><button class="small-btn copy-history" data-id="${escapeHtml(note.id)}">Copy</button><button class="small-btn danger delete-note" data-id="${escapeHtml(note.id)}">Delete</button></div></div>
    `).join('') : '<div class="empty">No saved notes.</div>';
    $$('.copy-history').forEach(button => button.addEventListener('click', () => {
      const note = state.notes.find(item => item.id === button.dataset.id);
      if (note) copyText(note.text);
    }));
    $$('.delete-note').forEach(button => button.addEventListener('click', () => {
      state.notes = state.notes.filter(item => item.id !== button.dataset.id);
      save();
    }));
  }

  function renderAll() {
    renderDashboard();
    renderTemplates();
    renderPractices();
    renderRules();
    renderHistory();
    renderVerifiedMaterials();
  }

  function renderVerifiedMaterials() {
    const container = $('#verifiedMaterials');
    if (!container) return;
    const exam = ($('#raForm [name="exam"]').value || '').trim().toLowerCase();
    if (!exam) {
      container.innerHTML = '<span class="muted">Enter an exam name to check for verified allowed materials.</span>';
      return;
    }
    const allowed = state.rules.filter(rule =>
      String(rule.exam || '').trim().toLowerCase() === exam &&
      rule.ruleStatus === 'ALLOWED' &&
      rule.status === 'VERIFIED' &&
      rule.category === 'TESTING_MATERIAL'
    );
    if (!allowed.length) {
      container.innerHTML = '<span class="muted">No verified allowed materials found for this exam. Unverified, conditional, prohibited, and unknown rules are not selectable.</span>';
      return;
    }
    container.innerHTML = allowed.map(rule => `
      <label class="material-option"><input type="checkbox" name="verifiedMaterial" value="${escapeHtml(rule.description)}"><span><b>${escapeHtml(rule.description)}</b><small>Verified source: ${escapeHtml(rule.source)}</small></span></label>
    `).join('');
  }

  function runAnalysis(practice, silent = false) {
    const guidelines = typeof practice.guidelines === 'string' ? practice.guidelines.trim() : '';
    if (!guidelines) {
      practice.analysis = {
        status: 'ANALYSIS FAILED',
        analyzedAt: new Date().toISOString(),
        provider: 'BROWSER_EXPLICIT_PATTERN_MATCHER',
        error: 'Guideline document is empty.'
      };
      save();
      if (!silent) toast('Cannot analyze an empty guideline document.');
      return;
    }

    try {
      const result = analyzeGuidelines(guidelines, practice.exam, practice.id);
      state.rules = state.rules.filter(rule => !(rule.practiceId === practice.id && rule.origin === 'AUTO'));
      state.rules.unshift(...result.rules);
      practice.analysis = {
        status: 'NEEDS REVIEW',
        analyzedAt: result.analyzedAt,
        provider: result.provider,
        candidateCount: result.rules.length,
        unknownCount: result.rules.filter(rule => rule.ruleStatus === 'UNKNOWN').length
      };
      save();
      if (!silent) {
        toast(result.rules.length
          ? `Analysis complete: ${result.rules.length} candidate rule(s) need review.`
          : 'Analysis complete: no explicit rule patterns found; manual review is still needed.');
      }
    } catch (error) {
      practice.analysis = {
        status: 'ANALYSIS FAILED',
        analyzedAt: new Date().toISOString(),
        provider: 'BROWSER_EXPLICIT_PATTERN_MATCHER',
        error: 'Analysis could not complete. Check the guideline text and retry.'
      };
      save();
      if (!silent) toast('Analysis failed. The saved source document was preserved.');
    }
  }

  function bindForms() {
    $('#raForm').addEventListener('submit', event => {
      event.preventDefault();
      if (!event.currentTarget.reportValidity()) return;
      const form = new FormData(event.currentTarget);
      const value = key => String(form.get(key) || '').trim().toUpperCase();
      const expirationInput = event.currentTarget.elements.namedItem('expiration');
      const expiration = parseExpirationDate(expirationInput.value);
      if (!expiration) {
        expirationInput.setCustomValidity('Enter a valid date, such as 12/31/2027 or December 31, 2027.');
        expirationInput.reportValidity();
        return;
      }
      const accommodation = value('accommodationStatus') === 'YES' ? (value('accommodation') || 'DETAILS NOT PROVIDED') : 'N/A';
      const selectedMaterials = $$('input[name="verifiedMaterial"]:checked').map(input => input.value.toUpperCase());
      const materials = selectedMaterials.length ? selectedMaterials.join('; ') : 'N/A';
      const output = `EXAM NAME: ${value('exam')} // ID TYPE: ${value('idType')} // EXPIRATION: ${expiration} // PHONE LOCATION: ${value('phone')} // ENVIRONMENT CHECK: ${value('environment')} // SECURITY CHECK: ${value('security')} // ACCOMMODATION: ${accommodation} // CHAT RESPONSIVE: ${value('chat')} // TESTING MATERIALS: ${materials} // OTHER NOTES: ${value('other') || 'N/A'} // CANDIDATE TRANSFERRED TO THE PROPER AT`;
      $('#raOutput').value = output;
      addNote('RA', value('exam'), output);
    });

    $('#raForm [name="expiration"]').addEventListener('input', event => {
      event.currentTarget.setCustomValidity('');
    });

    $('#prForm').addEventListener('submit', event => {
      event.preventDefault();
      if (!event.currentTarget.reportValidity()) return;
      const form = new FormData(event.currentTarget);
      const value = key => String(form.get(key) || '').trim().toUpperCase();
      let launch = 'NOT PROVIDED';
      if (form.get('launch')) {
        const date = new Date(String(form.get('launch')));
        launch = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit' }).format(date).toUpperCase();
      }
      const output = `ID ${value('id')} // CELL PHONE LOCATION: ${value('phone')} // SECURITY SCAN: ${value('security')} // CAMERA VIEW: ${value('camera')} // THIRD PARTY, PETS OR CHILDREN: ${value('thirdParty')} // EXAM: ${value('exam')} // EXAM LAUNCH AT: ${launch}`;
      $('#prOutput').value = output;
      addNote('PR', value('exam'), output);
    });

    $('#practiceForm').addEventListener('submit', event => {
      event.preventDefault();
      if (!event.currentTarget.reportValidity()) return;
      const form = new FormData(event.currentTarget);
      const practice = {
        id: makeId(),
        practice: String(form.get('practice')).trim(),
        exam: String(form.get('exam')).trim(),
        guidelines: String(form.get('guidelines')).trim(),
        created: new Date().toISOString()
      };
      state.practices.unshift(practice);
      event.currentTarget.reset();
      runAnalysis(practice);
    });

    $('#ruleForm').addEventListener('submit', event => {
      event.preventDefault();
      const form = new FormData(event.currentTarget);
      state.rules.unshift({
        id: `${Date.now()}`,
        exam: String(form.get('exam')).trim(),
        category: String(form.get('category')).trim().toUpperCase(),
        description: String(form.get('description')).trim(),
        source: String(form.get('source')).trim(),
        status: 'NEEDS REVIEW'
      });
      event.currentTarget.reset();
      save();
      toast('Rule saved for manual review.');
    });
  }

  function bindEvents() {
    $$('.nav-link').forEach(button => button.addEventListener('click', () => navigate(button.dataset.page)));
    $$('[data-go]').forEach(button => button.addEventListener('click', () => navigate(button.dataset.go)));
    $('#menuToggle').addEventListener('click', () => $('#sidebar').classList.toggle('open'));
    $('#themeToggle').addEventListener('click', () => {
      state.theme = state.theme === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = state.theme;
      $('#themeSelect').value = state.theme;
      save();
    });
    $('#themeSelect').value = state.theme;
    $('#themeSelect').addEventListener('change', event => {
      state.theme = event.target.value;
      document.documentElement.dataset.theme = state.theme;
      save();
    });
    $('#templateSearch').addEventListener('input', renderTemplates);
    $('#templateCategory').addEventListener('change', renderTemplates);
    $('#raForm [name="exam"]').addEventListener('input', renderVerifiedMaterials);
    $('#historyType').addEventListener('change', renderHistory);
    $('#copyRa').addEventListener('click', () => $('#raOutput').value && copyText($('#raOutput').value));
    $('#copyPr').addEventListener('click', () => $('#prOutput').value && copyText($('#prOutput').value));
    $('#clearRa').addEventListener('click', () => {
      if (confirm('Clear the RA form and output?')) { $('#raForm').reset(); $('#raOutput').value = ''; }
    });
    $('#clearPr').addEventListener('click', () => {
      if (confirm('Clear the PR form and output?')) { $('#prForm').reset(); $('#prOutput').value = ''; }
    });
    $('#clearHistory').addEventListener('click', () => {
      if (confirm('Delete all browser-local note history?')) { state.notes = []; save(); }
    });
    $('#resetData').addEventListener('click', () => {
      if (confirm('Permanently clear practices, rules, favorites, and note history from this browser?')) {
        state = emptyState();
        document.documentElement.dataset.theme = state.theme;
        save();
      }
    });
    $('#exportData').addEventListener('click', () => {
      const blob = new Blob([JSON.stringify(state, null, 2)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'smart-notes-browser-data.json';
      link.click();
      URL.revokeObjectURL(url);
    });
  }

  document.documentElement.dataset.theme = state.theme;
  $('#year').textContent = new Date().getFullYear();
  bindForms();
  bindEvents();
  renderAll();
  const pendingAnalyses = state.practices.filter(practice =>
    typeof practice.guidelines === 'string' &&
    practice.guidelines.trim() !== '' &&
    (!practice.analysis || practice.analysis.status === 'NOT ANALYZED')
  );
  pendingAnalyses.forEach(practice => runAnalysis(practice, true));
  if (pendingAnalyses.length) {
    toast(`Automatically analyzed ${pendingAnalyses.length} saved practice(s); review all extracted rules.`);
  }
  const initialPage = location.hash.slice(1);
  if ($(`#page-${initialPage}`)) navigate(initialPage);
})();
