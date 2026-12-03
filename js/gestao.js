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
  const ehFisico = document.getElementById('formBookFormat').value === 'FÍSICO';
  const temPdf = !ehFisico || document.getElementById('formBookHasPdf').checked;
  formData.append('format', document.getElementById('formBookFormat').value);
  // Obra só digital não tem exemplares físicos
  formData.append('stock', ehFisico ? (document.getElementById('formBookStock').value || '0') : '0');
  formData.append('synopsis', document.getElementById('formBookSynopsis').value.trim());
  // Obra física sem PDF não envia link (limpa o que existia antes)
  formData.append('pdfUrl', temPdf ? document.getElementById('formBookPdfUrl').value.trim() : '');

  const arquivo = document.getElementById('formBookCover').files[0];
  if (arquivo) {
    formData.append('cover', arquivo);
  }

  try {
    const res = await apiRequest('save_book', formData);
    clearBookForm();
    document.getElementById('bookFormDetails').open = false;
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
  document.getElementById('formBookHasPdf').checked = Boolean(livro.pdfUrl);
  atualizarCamposFormato();
  document.getElementById('formEditIndicator').classList.remove('hidden');

  document.getElementById('bookFormDetails').open = true;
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
// Exclui um livro do banco de dados
async function deleteBookItem(id) {
  const livro = (appState.books || []).find(b => Number(b.id) === Number(id));
  const nome = livro ? `"${livro.title}"` : 'esta obra';

  const confirmou = await confirmarAcao({
    titulo: 'Remover obra do acervo?',
    mensagem: `Deseja realmente remover ${nome}?\n\nAs avaliações, grifos, coleções e empréstimos ligados a ela também serão apagados. Esta ação não pode ser desfeita.`,
    textoConfirmar: 'Sim, remover',
    perigo: true,
  });
  if (!confirmou) return;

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
  document.getElementById('formBookHasPdf').checked = false;
  document.getElementById('formEditIndicator').classList.add('hidden');
  atualizarCamposFormato();
}

// ---------- Filtros do Acervo (feitos no navegador sobre appState.books) ----------
const FILTRO_PADRAO_ACERVO = {
  search: '',
  category: 'TODOS',
  course: 'TODOS',
  format: 'TODOS',
  stock: 'TODOS',
  sort: 'loans',
  dir: 'desc',
  page: 1,
  perPage: 10,
};

let acervoFiltro = { ...FILTRO_PADRAO_ACERVO };

// Estoque e empréstimos só existem para obras físicas (obra só PDF fica sempre no fim da ordenação)
function valorOrdemAcervo(livro) {
  if ((acervoFiltro.sort === 'stock' || acervoFiltro.sort === 'loans') && livro.format !== 'FÍSICO') return -1;
  return livro[acervoFiltro.sort];
}

// Aplica busca e filtros e devolve a lista já ordenada
function livrosFiltradosAcervo() {
  const busca = acervoFiltro.search.toLowerCase();

  const lista = (appState.books || []).filter(b => {
    if (busca && !`${b.title} ${b.author}`.toLowerCase().includes(busca)) return false;
    if (acervoFiltro.category !== 'TODOS' && b.category !== acervoFiltro.category) return false;
    if (acervoFiltro.course !== 'TODOS' && b.course !== acervoFiltro.course) return false;
    const ehFisico = b.format === 'FÍSICO';
    const temPdf = b.format === 'PDF' || Boolean(b.pdfUrl);
    if (acervoFiltro.format === 'PDF' && !temPdf) return false;
    if (acervoFiltro.format === 'FÍSICO' && !ehFisico) return false;
    // Estoque só existe para obras físicas
    if (acervoFiltro.stock === 'COM' && (!ehFisico || Number(b.stock) <= 0)) return false;
    if (acervoFiltro.stock === 'SEM' && (!ehFisico || Number(b.stock) > 0)) return false;
    return true;
  });

  lista.sort((a, b) => {
    const v1 = valorOrdemAcervo(a);
    const v2 = valorOrdemAcervo(b);
    let cmp = typeof v1 === 'string'
      ? v1.localeCompare(v2, 'pt-BR')
      : Number(v1) - Number(v2);
    if (cmp === 0) cmp = String(a.title).localeCompare(String(b.title), 'pt-BR');
    return acervoFiltro.dir === 'asc' ? cmp : -cmp;
  });

  return lista;
}

// Rótulo do botão de direção (texto para colunas de texto, número para as demais)
function rotuloDirecaoAcervo() {
  const ehTexto = ['title', 'category', 'course', 'format'].includes(acervoFiltro.sort);
  if (ehTexto) return acervoFiltro.dir === 'asc' ? 'A → Z' : 'Z → A';
  return acervoFiltro.dir === 'asc' ? '0 → 9' : '9 → 0';
}

function sincronizarOrdemAcervo() {
  document.getElementById('acervoSort').value = acervoFiltro.sort;
  document.getElementById('acervoDirBtn').textContent = rotuloDirecaoAcervo();
}

// Lê os controles de filtro e volta para a página 1
function aplicarFiltrosAcervo() {
  acervoFiltro.search = document.getElementById('acervoSearch').value.trim();
  acervoFiltro.category = document.getElementById('acervoCategory').value;
  acervoFiltro.course = document.getElementById('acervoCourse').value;
  acervoFiltro.format = document.getElementById('acervoFormat').value;
  acervoFiltro.stock = document.getElementById('acervoStock').value;
  acervoFiltro.sort = document.getElementById('acervoSort').value;
  acervoFiltro.perPage = Number(document.getElementById('acervoPerPage').value);
  acervoFiltro.page = 1;
  sincronizarOrdemAcervo();
  renderReportTable();
}

function alternarDirecaoAcervo() {
  acervoFiltro.dir = acervoFiltro.dir === 'asc' ? 'desc' : 'asc';
  acervoFiltro.page = 1;
  sincronizarOrdemAcervo();
  renderReportTable();
}

// Ordena ao clicar no cabeçalho da coluna
function sortReport(coluna) {
  if (acervoFiltro.sort === coluna) {
    acervoFiltro.dir = acervoFiltro.dir === 'asc' ? 'desc' : 'asc';
  } else {
    acervoFiltro.sort = coluna;
    acervoFiltro.dir = 'asc';
  }
  acervoFiltro.page = 1;
  sincronizarOrdemAcervo();
  renderReportTable();
}

function limparFiltrosAcervo() {
  acervoFiltro = { ...FILTRO_PADRAO_ACERVO };
  document.getElementById('acervoSearch').value = '';
  document.getElementById('acervoCategory').value = 'TODOS';
  document.getElementById('acervoCourse').value = 'TODOS';
  document.getElementById('acervoFormat').value = 'TODOS';
  document.getElementById('acervoStock').value = 'TODOS';
  document.getElementById('acervoPerPage').value = String(FILTRO_PADRAO_ACERVO.perPage);
  sincronizarOrdemAcervo();
  renderReportTable();
}

function mudarPaginaAcervo(delta) {
  acervoFiltro.page += delta;
  renderReportTable();
}

// Desenha a tabela do acervo (página atual dos livros filtrados)
function renderReportTable() {
  const tbody = document.getElementById('reportTableBody');
  const filtrados = livrosFiltradosAcervo();

  const paginas = Math.max(1, Math.ceil(filtrados.length / acervoFiltro.perPage));
  acervoFiltro.page = Math.min(Math.max(1, acervoFiltro.page), paginas);
  const inicio = (acervoFiltro.page - 1) * acervoFiltro.perPage;
  const pagina = filtrados.slice(inicio, inicio + acervoFiltro.perPage);

  let html = '';
  if (pagina.length === 0) {
    html = `<tr><td colspan="8" class="p-4 text-center text-stone-500">Nenhuma obra encontrada com esses filtros.</td></tr>`;
  }

  for (const b of pagina) {
    const btnRemoverCapa = b.cover
      ? `<button type="button" onclick="removeCoverItem(${b.id})" class="px-2 py-0.5 rounded bg-stone-200 text-stone-800 hover:bg-stone-300">Remover Capa</button>`
      : '';

    html += `
      <tr>
        <td class="p-2.5 font-bold">${escapeHtml(b.title)}</td>
        <td class="p-2.5">${escapeHtml(b.category)}</td>
        <td class="p-2.5">${escapeHtml(b.course)}</td>
        <td class="p-2.5">${escapeHtml(rotuloFormato(b))}</td>
        <td class="p-2.5 font-mono">${b.format === 'FÍSICO' ? Number(b.loans) : '—'}</td>
        <td class="p-2.5">★ ${Number(b.rating).toFixed(1)}</td>
        <td class="p-2.5">${b.format === 'FÍSICO' ? Number(b.stock) : '—'}</td>
        <td class="p-2.5 flex flex-wrap gap-1.5">
          <button type="button" onclick="editBookItem(${b.id})" class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold hover:bg-amber-200">Editar</button>
          ${btnRemoverCapa}
          <button type="button" onclick="deleteBookItem(${b.id})" class="px-2 py-0.5 rounded bg-red-100 text-red-800 font-bold hover:bg-red-200">Excluir</button>
        </td>
      </tr>`;
  }
  tbody.innerHTML = html;

  let info = 'Nenhuma obra encontrada.';
  if (filtrados.length > 0) {
    info = `Mostrando ${inicio + 1}–${inicio + pagina.length} de ${filtrados.length} obra(s).`;
  }
  document.getElementById('acervoPagerInfo').textContent = info;
  document.getElementById('acervoPageLabel').textContent = `Página ${acervoFiltro.page} de ${paginas}`;
  document.getElementById('acervoPrevBtn').disabled = acervoFiltro.page <= 1;
  document.getElementById('acervoNextBtn').disabled = acervoFiltro.page >= paginas;
}

// ---------- Campos do formulário conforme o formato da obra ----------
// PDF: só o link. Físico: quantidade + "tem PDF?"; o link só libera se marcar que tem PDF.
function atualizarCamposFormato() {
  const ehFisico = document.getElementById('formBookFormat').value === 'FÍSICO';
  const temPdf = document.getElementById('formBookHasPdf').checked;

  document.getElementById('formBookStockBox').classList.toggle('hidden', !ehFisico);
  document.getElementById('formBookHasPdfBox').classList.toggle('hidden', !ehFisico);
  document.getElementById('formBookPdfBox').classList.toggle('hidden', ehFisico && !temPdf);
  // Marcou que a obra física tem PDF: o link passa a ser obrigatório
  document.getElementById('formBookPdfUrl').required = ehFisico && temPdf;
}

document.addEventListener('DOMContentLoaded', atualizarCamposFormato);
