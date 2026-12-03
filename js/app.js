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

// Texto do formato: PDF, FÍSICO ou FÍSICO + PDF (obra física que também tem link de PDF)
function rotuloFormato(livro) {
  if (livro.format === 'FÍSICO' && livro.pdfUrl) return 'FÍSICO + PDF';
  return livro.format;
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
  if (mensagem === window.__popupSucessoMsg) return; // o pop-up já mostrou esta mensagem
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
  payload = await anexarSenhaConfirmacao(action, payload);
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

  // Sessão expirada ou inexistente: volta para a tela de login
  if (resposta.status === 401 && dados.redirect) {
    window.location.href = dados.redirect;
  }

  if (!resposta.ok || !dados.ok) {
    throw new Error(dados.message || 'Erro ao processar solicitação.');
  }

  // Sempre que o PHP devolve o estado atualizado do banco, sincroniza na tela
  if (dados.state) {
    appState = dados.state;
    syncUserUI();
  }

    // Pop-up de sucesso para as ações que alteram o banco
  if (acaoPedeSenha(action)) {
    window.__popupSucessoMsg = dados.message;
    mostrarPopupSucesso(dados.message);
  }
  return dados;
}

// Atualiza nome, nível RBAC e notificações na barra superior e menu lateral
function syncUserUI() {
  const user = appState.currentUser || {};
  const role = Number(appState.currentRole || 1);

  document.getElementById('userDisplayName').textContent = user.name || '';
  document.getElementById('userDisplayRole').textContent = user.roleLabel || '';
  document.getElementById('userDisplayRA').textContent = user.ra || '';
  document.getElementById('userDisplayCourse').textContent = user.course || '';
  document.getElementById('userDisplayEmail').textContent = user.email || '';
  document.getElementById('userAvatarLetter').textContent = user.avatar || 'U';
  document.getElementById('supportEmailInput').value = user.email || '';

  // Só Nível 2 e 3 veem as abas Acervo e Usuários/Alunos (o servidor também confere a permissão)
  document.getElementById('side-gestao').classList.toggle('hidden', role < 2);
  document.getElementById('side-usuarios').classList.toggle('hidden', role < 2);

  const badge = document.getElementById('loanBadgeCount');
  const ativos = Number(appState.activeLoansCount || 0);
  badge.textContent = ativos;
  badge.classList.toggle('hidden', ativos <= 0);

  renderNotifications();
}

function renderNotifications() {
  const list = document.getElementById('notificationsList');
  const badge = document.getElementById('notificationBadge');
  const notificacoes = Array.isArray(appState.notifications) ? appState.notifications : [];
  const ativas = Number(appState.activeLoansCount || 0);

  badge.textContent = ativas;
  badge.classList.toggle('hidden', ativas <= 0);

  if (notificacoes.length === 0) {
    list.innerHTML = '<li class="text-stone-500">Nenhuma notificação no momento.</li>';
    return;
  }

  list.innerHTML = notificacoes.map(notificacao => {
    const titulo = typeof notificacao === 'string' ? 'Aviso' : notificacao.title;
    const mensagem = typeof notificacao === 'string' ? notificacao : notificacao.message;
    return `<li class="flex items-start gap-2"><span class="text-[#b21e23] font-bold">•</span><span><strong class="text-stone-800 dark:text-stone-100">${escapeHtml(titulo || 'Aviso')}</strong><br>${escapeHtml(mensagem || '')}</span></li>`;
  }).join('');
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
  const abas = ['estantes', 'colecoes', 'emprestimos', 'suporte', 'gestao', 'usuarios', 'perfil'];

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
  if (aba === 'usuarios') carregarUsuarios();
  if (aba === 'perfil') renderProfile();
  if (aba === 'suporte') {
    renderSupportTickets();
    recommendByTopic();
  }
}

// Encerra a sessão no servidor e volta para a tela de login
async function logout() {
  try {
    const res = await apiRequest('logout');
    window.location.href = res.redirect || 'login.php';
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

function closeAllPopovers(except = null) {
  document.querySelectorAll('details[data-popover-root][open]').forEach(popover => {
    if (popover !== except) {
      popover.open = false;
      const trigger = popover.querySelector('summary[aria-controls]');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
    }
  });
}

// Inicializa tema claro/escuro e eventos globais ao carregar a página
document.addEventListener('DOMContentLoaded', () => {
  const atualizarControleTema = (escuro) => {
    document.getElementById('themeIcon').textContent = escuro ? '☀️' : '🌙';
    document.getElementById('themeLabel').textContent = escuro ? 'Modo escuro' : 'Modo claro';
    document.getElementById('themeToggle').setAttribute('aria-pressed', String(escuro));
  };
  const escuro = localStorage.getItem('biblioteca_theme') === 'dark';
  document.documentElement.classList.toggle('dark', escuro);
  atualizarControleTema(escuro);

  document.getElementById('themeToggle').addEventListener('click', () => {
    const ativouEscuro = document.documentElement.classList.toggle('dark');
    localStorage.setItem('biblioteca_theme', ativouEscuro ? 'dark' : 'light');
    atualizarControleTema(ativouEscuro);
  });

  document.querySelectorAll('details[data-popover-root]').forEach(popover => {
    const trigger = popover.querySelector('summary[aria-controls]');
    popover.addEventListener('toggle', () => {
      if (trigger) trigger.setAttribute('aria-expanded', String(popover.open));
      if (popover.open) closeAllPopovers(popover);
    });
  });

  document.querySelectorAll('[data-profile-tab]').forEach(button => {
    button.addEventListener('click', () => {
      switchTab(button.dataset.profileTab);
      closeAllPopovers();
    });
  });

  document.getElementById('logoutBtn').addEventListener('click', () => {
    closeAllPopovers();
    logout();
  });

  // Fecha popovers ao clicar fora
  document.addEventListener('click', (e) => {
    const target = e.target instanceof Element ? e.target : null;
    if (!target || !target.closest('[data-popover-root]')) closeAllPopovers();
  });

  // Fecha modais e menus ao apertar ESC
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllPopovers();
      closeBookModal();
    }
  });

  syncUserUI();
  renderShelf();
});
