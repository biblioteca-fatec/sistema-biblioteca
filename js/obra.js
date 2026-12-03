/**
 * Scripts simples da página dedicada da obra (obra.php).
 */

// Lê o estado inicial enviado pelo PHP
const estadoEl = document.getElementById('initial-state');
let appState = {};
try {
  appState = estadoEl ? JSON.parse(estadoEl.textContent) : {};
} catch (e) {
  appState = {};
}

let isTranslated = false;
let isPlayingAudio = false;
let audioSeconds = 220; // 03:40
let audioTimerId = null;

// Protege textos exibidos no HTML contra XSS
function escapeHtml(texto) {
  return String(texto ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

// Busca os dados do livro aberto atualmente
function getBook() {
  const idAtual = Number(window.OBRA_ATUAL_ID || 0);
  for (const livro of appState.books || []) {
    if (Number(livro.id) === idAtual) {
      return livro;
    }
  }
  return null;
}

function openBookPdf() {
  const livro = getBook();
  if (!livro || !livro.pdfUrl) {
    showToast('O link do PDF ainda não foi cadastrado para esta obra.', 'error');
    return;
  }

  let url;
  try {
    url = new URL(livro.pdfUrl);
  } catch {
    showToast('O link do PDF cadastrado para esta obra é inválido.', 'error');
    return;
  }

  if (!['http:', 'https:'].includes(url.protocol)) {
    showToast('O link do PDF cadastrado para esta obra é inválido.', 'error');
    return;
  }

  window.open(url.href, '_blank', 'noopener,noreferrer');
}

// Mostra uma mensagem rápida no canto da tela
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

// Envia uma ação para php/api.php e atualiza appState
async function apiRequest(action, payload = {}) {
  payload = await anexarSenhaConfirmacao(action, payload);
  const resposta = await fetch('php/api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action, ...payload })
  });
  const dados = await resposta.json();

  if (!resposta.ok || !dados.ok) {
    throw new Error(dados.message || 'Erro ao processar solicitação.');
  }

  if (dados.state) {
    appState = dados.state;
    syncBookStats();
  }

    // Pop-up de sucesso para as ações que alteram o banco
  if (acaoPedeSenha(action)) {
    window.__popupSucessoMsg = dados.message;
    mostrarPopupSucesso(dados.message);
  }
  return dados;
}

// Abre ou fecha painéis (formulário de avaliação, relato, etc.)
function togglePanel(id) {
  const el = document.getElementById(id);
  if (el) el.classList.toggle('hidden');
}

// Atualiza números de estoque, empréstimos, nota e avaliações na tela
function syncBookStats() {
  const livro = getBook();
  if (!livro) return;

  const avaliacoes = (appState.reviews && appState.reviews[livro.id]) || [];
  const semEstoque = Number(livro.stock) <= 0;

  const stockEl = document.getElementById('bookStockValue');
  const loansEl = document.getElementById('bookLoansValue');
  const ratingEl = document.getElementById('bookRatingText');
  const revCountEl = document.getElementById('bookReviewCountText');
  const badgeEl = document.getElementById('bookStatusBadge');
  const reserveBtn = document.getElementById('reserveBookPageBtn');
  const raAtual = (appState.currentUser || {}).ra;
  const emprestimoAtual = (appState.loans || []).find(emp =>
    Number(emp.bookId) === Number(livro.id) && emp.ra === raAtual && emp.status !== 'Devolvido'
  );
  const aguardandoAprovacao = emprestimoAtual && emprestimoAtual.status === 'Solicitado';
  const livroDigital = livro.format !== 'FÍSICO';

  if (stockEl) stockEl.textContent = livro.stock + ' unid.';
  if (loansEl) loansEl.textContent = livro.loans;
  if (ratingEl) ratingEl.textContent = Number(livro.rating).toFixed(1) + ' / 5';
  if (revCountEl) revCountEl.textContent = '(' + avaliacoes.length + ' avaliação(ões))';

  if (badgeEl) {
    const semEstoqueFisico = !livroDigital && semEstoque;
    badgeEl.textContent = livroDigital ? 'Leitura online' : (semEstoque ? 'Sem estoque físico' : 'Disponível');
    badgeEl.className = 'px-2.5 py-1 rounded-lg font-semibold text-white ' + (semEstoqueFisico ? 'bg-stone-500' : 'bg-emerald-700');
  }

  if (reserveBtn) {
    reserveBtn.disabled = livroDigital || semEstoque || Boolean(emprestimoAtual);
    reserveBtn.classList.toggle('opacity-50', reserveBtn.disabled);
    reserveBtn.classList.toggle('cursor-not-allowed', reserveBtn.disabled);
    const textoReserva = aguardandoAprovacao
      ? 'Pedido aguardando aprovação'
      : emprestimoAtual
        ? 'Estoque esgotado no momento'
        : livroDigital
          ? 'Sem exemplar físico'
          : semEstoque
            ? 'Sem Exemplar Disponível'
            : Number(appState.currentRole) === 1
              ? 'Pedir livro físico'
              : 'Reservar Exemplar Físico';
    reserveBtn.innerHTML = `<span>📅</span><span>${textoReserva}</span>`;
  }

  const statRating = document.getElementById('statRating');
  const statReviews = document.getElementById('statReviews');
  const statLoans = document.getElementById('statLoans');

  if (statRating) statRating.textContent = 'Nota ' + Number(livro.rating).toFixed(1);
  if (statReviews) statReviews.textContent = avaliacoes.length + ' opinião(ões)';
  if (statLoans) statLoans.textContent = livro.loans + ' reserva(s)';
}

// 2. AUDIOBOOK
function formatAudioTime(segundos) {
  const min = String(Math.floor(segundos / 60)).padStart(2, '0');
  const seg = String(segundos % 60).padStart(2, '0');
  return `${min}:${seg}`;
}

function toggleAudioBanner() {
  const banner = document.getElementById('audioBanner');
  if (!banner) return;
  const abrindo = banner.classList.contains('hidden');
  banner.classList.toggle('hidden');

  if (abrindo) {
    banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  } else if (isPlayingAudio) {
    toggleAudio();
  }
}

function toggleAudio() {
  const btn = document.getElementById('audioBtn');
  const timeEl = document.getElementById('audioTime');
  const labelEl = document.getElementById('audioActionLabel');

  if (isPlayingAudio) {
    isPlayingAudio = false;
    clearInterval(audioTimerId);
    if (btn) btn.textContent = '▶️ Reproduzir';
    if (timeEl) timeEl.textContent = 'Salvo em ' + formatAudioTime(audioSeconds);
    if (labelEl) labelEl.textContent = 'Ouvir Audiobook (' + formatAudioTime(audioSeconds) + ')';
    return;
  }

  isPlayingAudio = true;
  if (btn) btn.textContent = '⏸️ Pausar';
  if (timeEl) timeEl.textContent = 'Ouvindo ' + formatAudioTime(audioSeconds) + '...';

  audioTimerId = setInterval(() => {
    audioSeconds += 1;
    if (timeEl) timeEl.textContent = 'Ouvindo ' + formatAudioTime(audioSeconds) + '...';
    if (labelEl) labelEl.textContent = 'Audiobook (' + formatAudioTime(audioSeconds) + ')';
  }, 1000);
}

// 3. AVALIAÇÕES
function renderReviewsPage() {
  const livro = getBook();
  const grid = document.getElementById('reviewsCardsGrid');
  if (!livro || !grid) return;

  const lista = (appState.reviews && appState.reviews[livro.id]) || [];
  if (lista.length === 0) {
    grid.innerHTML = `
      <div class="col-span-full p-4 rounded-2xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800 text-stone-500 dark:text-stone-400">
        Nenhuma avaliação registrada ainda. Clique em "+ Escrever Avaliação" para ser o primeiro!
      </div>`;
    return;
  }

  let html = '';
  for (const rev of lista) {
    const estrelas = '★'.repeat(rev.stars || 5);
    html += `
      <div class="p-3.5 rounded-2xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800 space-y-1.5">
        <p class="text-amber-600 dark:text-amber-400 font-bold">${estrelas}</p>
        <p class="text-stone-700 dark:text-stone-300 leading-relaxed">“${escapeHtml(rev.text)}”</p>
        <p class="font-semibold text-[11px] pt-1 text-stone-500 dark:text-stone-400">— ${escapeHtml(rev.user)}</p>
      </div>`;
  }
  grid.innerHTML = html;
}

async function submitReviewPage(event) {
  event.preventDefault();
  const livro = getBook();
  const stars = parseInt(document.getElementById('revStarsPage').value, 10);
  const text = document.getElementById('revCommentPage').value.trim();
  if (!livro || !text) return;

  try {
    const res = await apiRequest('add_review', { bookId: livro.id, stars, text });
    document.getElementById('revCommentPage').value = '';
    document.getElementById('reviewFormBox').classList.add('hidden');
    renderReviewsPage();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// 4. RESERVA, COLEÇÕES, COMPARTILHAMENTO E RELATO
async function reserveBookPage() {
  const livro = getBook();
  if (!livro) return;

  try {
    const res = await apiRequest('reserve_book', { bookId: livro.id });
    const notificacao = res.state && Array.isArray(res.state.notifications)
      ? res.state.notifications[0]
      : null;
    const mensagem = notificacao && notificacao.message
      ? `${notificacao.title}: ${notificacao.message}`
      : res.message;
    showToast(mensagem, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

async function saveToCollectionPage() {
  const livro = getBook();
  if (!livro) return;

  openCollectionPicker(appState.collections || [], livro.id, async collectionId => {
    try {
      const res = await apiRequest('add_to_collection', { bookId: livro.id, collectionId });
      showToast(res.message, 'success');
    } catch (erro) {
      showToast(erro.message, 'error');
    }
  });
}

function shareNoDownloadPage() {
  const livro = getBook();
  if (!livro) return;
  const link = window.location.href.split('#')[0];
  if (navigator.clipboard) navigator.clipboard.writeText(link).catch(() => {});
  showToast('Link da página de leitura online copiado (sem download)!', 'info');
}

async function submitReportProblem(event) {
  event.preventDefault();
  const livro = getBook();
  const msgInput = document.getElementById('reportMessageInput');
  const texto = msgInput ? msgInput.value.trim() : '';
  const email = (appState.currentUser && appState.currentUser.email) || 'aluno@fatec.sp.gov.br';
  if (!livro || !texto) return;

  try {
    const res = await apiRequest('submit_support', {
      email,
      message: `[Relato - ${livro.title}] ${texto}`
    });
    msgInput.value = '';
    document.getElementById('reportBox').classList.add('hidden');
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Inicialização da página
document.addEventListener('DOMContentLoaded', () => {
  const themeBtn = document.getElementById('themeToggle');
  const themeIcon = document.getElementById('themeIcon');
  const themeLabel = document.getElementById('themeLabel');

  const atualizarTema = (escuro) => {
    if (themeIcon) themeIcon.textContent = escuro ? '☀️' : '🌙';
    if (themeLabel) themeLabel.textContent = escuro ? 'Modo escuro' : 'Modo claro';
    if (themeBtn) themeBtn.setAttribute('aria-pressed', String(escuro));
  };

  const escuroInicial = localStorage.getItem('biblioteca_theme') === 'dark';
  document.documentElement.classList.toggle('dark', escuroInicial);
  atualizarTema(escuroInicial);

  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const ativou = document.documentElement.classList.toggle('dark');
      localStorage.setItem('biblioteca_theme', ativou ? 'dark' : 'light');
      atualizarTema(ativou);
    });
  }

  renderReviewsPage();
  syncBookStats();
});
