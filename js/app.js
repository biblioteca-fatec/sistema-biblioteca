/**
 * Controle geral do sistema: estado inicial, comunicação com php/api.php, abas e tema.
 */

// Lê o estado inicial enviado pelo PHP dentro da tag <script id="initial-state">
const estadoInicialEl = document.getElementById('initial-state');
let appState = estadoInicialEl ? JSON.parse(estadoInicialEl.textContent) : {};

// Variáveis simples de controle da tela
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

// Evita que textos digitados virem HTML malicioso (proteção XSS)
function escapeHtml(texto) {
  return String(texto ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

// Retorna o objeto do livro aberto no modal
function getSelectedBook() {
  if (!selectedBookId) return null;
  for (const livro of appState.books || []) {
    if (Number(livro.id) === Number(selectedBookId)) {
      return livro;
    }
  }
  return null;
}

// Mostra uma mensagem rápida (toast) no canto da tela
function showToast(mensagem, tipo = 'info') {
  let toast = document.getElementById('appToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'appToast';
    document.body.appendChild(toast);
  }
  toast.textContent = mensagem;
  toast.className = 'app-toast' + (tipo === 'error' ? ' is-error' : tipo === 'success' ? ' is-success' : '');
  toast.classList.remove('hidden');

  setTimeout(() => toast.classList.add('hidden'), 3500);
}

// Envia uma ação para php/api.php e atualiza o estado da página
async function apiRequest(action, payload = {}) {
  const opcoes = { method: 'POST' };

  if (payload instanceof FormData) {
    payload.append('action', action);
    opcoes.body = payload;
  } else {
    opcoes.headers = { 'Content-Type': 'application/json' };
    opcoes.body = JSON.stringify({ action, ...payload });
  }

  const resposta = await fetch('php/api.php', opcoes);
  const dados = await resposta.json();

  if (!resposta.ok || !dados.ok) {
    throw new Error(dados.message || 'Erro ao processar solicitação.');
  }

  // Sempre que o PHP devolve o estado atualizado do banco, sincroniza na tela
  if (dados.state) {
    appState = dados.state;
    syncUserUI();
  }
  return dados;
}

// Atualiza nome, nível RBAC e notificações na barra superior e menu lateral
function syncUserUI() {
  const user = appState.currentUser || {};
  const role = Number(appState.currentRole || 1);

  document.getElementById('userDisplayName').textContent = user.name || '';
  document.getElementById('userDisplayRole').textContent = user.roleLabel || '';
  document.getElementById('userDisplayRA').textContent = user.raDisplay || '';
  document.getElementById('userAvatarLetter').textContent = user.avatar || 'U';
  document.getElementById('supportEmailInput').value = user.email || '';
  document.getElementById('authRaInput').value = user.ra || '';

  // Só Nível 2 e 3 veem a aba Gestão; só Nível 3 vê o painel Admin
  document.getElementById('side-gestao').classList.toggle('hidden', role < 2);
  document.getElementById('adminLevel3Box').classList.toggle('hidden', role !== 3);

  const badge = document.getElementById('loanBadgeCount');
  const ativos = Number(appState.activeLoansCount || 0);
  badge.textContent = ativos;
  badge.classList.toggle('hidden', ativos <= 0);
}

// Marca o botão ativo no menu lateral
function setActiveSidebarBtn(idBotao) {
  document.querySelectorAll('.side-nav-btn').forEach(btn => {
    btn.classList.toggle('is-active', btn.id === idBotao);
  });
}

// Troca entre as abas principais (Estantes, Coleções, Empréstimos, Suporte, Gestão)
function switchTab(aba, manterFiltro = false) {
  activeTab = aba;
  const abas = ['estantes', 'colecoes', 'emprestimos', 'suporte', 'gestao'];

  for (const id of abas) {
    document.getElementById('tab-' + id).classList.add('hidden');
  }
  document.getElementById('tab-' + aba).classList.remove('hidden');

  if (!manterFiltro) {
    setActiveSidebarBtn('side-' + aba);
  }

  if (aba === 'colecoes') renderCollections();
  if (aba === 'emprestimos') renderLoans();
  if (aba === 'gestao') renderReportTable();
  if (aba === 'suporte') {
    renderSupportTickets();
    recommendByTopic();
  }
}

// Troca o perfil de usuário (Nível 1, 2 ou 3) no backend PHP
async function switchRole(role) {
  closeAllPopovers();
  try {
    await apiRequest('switch_role', { role });
    if (Number(role) === 1 && activeTab === 'gestao') {
      switchTab('estantes');
    } else if (activeTab === 'gestao') {
      renderReportTable();
    }
    renderShelf();
    showToast('Perfil alterado para ' + appState.currentUser.name + '.', 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Abre/fecha menus suspensos do cabeçalho (Filtros, Notificações, Perfil)
function togglePopover(id) {
  const alvo = document.getElementById(id);
  const estavaFechado = alvo.classList.contains('hidden');
  closeAllPopovers();
  if (estavaFechado) {
    alvo.classList.remove('hidden');
  }
}

function closeAllPopovers() {
  document.querySelectorAll('.header-popover').forEach(el => el.classList.add('hidden'));
}

// Inicializa tema claro/escuro e eventos globais ao carregar a página
document.addEventListener('DOMContentLoaded', () => {
  const escuro = localStorage.getItem('biblioteca_theme') === 'dark';
  document.documentElement.classList.toggle('dark', escuro);
  document.getElementById('themeIcon').textContent = escuro ? '☀️' : '🌙';

  document.getElementById('themeToggle').addEventListener('click', () => {
    const ativouEscuro = document.documentElement.classList.toggle('dark');
    localStorage.setItem('biblioteca_theme', ativouEscuro ? 'dark' : 'light');
    document.getElementById('themeIcon').textContent = ativouEscuro ? '☀️' : '🌙';
  });

  // Fecha popovers ao clicar fora
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-popover-root]')) closeAllPopovers();
  });

  // Fecha modais e menus ao apertar ESC
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllPopovers();
      closeBookModal();
      closeAuthModal();
    }
  });

  syncUserUI();
  renderShelf();
});
