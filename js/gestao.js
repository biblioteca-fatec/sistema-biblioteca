/**
 * Seção de Gestão: cadastro/edição de obras (CRUD), upload de capa e relatório.
 */

// Envia o formulário de cadastro/edição de livro para o PHP
async function saveBookForm(event) {
  event.preventDefault();

  const formData = new FormData();
  formData.append('id', document.getElementById('formBookId').value);
  formData.append('title', document.getElementById('formBookTitle').value.trim());
  formData.append('author', document.getElementById('formBookAuthor').value.trim());
  formData.append('category', document.getElementById('formBookCategory').value);
  formData.append('course', document.getElementById('formBookCourse').value);
  formData.append('format', document.getElementById('formBookFormat').value);
  formData.append('stock', document.getElementById('formBookStock').value || '0');
  formData.append('synopsis', document.getElementById('formBookSynopsis').value.trim());
  formData.append('pdfUrl', document.getElementById('formBookPdfUrl').value.trim());

  const arquivo = document.getElementById('formBookCover').files[0];
  if (arquivo) {
    formData.append('cover', arquivo);
  }

  try {
    const res = await apiRequest('save_book', formData);
    clearBookForm();
    renderShelf();
    renderReportTable();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Preenche o formulário para editar um livro existente
function editBookItem(id) {
  const livro = (appState.books || []).find(b => Number(b.id) === Number(id));
  if (!livro) return;

  document.getElementById('formBookId').value = livro.id;
  document.getElementById('formBookTitle').value = livro.title;
  document.getElementById('formBookAuthor').value = livro.author;
  document.getElementById('formBookCategory').value = livro.category;
  document.getElementById('formBookCourse').value = livro.course;
  document.getElementById('formBookFormat').value = livro.format;
  document.getElementById('formBookStock').value = livro.stock;
  document.getElementById('formBookSynopsis').value = livro.synopsis || '';
  document.getElementById('formBookPdfUrl').value = livro.pdfUrl || '';
  document.getElementById('formEditIndicator').classList.remove('hidden');

  document.getElementById('bookCrudForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

// Remove a imagem de capa de um livro
async function removeCoverItem(id) {
  try {
    const res = await apiRequest('remove_cover', { id });
    renderShelf();
    renderReportTable();
    showToast(res.message, 'info');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Exclui um livro do banco de dados
async function deleteBookItem(id) {
  if (!confirm('Remover obra do acervo?')) return;
  try {
    const res = await apiRequest('delete_book', { id });
    renderShelf();
    renderReportTable();
    showToast(res.message, 'info');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Limpa os campos do formulário
function clearBookForm() {
  document.getElementById('formBookId').value = '';
  document.getElementById('formBookTitle').value = '';
  document.getElementById('formBookAuthor').value = '';
  document.getElementById('formBookFormat').value = 'PDF';
  document.getElementById('formBookStock').value = 3;
  document.getElementById('formBookCover').value = '';
  document.getElementById('formBookSynopsis').value = '';
  document.getElementById('formBookPdfUrl').value = '';
  document.getElementById('formEditIndicator').classList.add('hidden');
}

// Ordena a tabela do relatório ao clicar no cabeçalho da coluna
function sortReport(coluna) {
  if (sortState.key === coluna) {
    sortState.asc = !sortState.asc;
  } else {
    sortState.key = coluna;
    sortState.asc = true;
  }
  renderReportTable();
}

// Desenha a tabela do relatório gerencial
function renderReportTable() {
  const tbody = document.getElementById('reportTableBody');
  const lista = [...(appState.books || [])];

  lista.sort((a, b) => {
    const v1 = a[sortState.key];
    const v2 = b[sortState.key];
    if (typeof v1 === 'string') {
      return sortState.asc ? v1.localeCompare(v2) : v2.localeCompare(v1);
    }
    return sortState.asc ? Number(v1) - Number(v2) : Number(v2) - Number(v1);
  });

  let html = '';
  for (const b of lista) {
    const btnRemoverCapa = b.cover
      ? `<button type="button" onclick="removeCoverItem(${b.id})" class="px-2 py-0.5 rounded bg-stone-200 text-stone-800 hover:bg-stone-300">Remover Capa</button>`
      : '';

    html += `
      <tr>
        <td class="p-2.5 font-bold">${escapeHtml(b.title)}</td>
        <td class="p-2.5">${escapeHtml(b.category)}</td>
        <td class="p-2.5 font-mono">${Number(b.loans)}</td>
        <td class="p-2.5">★ ${Number(b.rating).toFixed(1)}</td>
        <td class="p-2.5">${Number(b.stock)}</td>
        <td class="p-2.5 flex flex-wrap gap-1.5">
          <button type="button" onclick="editBookItem(${b.id})" class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold hover:bg-amber-200">Editar</button>
          ${btnRemoverCapa}
          <button type="button" onclick="deleteBookItem(${b.id})" class="px-2 py-0.5 rounded bg-red-100 text-red-800 font-bold hover:bg-red-200">Excluir</button>
        </td>
      </tr>`;
  }

  tbody.innerHTML = html;
}
