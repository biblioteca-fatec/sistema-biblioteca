/**
 * Seção de Gestão (CRUD de obras, upload/remoção de capa e relatório ordenável).
 */

async function saveBookForm(event) {
  event.preventDefault();

  const id = document.getElementById('formBookId').value;
  const title = document.getElementById('formBookTitle').value.trim();
  const author = document.getElementById('formBookAuthor').value.trim();
  const category = document.getElementById('formBookCategory').value;
  const course = document.getElementById('formBookCourse').value;
  const format = document.getElementById('formBookFormat').value;
  const stock = parseInt(document.getElementById('formBookStock').value, 10) || 0;
  const synopsis = document.getElementById('formBookSynopsis').value.trim();
  const fileInput = document.getElementById('formBookCover');

  const formData = new FormData();
  formData.append('id', id);
  formData.append('title', title);
  formData.append('author', author);
  formData.append('category', category);
  formData.append('course', course);
  formData.append('format', format);
  formData.append('stock', String(stock));
  formData.append('synopsis', synopsis);

  if (fileInput.files && fileInput.files[0]) {
    formData.append('cover', fileInput.files[0]);
  }

  try {
    const res = await apiRequest('save_book', formData);
    clearBookForm();
    renderShelf();
    renderReportTable();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function editBookItem(id) {
  const b = appState.books.find(x => Number(x.id) === Number(id));
  if (!b) return;

  document.getElementById('formBookId').value = b.id;
  document.getElementById('formBookTitle').value = b.title;
  document.getElementById('formBookAuthor').value = b.author;
  document.getElementById('formBookCategory').value = b.category;
  document.getElementById('formBookCourse').value = b.course;
  document.getElementById('formBookFormat').value = b.format || 'PDF';
  document.getElementById('formBookStock').value = b.stock;
  document.getElementById('formBookSynopsis').value = b.synopsis || '';

  const indicator = document.getElementById('formEditIndicator');
  if (indicator) indicator.classList.remove('hidden');

  document.getElementById('bookCrudForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

async function removeCoverItem(id) {
  try {
    const res = await apiRequest('remove_cover', { id });
    renderShelf();
    renderReportTable();
    showToast(res.message, 'info');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function deleteBookItem(id) {
  if (!confirm('Remover obra do acervo?')) return;
  try {
    const res = await apiRequest('delete_book', { id });
    renderShelf();
    renderReportTable();
    showToast(res.message, 'info');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function clearBookForm() {
  document.getElementById('formBookId').value = '';
  document.getElementById('formBookTitle').value = '';
  document.getElementById('formBookAuthor').value = '';
  document.getElementById('formBookFormat').value = 'PDF';
  document.getElementById('formBookStock').value = 3;
  document.getElementById('formBookCover').value = '';
  document.getElementById('formBookSynopsis').value = '';
  const indicator = document.getElementById('formEditIndicator');
  if (indicator) indicator.classList.add('hidden');
}

function sortReport(key) {
  sortState.asc = sortState.key === key ? !sortState.asc : true;
  sortState.key = key;
  renderReportTable();
}

function renderReportTable() {
  const tbody = document.getElementById('reportTableBody');
  if (!tbody) return;

  const list = [...appState.books].sort((a, b) => {
    const vA = a[sortState.key];
    const vB = b[sortState.key];
    return typeof vA === 'string'
      ? (sortState.asc ? vA.localeCompare(vB) : vB.localeCompare(vA))
      : (sortState.asc ? Number(vA) - Number(vB) : Number(vB) - Number(vA));
  });

  tbody.innerHTML = list.map(b => `
    <tr>
      <td class="p-2.5 font-bold">${escapeHtml(b.title)}</td>
      <td class="p-2.5">${escapeHtml(b.category)}</td>
      <td class="p-2.5 font-mono">${Number(b.loans)}</td>
      <td class="p-2.5">★ ${Number(b.rating).toFixed(1)}</td>
      <td class="p-2.5">${Number(b.stock)}</td>
      <td class="p-2.5 flex flex-wrap gap-1.5">
        <button type="button" onclick="editBookItem(${Number(b.id)})" class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold hover:bg-amber-200">Editar</button>
        ${b.cover ? `<button type="button" onclick="removeCoverItem(${Number(b.id)})" class="px-2 py-0.5 rounded bg-stone-200 text-stone-800 hover:bg-stone-300">Remover Capa</button>` : ''}
        <button type="button" onclick="deleteBookItem(${Number(b.id)})" class="px-2 py-0.5 rounded bg-red-100 text-red-800 font-bold hover:bg-red-200">Excluir</button>
      </td>
    </tr>
  `).join('');
}
