/**
 * Seção de Empréstimos e Reservas.
 */

// Desenha a tabela de empréstimos na aba Empréstimos
function renderLoans() {
  const tbody = document.getElementById('loansTableBody');
  const lista = appState.loans || [];
  const ehEquipe = Number(appState.currentRole) >= 2;

  if (lista.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="p-4 text-center text-stone-500">Nenhum empréstimo registrado.</td></tr>`;
    return;
  }

  let html = '';
  for (const emp of lista) {
    const aguardandoAprovacao = emp.status === 'Solicitado';
    const devolvido = emp.status === 'Devolvido';
    let corStatus = 'bg-amber-100 text-amber-900';
    if (emp.status === 'Devolvido') corStatus = 'bg-emerald-100 text-emerald-900';
    if (emp.status === 'Renovado') corStatus = 'bg-sky-100 text-sky-900';
    if (aguardandoAprovacao) corStatus = 'bg-orange-100 text-orange-900';

    let botoes = `<span class="text-stone-400">Concluído</span>`;
    if (aguardandoAprovacao && ehEquipe) {
      botoes = `<button type="button" onclick="approvePhysicalRequest(${emp.id})" class="font-bold text-emerald-700 dark:text-emerald-400 hover:underline">Aceitar pedido</button>`;
    } else if (aguardandoAprovacao) {
      botoes = `<span class="text-amber-800 dark:text-amber-300 font-semibold">Aguardando aprovação da bibliotecária</span>`;
    } else if (!devolvido && ehEquipe) {
      botoes = `<div class="flex flex-col items-start gap-1.5">
        ${emp.renewalRequested ? '<span class="text-amber-800 dark:text-amber-300 font-semibold">Aluno solicitou renovação</span>' : ''}
        <div class="flex items-center gap-2.5">
          <button type="button" onclick="renewLoan(${emp.id})" class="font-bold text-[#4a3723] dark:text-amber-400 hover:underline">${emp.renewalRequested ? 'Aprovar pedido' : 'Renovar'}</button>
          <button type="button" onclick="returnLoan(${emp.id})" class="font-bold text-emerald-700 dark:text-emerald-400 hover:underline">Devolver</button>
        </div>
      </div>`;
    } else if (!devolvido && emp.renewalRequested) {
      botoes = `<span class="text-amber-800 dark:text-amber-300 font-semibold">Pedido de renovação enviado à bibliotecária</span>`;
    } else if (!devolvido) {
      botoes = `<button type="button" onclick="requestLoanRenewal(${emp.id})" class="font-bold text-[#4a3723] dark:text-amber-400 hover:underline">Pedir renovação</button>`;
    }

    html += `
      <tr>
        <td class="p-3 font-bold">${escapeHtml(emp.title)}</td>
        <td class="p-3 font-mono">${escapeHtml(emp.ra)}</td>
        <td class="p-3">${escapeHtml(emp.date)}</td>
        <td class="p-3">${aguardandoAprovacao ? '—' : escapeHtml(emp.due)}</td>
        <td class="p-3"><span class="px-2 py-0.5 rounded-full font-bold ${corStatus}">${aguardandoAprovacao ? 'Aguardando aprovação' : escapeHtml(emp.status)}</span></td>
        <td class="p-3">${botoes}</td>
      </tr>`;
  }

  tbody.innerHTML = html;
}

async function approvePhysicalRequest(loanId) {
  try {
    const res = await apiRequest('approve_reservation', { loanId });
    renderLoans();
    renderShelf();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

async function requestLoanRenewal(loanId) {
  try {
    const res = await apiRequest('request_renewal', { loanId });
    renderLoans();
    showToast(res.message, 'success');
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
