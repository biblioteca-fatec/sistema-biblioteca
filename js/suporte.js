/**
 * Seção de Suporte Institucional e Recomendação por Tema.
 */

// Mostra os chamados de suporte já salvos no banco
function renderSupportTickets() {
  const box = document.getElementById('supportTicketsBox');
  const listaEl = document.getElementById('supportTicketsList');
  const chamados = appState.supportTickets || [];

  if (chamados.length === 0) {
    box.classList.add('hidden');
    listaEl.innerHTML = '';
    return;
  }

  box.classList.remove('hidden');
  let html = '';
  for (const t of chamados) {
    html += `
      <div class="p-2.5 rounded-lg bg-white dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
        <div class="flex justify-between font-bold text-[11px]">
          <span>${escapeHtml(t.email)}</span>
          <span class="text-emerald-700 dark:text-emerald-400">${escapeHtml(t.status)} • ${escapeHtml(t.date)}</span>
        </div>
        <p class="mt-1 text-stone-600 dark:text-stone-300">${escapeHtml(t.message)}</p>
      </div>`;
  }
  listaEl.innerHTML = html;
}

// Envia uma solicitação de suporte para o banco MySQL
async function submitSupport(event) {
  event.preventDefault();
  const email = document.getElementById('supportEmailInput').value.trim();
  const msgEl = document.getElementById('supportMessageInput');

  try {
    const res = await apiRequest('submit_support', { email, message: msgEl.value.trim() });
    msgEl.value = '';
    renderSupportTickets();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Busca sugestões de livros por tema ou pelo curso do usuário
function recommendByTopic(event) {
  if (event) event.preventDefault();
  const termo = document.getElementById('topicSearchInput').value.trim().toLowerCase();
  const box = document.getElementById('topicRecommendOutput');
  const curso = appState.currentUser ? appState.currentUser.course : 'ADS';
  const livros = appState.books || [];

  // Se não digitou nada, sugere até 3 livros do curso do usuário
  if (!termo) {
    const doCurso = livros.filter(b => b.course === curso).slice(0, 3);
    let html = `<p class="font-semibold">Sugestões prontas para o seu curso (${escapeHtml(curso)}):</p>`;
    for (const livro of doCurso) {
      html += `<button type="button" onclick="openBookModal(${livro.id})" class="block text-left hover:underline">• ${escapeHtml(livro.title)} (★ ${Number(livro.rating).toFixed(1)})</button>`;
    }
    box.innerHTML = html;
    return;
  }

  // Filtra obras que contêm o termo pesquisado
  const encontrados = livros.filter(b =>
    (b.title + ' ' + b.author + ' ' + b.category + ' ' + b.course + ' ' + b.synopsis).toLowerCase().includes(termo)
  );

  if (encontrados.length === 0) {
    box.innerHTML = `<p>Nenhuma obra encontrada para "<strong>${escapeHtml(termo)}</strong>".</p>`;
    return;
  }

  let html = `<p class="font-bold">Obras recomendadas:</p>`;
  for (const livro of encontrados) {
    html += `<button type="button" onclick="openBookModal(${livro.id})" class="block text-left hover:underline">• ${escapeHtml(livro.title)} (${escapeHtml(livro.category)} • ★ ${Number(livro.rating).toFixed(1)})</button>`;
  }
  box.innerHTML = html;
}
