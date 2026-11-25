/**
 * Seção de Suporte Institucional e Recomendação por Tema.
 */

function renderSupportTickets() {
  const box = document.getElementById('supportTicketsBox');
  const listEl = document.getElementById('supportTicketsList');
  if (!box || !listEl) return;

  const tickets = appState.supportTickets || [];
  if (tickets.length === 0) {
    box.classList.add('hidden');
    listEl.innerHTML = '';
    return;
  }

  box.classList.remove('hidden');
  listEl.innerHTML = tickets.map(t => `
    <div class="p-2.5 rounded-lg bg-white dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
      <div class="flex justify-between font-bold text-[11px]">
        <span>${escapeHtml(t.email)}</span>
        <span class="text-emerald-700 dark:text-emerald-400">${escapeHtml(t.status)} • ${escapeHtml(t.date)}</span>
      </div>
      <p class="mt-1 text-stone-600 dark:text-stone-300">${escapeHtml(t.message)}</p>
    </div>
  `).join('');
}

async function submitSupport(event) {
  event.preventDefault();
  const emailEl = document.getElementById('supportEmailInput');
  const msgEl = document.getElementById('supportMessageInput');
  if (!emailEl || !msgEl) return;

  try {
    const res = await apiRequest('submit_support', {
      email: emailEl.value.trim(),
      message: msgEl.value.trim()
    });
    msgEl.value = '';
    renderSupportTickets();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function recommendByTopic(event) {
  if (event) event.preventDefault();
  const input = document.getElementById('topicSearchInput');
  const box = document.getElementById('topicRecommendOutput');
  if (!input || !box) return;

  const q = input.value.trim().toLowerCase();
  const userCourse = (appState.currentUser && appState.currentUser.course) ? appState.currentUser.course : 'ADS';

  if (!q) {
    const courseBooks = appState.books.filter(b => b.course === userCourse).slice(0, 3);
    box.innerHTML = `
      <p class="font-semibold">Sugestões prontas para o seu curso (${escapeHtml(userCourse)}):</p>
      ${courseBooks.map(f => `
        <button type="button" onclick="openBookModal(${Number(f.id)})" class="block text-left hover:underline">
          • ${escapeHtml(f.title)} (★ ${Number(f.rating).toFixed(1)})
        </button>
      `).join('')}
    `;
    return;
  }

  const found = appState.books.filter(b =>
    b.title.toLowerCase().includes(q) ||
    b.author.toLowerCase().includes(q) ||
    b.category.toLowerCase().includes(q) ||
    b.course.toLowerCase().includes(q) ||
    (b.synopsis || '').toLowerCase().includes(q)
  );

  box.innerHTML = found.length
    ? `<p class="font-bold">Obras recomendadas:</p>` + found.map(f => `
        <button type="button" onclick="openBookModal(${Number(f.id)})" class="block text-left hover:underline">
          • ${escapeHtml(f.title)} (${escapeHtml(f.category)} • ★ ${Number(f.rating).toFixed(1)})
        </button>
      `).join('')
    : `<p>Nenhuma obra exata encontrada para "<strong>${escapeHtml(q)}</strong>".</p>
       <button type="button" onclick="openBookModal(1)" class="block text-left font-semibold hover:underline">
         • Sugestão: PHP &amp; MySQL: Desenvolvimento Web Procedural
       </button>`;
}
