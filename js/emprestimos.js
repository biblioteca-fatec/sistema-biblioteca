/**
 * Gerenciamento da seção de Empréstimos e Reservas.
 */

function getLoanStatusBadgeClass(status) {
  switch (status) {
    case 'Devolvido':
      return 'bg-emerald-100 text-emerald-900 dark:bg-emerald-900/40 dark:text-emerald-200';
    case 'Renovado':
      return 'bg-sky-100 text-sky-900 dark:bg-sky-900/40 dark:text-sky-200';
    default:
      return 'bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-200';
  }
}

function renderLoans() {
  const tbody = document.getElementById('loansTableBody');
  if (!tbody) return;

  if (!appState.loans || appState.loans.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="p-4 text-center text-stone-500">Nenhum empréstimo registrado.</td></tr>`;
    return;
  }

  tbody.innerHTML = appState.loans.map(l => {
    const isReturned = l.status === 'Devolvido';
    return `
      <tr>
        <td class="p-3 font-bold">${escapeHtml(l.title)}</td>
        <td class="p-3 font-mono">${escapeHtml(l.ra)}</td>
        <td class="p-3">${escapeHtml(l.date)}</td>
        <td class="p-3">${escapeHtml(l.due)}</td>
        <td class="p-3">
          <span class="px-2 py-0.5 rounded-full font-bold ${getLoanStatusBadgeClass(l.status)}">${escapeHtml(l.status)}</span>
        </td>
        <td class="p-3">
          ${isReturned
            ? `<span class="text-stone-400">Concluído</span>`
            : `<div class="flex items-center gap-2.5">
                <button type="button" onclick="renewLoan(${Number(l.id)})" class="font-bold text-[#4a3723] dark:text-amber-400 hover:underline">Renovar</button>
                <button type="button" onclick="returnLoan(${Number(l.id)})" class="font-bold text-emerald-700 dark:text-emerald-400 hover:underline">Devolver</button>
              </div>`
          }
        </td>
      </tr>
    `;
  }).join('');
}

async function reserveBook() {
  const book = getSelectedBook();
  if (!book) return;
  if (Number(book.stock) <= 0) {
    showToast('Sem exemplares físicos disponíveis no momento.', 'error');
    return;
  }

  try {
    const res = await apiRequest('reserve_book', { bookId: book.id });
    renderShelf();
    if (activeTab === 'emprestimos') renderLoans();
    openBookModal(book.id);
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function renewLoan(loanId) {
  try {
    const res = await apiRequest('renew_loan', { loanId });
    renderLoans();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function returnLoan(loanId) {
  try {
    const res = await apiRequest('return_loan', { loanId });
    renderLoans();
    renderShelf();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}
