/**
 * Seção de Empréstimos e Reservas.
 */

// Desenha a tabela de empréstimos na aba Empréstimos
function renderLoans() {
  const tbody = document.getElementById('loansTableBody');
  const lista = appState.loans || [];

  if (lista.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="p-4 text-center text-stone-500">Nenhum empréstimo registrado.</td></tr>`;
    return;
  }

  let html = '';
  for (const emp of lista) {
    const devolvido = emp.status === 'Devolvido';
    let corStatus = 'bg-amber-100 text-amber-900';
    if (emp.status === 'Devolvido') corStatus = 'bg-emerald-100 text-emerald-900';
    if (emp.status === 'Renovado') corStatus = 'bg-sky-100 text-sky-900';

    const botoes = devolvido
      ? `<span class="text-stone-400">Concluído</span>`
      : `<div class="flex items-center gap-2.5">
           <button type="button" onclick="renewLoan(${emp.id})" class="font-bold text-[#4a3723] dark:text-amber-400 hover:underline">Renovar</button>
           <button type="button" onclick="returnLoan(${emp.id})" class="font-bold text-emerald-700 dark:text-emerald-400 hover:underline">Devolver</button>
         </div>`;

    html += `
      <tr>
        <td class="p-3 font-bold">${escapeHtml(emp.title)}</td>
        <td class="p-3 font-mono">${escapeHtml(emp.ra)}</td>
        <td class="p-3">${escapeHtml(emp.date)}</td>
        <td class="p-3">${escapeHtml(emp.due)}</td>
        <td class="p-3"><span class="px-2 py-0.5 rounded-full font-bold ${corStatus}">${escapeHtml(emp.status)}</span></td>
        <td class="p-3">${botoes}</td>
      </tr>`;
  }

  tbody.innerHTML = html;
}

// Reserva o livro aberto no modal
async function reserveBook() {
  const livro = getSelectedBook();
  if (!livro) return;

  try {
    const res = await apiRequest('reserve_book', { bookId: livro.id });
    renderShelf();
    if (activeTab === 'emprestimos') renderLoans();
    openBookModal(livro.id);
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

// Renova um empréstimo por +14 dias
async function renewLoan(loanId) {
  try {
    const res = await apiRequest('renew_loan', { loanId });
    renderLoans();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Devolve um livro e atualiza o estoque na estante
async function returnLoan(loanId) {
  try {
    const res = await apiRequest('return_loan', { loanId });
    renderLoans();
    renderShelf();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}
