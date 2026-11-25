/**
 * Modais (Detalhes da Obra, Leitor PDF, Grifo, Dicionário, Audiobook, Login e VLibras).
 */

function handleBackdropClick(event, modalId, closeFn) {
  if (event.target && event.target.id === modalId) {
    closeFn();
  }
}

function openBookModal(id) {
  const book = appState.books.find(b => Number(b.id) === Number(id));
  if (!book) return;
  selectedBookId = book.id;

  document.getElementById('modalCourseTag').textContent = book.course;
  document.getElementById('modalTitle').textContent = book.title;
  document.getElementById('modalAuthor').textContent = book.author;
  document.getElementById('modalStock').textContent = `${book.stock} unidade(s)`;
  document.getElementById('modalFormat').textContent = book.format;
  document.getElementById('modalSynopsis').textContent = book.synopsis;

  const reserveBtn = document.getElementById('reserveBookBtn');
  if (reserveBtn) {
    const outOfStock = Number(book.stock) <= 0;
    reserveBtn.disabled = outOfStock;
    reserveBtn.classList.toggle('opacity-50', outOfStock);
    reserveBtn.classList.toggle('cursor-not-allowed', outOfStock);
    reserveBtn.textContent = outOfStock ? '📅 Sem Exemplar Físico Disponível' : '📅 Reservar Exemplar Físico';
  }

  const coverBox = document.getElementById('modalCoverBox');
  if (book.cover) {
    coverBox.className = `relative w-44 h-60 rounded-xl shadow-lg overflow-hidden text-white ${book.bg}`;
    coverBox.innerHTML = `<img src="${escapeHtml(book.cover)}" alt="${escapeHtml(book.title)}" class="w-full h-full object-cover" />`;
  } else {
    coverBox.className = `relative w-44 h-60 rounded-xl shadow-lg overflow-hidden flex flex-col justify-between p-4 text-white ${book.bg}`;
    coverBox.innerHTML = `
      <span class="text-[10px] font-bold uppercase">${escapeHtml(book.course)}</span>
      <strong class="text-sm leading-snug">${escapeHtml(book.title)}</strong>
      <span class="text-[10px]">★ ${Number(book.rating).toFixed(1)}</span>
    `;
  }

  renderReviews();
  renderPdfContent();
  renderHighlights();
  setModalTab('info');
  document.getElementById('bookModal').classList.remove('hidden');
}

function closeBookModal() {
  stopAudioTimer();
  const modal = document.getElementById('bookModal');
  if (modal) modal.classList.add('hidden');
}

function setModalTab(tab) {
  document.getElementById('modalTabInfo').classList.toggle('hidden', tab !== 'info');
  document.getElementById('modalTabReader').classList.toggle('hidden', tab !== 'reader');
  document.getElementById('mtab-info').className = tab === 'info'
    ? 'px-3.5 py-1.5 rounded-lg bg-[#4a3723] text-white'
    : 'px-3.5 py-1.5 rounded-lg bg-white dark:bg-stone-800';
  document.getElementById('mtab-reader').className = tab === 'reader'
    ? 'px-3.5 py-1.5 rounded-lg bg-[#4a3723] text-white'
    : 'px-3.5 py-1.5 rounded-lg bg-white dark:bg-stone-800';
}

function renderPdfContent() {
  const el = document.getElementById('pdfTextArea');
  const book = getSelectedBook();
  if (!el || !book) return;

  const paragraphs = isTranslated
    ? (book.excerptEn && book.excerptEn.length ? book.excerptEn : [book.synopsis])
    : (book.excerptPt && book.excerptPt.length ? book.excerptPt : [book.synopsis]);

  el.innerHTML = `
    <p class="font-sans text-xs uppercase tracking-wider text-stone-400">${escapeHtml(book.title)} — ${escapeHtml(book.author)}</p>
    ${paragraphs.map(p => `<p>${escapeHtml(p)}</p>`).join('')}
  `;
}

function toggleLanguage() {
  isTranslated = !isTranslated;
  document.getElementById('readerLangBtn').textContent = isTranslated
    ? '🌐 Idioma: Traduzido (EN)'
    : '🌐 Idioma: Original (PT)';
  renderPdfContent();
}

async function highlightText() {
  const book = getSelectedBook();
  if (!book) return;
  const txt = window.getSelection().toString().trim();
  if (!txt) {
    showToast('Selecione um trecho do texto primeiro!', 'error');
    return;
  }

  try {
    const res = await apiRequest('add_highlight', { bookId: book.id, text: txt });
    renderHighlights();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function renderHighlights() {
  const book = getSelectedBook();
  const box = document.getElementById('highlightsBox');
  if (!book || !box) return;

  const list = (appState.highlights && appState.highlights[book.id]) ? appState.highlights[book.id] : [];
  box.innerHTML = list.length
    ? list.map(t => `<div class="p-2 rounded bg-yellow-200/80 dark:bg-yellow-900/40 text-stone-900 dark:text-yellow-100">“${escapeHtml(t)}”</div>`).join('')
    : `<p class="text-stone-400">Nenhum trecho grifado ainda.</p>`;
}

function checkDictionary() {
  const sel = window.getSelection().toString().trim().toLowerCase();
  const out = document.getElementById('dictOutput');
  if (!out) return;

  if (!sel) {
    out.textContent = 'Selecione uma palavra (ex: prepared, normalização, integridade, acid, tls).';
    return;
  }

  const glossary = appState.glossary || {};
  const key = Object.keys(glossary).find(k => sel.includes(k));
  out.innerHTML = key
    ? `<strong>${escapeHtml(key.toUpperCase())}:</strong> ${escapeHtml(glossary[key])}`
    : `<strong>${escapeHtml(sel)}:</strong> Conceito técnico da bibliografia Fatec.`;
}

function formatAudioTime(totalSec) {
  const mins = String(Math.floor(totalSec / 60)).padStart(2, '0');
  const secs = String(totalSec % 60).padStart(2, '0');
  return `${mins}:${secs}`;
}

function stopAudioTimer() {
  isPlayingAudio = false;
  if (audioTimerId) {
    clearInterval(audioTimerId);
    audioTimerId = null;
  }
  const btn = document.getElementById('audioBtn');
  const timeEl = document.getElementById('audioTime');
  if (btn) btn.textContent = '▶️ Audiobook';
  if (timeEl) timeEl.textContent = `Salvo em ${formatAudioTime(audioSeconds)}`;
}

function toggleAudio() {
  const btn = document.getElementById('audioBtn');
  const timeEl = document.getElementById('audioTime');
  if (!btn || !timeEl) return;

  if (isPlayingAudio) {
    stopAudioTimer();
    return;
  }

  isPlayingAudio = true;
  btn.textContent = '⏸️ Pausar';
  timeEl.textContent = `Ouvindo ${formatAudioTime(audioSeconds)}...`;

  audioTimerId = setInterval(() => {
    audioSeconds += 1;
    timeEl.textContent = `Ouvindo ${formatAudioTime(audioSeconds)}...`;
  }, 1000);
}

function shareNoDownload() {
  const book = getSelectedBook();
  if (!book) return;
  const link = `https://biblioteca.fatecararaquara.edu.br/leitor.php?obra=${book.id}`;
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(link).catch(() => {});
  }
  showToast(`Link de leitura online copiado: ${link}`, 'info');
}

async function addReview(event) {
  event.preventDefault();
  const book = getSelectedBook();
  if (!book) return;

  const stars = parseInt(document.getElementById('revStars').value, 10);
  const text = document.getElementById('revComment').value.trim();
  if (!text) return;

  try {
    const res = await apiRequest('add_review', {
      bookId: book.id,
      stars,
      text
    });
    document.getElementById('revComment').value = '';
    renderReviews();
    renderShelf();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function renderReviews() {
  const book = getSelectedBook();
  const box = document.getElementById('modalReviewsBox');
  if (!book || !box) return;

  const list = (appState.reviews && appState.reviews[book.id]) ? appState.reviews[book.id] : [];
  if (list.length === 0) {
    box.innerHTML = `<p class="text-xs text-stone-400">Seja o primeiro a avaliar esta obra.</p>`;
    return;
  }

  box.innerHTML = list.map(r => `
    <div class="p-2.5 rounded-xl bg-white dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800 text-xs">
      <div class="flex justify-between font-bold">
        <span>${escapeHtml(r.user)}</span>
        <span class="text-amber-600">${'★'.repeat(Math.max(1, Math.min(5, Number(r.stars))))}</span>
      </div>
      <p class="mt-1 text-stone-600 dark:text-stone-300">${escapeHtml(r.text)}</p>
    </div>
  `).join('');
}

function toggleLibrasWidget() {
  const widget = document.getElementById('vlibrasWidget');
  if (widget) widget.classList.toggle('hidden');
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
