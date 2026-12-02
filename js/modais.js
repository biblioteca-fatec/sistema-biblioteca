/**
 * Modais: Detalhes do Livro, Leitor PDF, Grifo, Dicionário, Audiobook e VLibras.
 */

function handleBackdropClick(event, modalId, fecharFn) {
  if (event.target && event.target.id === modalId) {
    fecharFn();
  }
}

// 1. MODAL DO LIVRO
function openBookModal(id) {
  const livro = (appState.books || []).find(b => Number(b.id) === Number(id));
  if (!livro) return;
  selectedBookId = livro.id;

  document.getElementById('modalCourseTag').textContent = livro.course;
  document.getElementById('modalTitle').textContent = livro.title;
  document.getElementById('modalAuthor').textContent = livro.author;
  document.getElementById('modalStock').textContent = livro.stock + ' unidade(s)';
  document.getElementById('modalFormat').textContent = livro.format;
  document.getElementById('modalSynopsis').textContent = livro.synopsis;

  // Atualiza botão conforme estoque e empréstimos do usuário atual
  const btnReserva = document.getElementById('reserveBookBtn');
  const semEstoque = Number(livro.stock) <= 0;
  const raAtual = (appState.currentUser || {}).ra;
  const emprestimoAtual = (appState.loans || []).find(emp =>
    Number(emp.bookId) === Number(livro.id) && emp.ra === raAtual && emp.status !== 'Devolvido'
  );
  const aguardandoAprovacao = emprestimoAtual && emprestimoAtual.status === 'Solicitado';
  const livroDigital = livro.format !== 'FÍSICO';
  btnReserva.disabled = livroDigital || semEstoque || Boolean(emprestimoAtual);
  btnReserva.classList.toggle('opacity-50', btnReserva.disabled);
  btnReserva.classList.toggle('cursor-not-allowed', btnReserva.disabled);
  btnReserva.textContent = aguardandoAprovacao
    ? '📅 Pedido aguardando aprovação'
    : emprestimoAtual
      ? '📅 Estoque esgotado no momento'
      : livroDigital
        ? '📅 Sem exemplar físico'
        : semEstoque
          ? '📅 Sem Exemplar Físico Disponível'
          : Number(appState.currentRole) === 1
            ? '📅 Pedir livro físico'
            : '📅 Reservar Exemplar Físico';

  // Mostra capa ou card colorido padrão
  const coverBox = document.getElementById('modalCoverBox');
  if (livro.cover) {
    coverBox.className = `relative w-44 h-60 rounded-xl shadow-lg overflow-hidden text-white ${livro.bg}`;
    coverBox.innerHTML = `<img src="${escapeHtml(livro.cover)}" alt="${escapeHtml(livro.title)}" class="w-full h-full object-cover" />`;
  } else {
    coverBox.className = `relative w-44 h-60 rounded-xl shadow-lg overflow-hidden flex flex-col justify-between p-4 text-white ${livro.bg}`;
    coverBox.innerHTML = `
      <span class="text-[10px] font-bold uppercase">${escapeHtml(livro.course)}</span>
      <strong class="text-sm leading-snug">${escapeHtml(livro.title)}</strong>
      <span class="text-[10px]">★ ${Number(livro.rating).toFixed(1)}</span>`;
  }

  renderReviews();
  renderPdfContent();
  renderHighlights();
  setModalTab('info');
  document.getElementById('bookModal').classList.remove('hidden');
}

function closeBookModal() {
  stopAudioTimer();
  document.getElementById('bookModal').classList.add('hidden');
}

async function reserveBook() {
  if (!selectedBookId) return;

  const bookId = selectedBookId;
  try {
    const res = await apiRequest('reserve_book', { bookId });
    if (typeof renderShelf === 'function') renderShelf();
    openBookModal(bookId);
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

function saveToCollection() {
  const livro = (appState.books || []).find(item => Number(item.id) === Number(selectedBookId));
  if (!livro) return;

  openCollectionPicker(appState.collections || [], livro.id, async collectionId => {
    try {
      const payload = await anexarSenhaConfirmacao('add_to_collection', {
        bookId: livro.id,
        collectionId,
      });
      const res = await apiRequest('add_to_collection', payload);
      if (typeof renderShelf === 'function') renderShelf();
      openBookModal(livro.id);
      showToast(res.message, 'success');
    } catch (erro) {
      showToast(erro.message, 'error');
    }
  });
}

function setModalTab(aba) {
  document.getElementById('modalTabInfo').classList.toggle('hidden', aba !== 'info');
  document.getElementById('modalTabReader').classList.toggle('hidden', aba !== 'reader');

  document.getElementById('mtab-info').className = aba === 'info'
    ? 'px-3.5 py-1.5 rounded-lg bg-[#4a3723] text-white'
    : 'px-3.5 py-1.5 rounded-lg bg-white dark:bg-stone-800';
  document.getElementById('mtab-reader').className = aba === 'reader'
    ? 'px-3.5 py-1.5 rounded-lg bg-[#4a3723] text-white'
    : 'px-3.5 py-1.5 rounded-lg bg-white dark:bg-stone-800';
}

// 2. LEITOR PDF, TRADUÇÃO, GRIFO E DICIONÁRIO
function renderPdfContent() {
  const livro = getSelectedBook();
  if (!livro) return;

  const paragrafos = isTranslated ? livro.excerptEn : livro.excerptPt;
  let html = `<p class="font-sans text-xs uppercase tracking-wider text-stone-400">${escapeHtml(livro.title)} — ${escapeHtml(livro.author)}</p>`;
  for (const p of paragrafos || [livro.synopsis]) {
    html += `<p>${escapeHtml(p)}</p>`;
  }
  document.getElementById('pdfTextArea').innerHTML = html;
}

function toggleLanguage() {
  isTranslated = !isTranslated;
  document.getElementById('readerLangBtn').textContent = isTranslated ? '🌐 Idioma: Traduzido (EN)' : '🌐 Idioma: Original (PT)';
  renderPdfContent();
}

async function highlightText() {
  const livro = getSelectedBook();
  const texto = window.getSelection().toString().trim();
  if (!livro || !texto) {
    showToast('Selecione um trecho do texto primeiro!', 'error');
    return;
  }

  try {
    const res = await apiRequest('add_highlight', { bookId: livro.id, text: texto });
    renderHighlights();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

function renderHighlights() {
  const livro = getSelectedBook();
  const box = document.getElementById('highlightsBox');
  if (!livro) return;

  const lista = (appState.highlights && appState.highlights[livro.id]) || [];
  if (lista.length === 0) {
    box.innerHTML = `<p class="text-stone-400">Nenhum trecho grifado ainda.</p>`;
    return;
  }

  let html = '';
  for (const trecho of lista) {
    html += `<div class="p-2 rounded bg-yellow-200/80 dark:bg-yellow-900/40 text-stone-900 dark:text-yellow-100">“${escapeHtml(trecho)}”</div>`;
  }
  box.innerHTML = html;
}

function checkDictionary() {
  const selecao = window.getSelection().toString().trim().toLowerCase();
  const out = document.getElementById('dictOutput');

  if (!selecao) {
    out.textContent = 'Selecione uma palavra (ex: prepared, normalização, integridade, acid, tls).';
    return;
  }

  const glossario = appState.glossary || {};
  const chave = Object.keys(glossario).find(k => selecao.includes(k));

  out.innerHTML = chave
    ? `<strong>${escapeHtml(chave.toUpperCase())}:</strong> ${escapeHtml(glossario[chave])}`
    : `<strong>${escapeHtml(selecao)}:</strong> Conceito técnico da bibliografia Fatec.`;
}

// 3. AUDIOBOOK (CRONÔMETRO SIMPLES)
function formatAudioTime(segundos) {
  const min = String(Math.floor(segundos / 60)).padStart(2, '0');
  const seg = String(segundos % 60).padStart(2, '0');
  return `${min}:${seg}`;
}

function stopAudioTimer() {
  isPlayingAudio = false;
  clearInterval(audioTimerId);
  document.getElementById('audioBtn').textContent = '▶️ Audiobook';
  document.getElementById('audioTime').textContent = 'Salvo em ' + formatAudioTime(audioSeconds);
}

function toggleAudio() {
  if (isPlayingAudio) {
    stopAudioTimer();
    return;
  }
  isPlayingAudio = true;
  document.getElementById('audioBtn').textContent = '⏸️ Pausar';
  document.getElementById('audioTime').textContent = 'Ouvindo ' + formatAudioTime(audioSeconds) + '...';

  audioTimerId = setInterval(() => {
    audioSeconds += 1;
    document.getElementById('audioTime').textContent = 'Ouvindo ' + formatAudioTime(audioSeconds) + '...';
  }, 1000);
}

function shareNoDownload() {
  const livro = getSelectedBook();
  if (!livro) return;
  const link = `https://biblioteca.fatecararaquara.edu.br/leitor.php?obra=${livro.id}`;
  if (navigator.clipboard) navigator.clipboard.writeText(link).catch(() => { });
  showToast('Link de leitura online copiado: ' + link, 'info');
}

// 4. AVALIAÇÕES
async function addReview(event) {
  event.preventDefault();
  const livro = getSelectedBook();
  const stars = parseInt(document.getElementById('revStars').value, 10);
  const text = document.getElementById('revComment').value.trim();
  if (!livro || !text) return;

  try {
    const res = await apiRequest('add_review', { bookId: livro.id, stars, text });
    document.getElementById('revComment').value = '';
    renderReviews();
    renderShelf();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

function renderReviews() {
  const livro = getSelectedBook();
  const box = document.getElementById('modalReviewsBox');
  if (!livro) return;

  const lista = (appState.reviews && appState.reviews[livro.id]) || [];
  if (lista.length === 0) {
    box.innerHTML = `<p class="text-xs text-stone-400">Seja o primeiro a avaliar esta obra.</p>`;
    return;
  }

  let html = '';
  for (const rev of lista) {
    const estrelas = '★'.repeat(rev.stars);
    html += `
      <div class="p-2.5 rounded-xl bg-white dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800 text-xs">
        <div class="flex justify-between font-bold">
          <span>${escapeHtml(rev.user)}</span>
          <span class="text-amber-600">${estrelas}</span>
        </div>
        <p class="mt-1 text-stone-600 dark:text-stone-300">${escapeHtml(rev.text)}</p>
      </div>`;
  }
  box.innerHTML = html;
}

function openAuthModal() {
  closeAllPopovers();
  const feedback = document.getElementById('authFeedback');
  if (feedback) feedback.classList.add('hidden');
  document.getElementById('authModal').classList.remove('hidden');
}

function closeAuthModal() {
  const modal = document.getElementById('authModal');
  if (modal) modal.classList.add('hidden');
}

async function submitAuthLogin(event) {
  event.preventDefault();
  const ra = document.getElementById('authRaInput').value.trim();
  const password = document.getElementById('authPassInput').value;
  const feedback = document.getElementById('authFeedback');

  try {
    const res = await apiRequest('login', { ra, password });
    closeAuthModal();
    if (Number(appState.currentRole) === 1 && activeTab === 'gestao') {
      switchTab('estantes');
    } else if (activeTab === 'gestao' && typeof renderReportTable === 'function') {
      renderReportTable();
    }
    if (typeof renderShelf === 'function') renderShelf();
    showToast(res.message, 'success');
  } catch (err) {
    if (feedback) {
      feedback.textContent = err.message;
      feedback.className = 'text-[11px] font-semibold text-red-600';
    }
  }
}

async function recoverPassword() {
  const ra = document.getElementById('authRaInput').value.trim();
  const feedback = document.getElementById('authFeedback');
  try {
    const res = await apiRequest('recover_password', { ra });
    if (feedback) {
      feedback.textContent = res.message;
      feedback.className = 'text-[11px] font-semibold text-emerald-700 dark:text-emerald-400';
    }
  } catch (err) {
    if (feedback) {
      feedback.textContent = err.message;
      feedback.className = 'text-[11px] font-semibold text-red-600';
    }
  }
}
