
/**
 * Controle geral do sistema: estado inicial, comunicação com php/api.php,
 * abas, notificações e tema.
 */

// =========================================
// ESTADO INICIAL
// =========================================

const estadoInicialEl = document.getElementById('initial-state');

let appState = estadoInicialEl
  ? JSON.parse(estadoInicialEl.textContent)
  : {};

// Variáveis de controle da tela
let activeCategory = 'TODOS';
let onlyRecommended = false;
let onlyTopRated = false;
let activeTab = 'estantes';
let selectedBookId = null;
let isTranslated = false;
let sortState = { key: 'loans', asc: false };


// =========================================
// FUNÇÕES AUXILIARES
// =========================================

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

  toast.className = 'app-toast' +
    (tipo === 'error'
      ? ' is-error'
      : tipo === 'success'
        ? ' is-success'
        : '');

  toast.classList.remove('hidden');

  setTimeout(() => {
    toast.classList.add('hidden');
  }, 3500);
}


// =========================================
// COMUNICAÇÃO COM PHP
// =========================================

async function apiRequest(action, payload = {}) {
  payload = await anexarSenhaConfirmacao(action, payload);
  const opcoes = { method: 'POST' };

  if (payload instanceof FormData) {
    payload.append('action', action);
    opcoes.body = payload;
  } else {
    opcoes.headers = {
      'Content-Type': 'application/json'
    };

    opcoes.body = JSON.stringify({
      action,
      ...payload
    });
  }

  const resposta = await fetch('php/api.php', opcoes);
  const dados = await resposta.json();

  // Sessão expirada
  if (resposta.status === 401 && dados.redirect) {
    window.location.href = dados.redirect;
    return;
  }

  if (!resposta.ok || !dados.ok) {
    throw new Error(
      dados.message || 'Erro ao processar solicitação.'
    );
  }

  // Sincroniza o estado atualizado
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


// =========================================
// ATUALIZAÇÃO DOS DADOS DO USUÁRIO
// =========================================

function syncUserUI() {
  const user = appState.currentUser || {};
  const role = Number(appState.currentRole || 1);

  const camposPerfil = {
    userDisplayName: user.name || '',
    userDisplayRole: user.roleLabel || '',
    userDisplayRA: user.ra || '',
    userDisplayCourse: user.course || '',
    userDisplayEmail: user.email || '',
    userAvatarLetter: user.avatar || 'U'
  };

  Object.entries(camposPerfil).forEach(([id, valor]) => {
    const elemento = document.getElementById(id);

    if (elemento) {
      elemento.textContent = valor;
    }
  });

  // E-mail do suporte
  const supportEmail = document.getElementById('supportEmailInput');

  if (supportEmail) {
    supportEmail.value = user.email || '';
  }

  // Controle de acesso do menu lateral
  const gestao = document.getElementById('side-gestao');

  if (gestao) {
    gestao.classList.toggle('hidden', role < 2);
  }

  const usuarios = document.getElementById('side-usuarios');

  if (usuarios) {
    usuarios.classList.toggle('hidden', role !== 3);
  }

  // Contador de empréstimos
  const badge = document.getElementById('loanBadgeCount');
  const ativos = Number(appState.activeLoansCount || 0);

  if (badge) {
    badge.textContent = ativos;
    badge.classList.toggle('hidden', ativos <= 0);
  }

  renderNotifications();
}


// =========================================
// NOTIFICAÇÕES
// =========================================

function renderNotifications() {
  const list = document.getElementById('notificationsList');
  const badge = document.getElementById('notificationBadge');

  const notificacoes = Array.isArray(appState.notifications)
    ? appState.notifications
    : [];

  const ativas = Number(appState.activeLoansCount || 0);

  if (badge) {
    badge.textContent = ativas;
    badge.classList.toggle('hidden', ativas <= 0);
  }

  if (!list) return;

  if (notificacoes.length === 0) {
    list.innerHTML =
      '<li class="text-stone-500">Nenhuma notificação no momento.</li>';
    return;
  }

  list.innerHTML = notificacoes.map(notificacao => {
    const titulo = typeof notificacao === 'string'
      ? 'Aviso'
      : notificacao.title;

    const mensagem = typeof notificacao === 'string'
      ? notificacao
      : notificacao.message;

    return `
      <li class="flex items-start gap-2">
        <span class="text-[#b21e23] font-bold">•</span>
        <span>
          <strong class="text-stone-800 dark:text-stone-100">
            ${escapeHtml(titulo || 'Aviso')}
          </strong>
          <br>
          ${escapeHtml(mensagem || '')}
        </span>
      </li>
    `;
  }).join('');
}


// =========================================
// SIDEBAR
// =========================================

function setActiveSidebarBtn(idBotao) {
  document.querySelectorAll('.side-nav-btn').forEach(btn => {
    btn.classList.toggle('is-active', btn.id === idBotao);
  });
}


// =========================================
// TROCA ENTRE AS ABAS PRINCIPAIS
// =========================================

function switchTab(aba, manterFiltro = false) {

  const abas = [
    'estantes',
    'colecoes',
    'emprestimos',
    'suporte',
    'gestao',
    'usuarios',
    'perfil'
  ];

  if (!abas.includes(aba)) {
    console.warn('Aba inválida:', aba);
    return;
  }

  const abaSelecionada = document.getElementById('tab-' + aba);

  if (!abaSelecionada) {
    const url = new URL('index.php', window.location.href);
    if (aba !== 'estantes') {
      url.searchParams.set('tab', aba);
    }
    window.location.assign(url.href);
    return;
  }

  activeTab = aba;

  // Esconde somente as páginas centrais
  abas.forEach(id => {
    const elemento = document.getElementById('tab-' + id);

    if (elemento) {
      elemento.classList.add('hidden');
    }
  });

  // Mostra a página escolhida
  abaSelecionada.classList.remove('hidden');

  // Atualiza o botão ativo do sidebar
  if (!manterFiltro) {
    setActiveSidebarBtn('side-' + aba);
  }

  // Atualiza o conteúdo da página selecionada
  if (aba === 'colecoes' &&
      typeof renderCollections === 'function') {
    renderCollections();
  }

  if (aba === 'emprestimos' &&
      typeof renderLoans === 'function') {
    renderLoans();
  }

  if (aba === 'gestao' &&
      typeof renderReportTable === 'function') {
    renderReportTable();
  }

  if (aba === 'usuarios' &&
      typeof carregarUsuarios === 'function') {
    carregarUsuarios();
  }

  if (aba === 'perfil' &&
      typeof renderProfile === 'function') {
    renderProfile();
  }

  if (aba === 'suporte') {
    if (typeof renderSupportTickets === 'function') {
      renderSupportTickets();
    }

    if (typeof recommendByTopic === 'function') {
      recommendByTopic();
    }
  }
}


// =========================================
// ENCERRAR SESSÃO
// =========================================

async function logout() {
  try {
    const res = await apiRequest('logout');

    window.location.href = res.redirect || 'login.php';
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}


// =========================================
// MENUS SUSPENSOS
// =========================================

function closeAllPopovers(except = null) {
  document.querySelectorAll('details[data-popover-root][open]')
    .forEach(popover => {
      if (popover !== except) {
        popover.open = false;

        const trigger = popover.querySelector(
          'summary[aria-controls]'
        );

        if (trigger) {
          trigger.setAttribute('aria-expanded', 'false');
        }
      }
    });
}


// =========================================
// INICIALIZAÇÃO GERAL
// =========================================

document.addEventListener('DOMContentLoaded', () => {

  // =========================================
  // TEMA CLARO E ESCURO
  // =========================================

  const themeIcon = document.getElementById('themeIcon');
  const themeLabel = document.getElementById('themeLabel');
  const themeToggle = document.getElementById('themeToggle');

  const atualizarControleTema = (escuro) => {

    if (themeIcon) {
      themeIcon.textContent = escuro ? '☀️' : '🌙';
    }

    if (themeLabel) {
      themeLabel.textContent = escuro
        ? 'Modo escuro'
        : 'Modo claro';
    }

    if (themeToggle) {
      themeToggle.setAttribute(
        'aria-pressed',
        String(escuro)
      );
    }
  };

  const escuro =
    localStorage.getItem('biblioteca_theme') === 'dark';

  document.documentElement.classList.toggle('dark', escuro);

  atualizarControleTema(escuro);

  if (themeToggle) {
    themeToggle.addEventListener('click', () => {

      const ativouEscuro =
        document.documentElement.classList.toggle('dark');

      localStorage.setItem(
        'biblioteca_theme',
        ativouEscuro ? 'dark' : 'light'
      );

      atualizarControleTema(ativouEscuro);
    });
  }


  // =========================================
  // MENUS SUSPENSOS
  // =========================================

  document.querySelectorAll('details[data-popover-root]')
    .forEach(popover => {

      const trigger = popover.querySelector(
        'summary[aria-controls]'
      );

      popover.addEventListener('toggle', () => {

        if (trigger) {
          trigger.setAttribute(
            'aria-expanded',
            String(popover.open)
          );
        }

        if (popover.open) {
          closeAllPopovers(popover);
        }
      });
    });


  // =========================================
  // ATALHOS DE PERFIL
  // =========================================

  document.querySelectorAll('[data-profile-tab]')
    .forEach(button => {

      button.addEventListener('click', () => {

        switchTab(button.dataset.profileTab);

        closeAllPopovers();
      });
    });


  // =========================================
  // BOTÃO SAIR
  // =========================================

  const logoutBtn = document.getElementById('logoutBtn');

  if (logoutBtn) {
    logoutBtn.addEventListener('click', () => {
      closeAllPopovers();
      logout();
    });
  }


  // =========================================
  // FECHAR MENUS AO CLICAR FORA
  // =========================================

  document.addEventListener('click', (e) => {

    const target = e.target instanceof Element
      ? e.target
      : null;

    if (!target || !target.closest('[data-popover-root]')) {
      closeAllPopovers();
    }
  });


  // =========================================
  // FECHAR MODAIS COM ESC
  // =========================================

  document.addEventListener('keydown', (e) => {

    if (e.key === 'Escape') {

      closeAllPopovers();

      if (typeof closeBookModal === 'function') {
        closeBookModal();
      }
    }
  });


  // =========================================
  // INICIALIZAÇÃO DA BIBLIOTECA
  // =========================================

  syncUserUI();

  // Exibe a estante inicial
  const requestedTab = new URLSearchParams(window.location.search).get('tab');
  if (requestedTab && document.getElementById('tab-' + requestedTab)) {
    switchTab(requestedTab);
    if (requestedTab === 'estantes' && typeof renderShelf === 'function') {
      renderShelf();
    }
  } else if (typeof renderShelf === 'function') {
    renderShelf();
  }

});
