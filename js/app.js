/**
 * Estado global, utilitários, tema, navegação por abas e comunicação com a API PHP.
 */

const initialStateEl = document.getElementById('initial-state');
let appState = initialStateEl ? JSON.parse(initialStateEl.textContent) : {
  currentRole: 1,
  currentUser: { role: 1, name: 'Ana Laura', roleLabel: 'Nível 1 • Aluna', ra: '0040482511001', raDisplay: 'RA: 0040482511001 • Curso: ADS', course: 'ADS', email: 'ana.laura@fatec.sp.gov.br', avatar: 'A' },
  categories: [],
  courses: {},
  users: {},
  books: [],
  collections: [],
  loans: [],
  reviews: {},
  highlights: {},
  glossary: {},
  supportTickets: [],
  notifications: [],
  activeLoansCount: 0
};

let activeCategory = 'TODOS';
let onlyRecommended = false;
let onlyTopRated = false;
let activeTab = 'estantes';
let selectedBookId = null;
let isTranslated = false;
let isPlayingAudio = false;
let audioSeconds = 220; // 03:40
let audioTimerId = null;
let sortState = { key: 'loans', asc: false };
let toastTimerId = null;

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getSelectedBook() {
  if (!selectedBookId) return null;
  return appState.books.find(b => Number(b.id) === Number(selectedBookId)) || null;
}

function showToast(message, type = 'info') {
  let toast = document.getElementById('appToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'appToast';
    toast.setAttribute('role', 'status');
    document.body.appendChild(toast);
  }
  toast.textContent = message;
  toast.className = 'app-toast' + (type === 'error' ? ' is-error' : type === 'success' ? ' is-success' : '');
  toast.classList.remove('hidden');

  if (toastTimerId) clearTimeout(toastTimerId);
  toastTimerId = setTimeout(() => {
    toast.classList.add('hidden');
  }, 3600);
}

async function apiRequest(action, payload = {}) {
  const isFormData = payload instanceof FormData;
  const options = { method: 'POST' };

  if (isFormData) {
    payload.append('action', action);
    options.body = payload;
  } else {
    options.headers = { 'Content-Type': 'application/json' };
    options.body = JSON.stringify({ action, ...payload });
  }

  const response = await fetch('php/api.php', options);
  const data = await response.json();

  if (!response.ok || !data.ok) {
    throw new Error(data.message || 'Erro ao processar solicitação.');
  }

  if (data.state) {
    appState = data.state;
    syncUserUI();
  }
  return data;
}

function syncUserUI() {
  const user = appState.currentUser || {};
  const role = Number(appState.currentRole || 1);

  const nameEl = document.getElementById('userDisplayName');
  const roleEl = document.getElementById('userDisplayRole');
  const raEl = document.getElementById('userDisplayRA');
  const letterEl = document.getElementById('userAvatarLetter');
  const gestaoBtn = document.getElementById('side-gestao');
  const adminBox = document.getElementById('adminLevel3Box');
  const badgeEl = document.getElementById('loanBadgeCount');
  const supportEmail = document.getElementById('supportEmailInput');
  const authRa = document.getElementById('authRaInput');

  if (nameEl) nameEl.textContent = user.name || '';
  if (roleEl) roleEl.textContent = user.roleLabel || '';
  if (raEl) raEl.textContent = user.raDisplay || '';
  if (letterEl) letterEl.textContent = user.avatar || 'U';
  if (supportEmail && !supportEmail.dataset.dirty) supportEmail.value = user.email || '';
  if (authRa) authRa.value = user.ra || '';

  if (gestaoBtn) {
    gestaoBtn.classList.toggle('hidden', role < 2);
  }
  if (adminBox) {
    adminBox.classList.toggle('hidden', role !== 3);
  }
  if (badgeEl) {
    const activeLoans = Number(appState.activeLoansCount ?? 0);
    badgeEl.textContent = String(activeLoans);
    badgeEl.classList.toggle('hidden', activeLoans <= 0);
  }
}

function setActiveSidebarBtn(activeId) {
  document.querySelectorAll('.side-nav-btn').forEach(btn => {
    btn.classList.toggle('is-active', btn.id === activeId);
  });
}

function switchTab(tab, keepShelfFilterMode = false) {
  activeTab = tab;
  ['estantes', 'colecoes', 'emprestimos', 'suporte', 'gestao'].forEach(id => {
    const sec = document.getElementById(`tab-${id}`);
    if (sec) sec.classList.add('hidden');
  });

  const targetSec = document.getElementById(`tab-${tab}`);
  if (targetSec) targetSec.classList.remove('hidden');

  if (!keepShelfFilterMode) {
    setActiveSidebarBtn(`side-${tab}`);
  }

  if (tab === 'colecoes' && typeof renderCollections === 'function') renderCollections();
  if (tab === 'emprestimos' && typeof renderLoans === 'function') renderLoans();
  if (tab === 'gestao' && typeof renderReportTable === 'function') renderReportTable();
  if (tab === 'suporte' && typeof renderSupportTickets === 'function') renderSupportTickets();
}

async function switchRole(role) {
  closeAllPopovers();
  try {
    await apiRequest('switch_role', { role });
    if (Number(role) === 1 && activeTab === 'gestao') {
      switchTab('estantes');
    } else if (activeTab === 'gestao' && typeof renderReportTable === 'function') {
      renderReportTable();
    }
    if (typeof renderShelf === 'function') renderShelf();
    showToast(`Perfil alterado para ${appState.currentUser.name}.`, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function togglePopover(popoverId) {
  const target = document.getElementById(popoverId);
  if (!target) return;
  const willOpen = target.classList.contains('hidden');
  closeAllPopovers();
  if (willOpen) {
    target.classList.remove('hidden');
  }
}

function closeAllPopovers() {
  document.querySelectorAll('.header-popover').forEach(el => {
    el.classList.add('hidden');
  });
}

function applySavedTheme() {
  const saved = localStorage.getItem('biblioteca_theme');
  const isDark = saved === 'dark';
  document.documentElement.classList.toggle('dark', isDark);
  const icon = document.getElementById('themeIcon');
  if (icon) icon.textContent = isDark ? '☀️' : '🌙';
}

document.addEventListener('DOMContentLoaded', () => {
  applySavedTheme();
  syncUserUI();

  const themeBtn = document.getElementById('themeToggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const isDark = document.documentElement.classList.toggle('dark');
      localStorage.setItem('biblioteca_theme', isDark ? 'dark' : 'light');
      const icon = document.getElementById('themeIcon');
      if (icon) icon.textContent = isDark ? '☀️' : '🌙';
    });
  }

  const supportEmail = document.getElementById('supportEmailInput');
  if (supportEmail) {
    supportEmail.addEventListener('input', () => {
      supportEmail.dataset.dirty = '1';
    });
  }

  document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-popover-root]')) {
      closeAllPopovers();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeAllPopovers();
      if (typeof closeBookModal === 'function') closeBookModal();
      if (typeof closeAuthModal === 'function') closeAuthModal();
    }
  });

  if (typeof renderShelf === 'function') renderShelf();
});
